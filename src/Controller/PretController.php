<?php

namespace App\Controller;

use App\Entity\Materiel;
use App\Entity\Pret;
use App\Entity\User;
use App\Form\PretType;
use App\Repository\PretRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class PretController extends AbstractController
{
    /**
     * « Mes prêts » : chaque utilisateur connecté ne voit que ses propres prêts.
     * Le filtre se fait sur l'utilisateur de la session, jamais sur un paramètre
     * de l'URL : impossible donc de consulter les prêts de quelqu'un d'autre.
     */
    #[IsGranted('ROLE_USER')]
    #[Route('/prets', name: 'app_pret_index', methods: ['GET'])]
    public function index(PretRepository $pretRepository): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        return $this->render('pret/index.html.twig', [
            'prets' => $pretRepository->findDeEmprunteur($user),
        ]);
    }

    /**
     * Bonus « retards » : liste de tous les prêts en retard, pour les gestionnaires.
     */
    #[IsGranted('ROLE_GESTIONNAIRE')]
    #[Route('/prets/retards', name: 'app_pret_retards', methods: ['GET'])]
    public function retards(PretRepository $pretRepository): Response
    {
        return $this->render('pret/retards.html.twig', [
            'prets' => $pretRepository->findEnRetard(),
        ]);
    }

    #[IsGranted('ROLE_GESTIONNAIRE')]
    #[Route('/materiels/{id}/preter', name: 'app_pret_new', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function new(Request $request, Materiel $materiel, EntityManagerInterface $entityManager): Response
    {
        // On ne prête pas un matériel déjà emprunté : retour au détail avec une erreur.
        // Ce contrôle est fait aussi au moment de l'envoi (POST), au cas où le
        // matériel aurait été prêté entre l'affichage du formulaire et sa validation.
        if (!$materiel->estDisponible()) {
            $this->addFlash('danger', sprintf('Le matériel « %s » est déjà emprunté : il ne peut pas être prêté.', $materiel->getNom()));

            return $this->redirectToRoute('app_materiel_show', ['id' => $materiel->getId()]);
        }

        // Matériel et date de début fixés ici, AVANT la validation du formulaire :
        // la règle « retour prévu postérieur au début » a besoin de dateDebut.
        $pret = new Pret();
        $pret->setMateriel($materiel);
        $pret->setDateDebut(new \DateTimeImmutable('today'));

        $form = $this->createForm(PretType::class, $pret);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($pret);
            $entityManager->flush();

            $this->addFlash('success', sprintf(
                'Le matériel « %s » a été prêté à %s jusqu\'au %s.',
                $materiel->getNom(),
                $pret->getEmprunteur()->getEmail(),
                $pret->getDateRetourPrevue()->format('d/m/Y'),
            ));

            return $this->redirectToRoute('app_materiel_show', ['id' => $materiel->getId()]);
        }

        return $this->render('pret/new.html.twig', [
            'materiel' => $materiel,
            'form' => $form,
        ]);
    }

    /**
     * Enregistre le retour d'un prêt : la date de retour devient la date du jour.
     * POST uniquement + jeton CSRF, car l'action modifie des données.
     */
    #[IsGranted('ROLE_GESTIONNAIRE')]
    #[Route('/prets/{id}/retour', name: 'app_pret_retour', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function retour(Request $request, Pret $pret, EntityManagerInterface $entityManager): Response
    {
        $materiel = $pret->getMateriel();

        if (!$this->isCsrfTokenValid('retour'.$pret->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide : le retour n\'a pas été enregistré.');
        } elseif (!$pret->estEnCours()) {
            // Double clic, ou deux gestionnaires en même temps : on ne réécrit pas la date
            $this->addFlash('warning', 'Ce prêt a déjà été rendu.');
        } else {
            $pret->setDateRetour(new \DateTimeImmutable('today'));
            $entityManager->flush();

            $this->addFlash('success', sprintf(
                'Retour du matériel « %s » enregistré (emprunté par %s).',
                $materiel->getNom(),
                $pret->getEmprunteur()->getEmail(),
            ));
        }

        return $this->redirectToRoute('app_materiel_show', ['id' => $materiel->getId()]);
    }
}
