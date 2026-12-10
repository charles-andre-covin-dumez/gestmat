<?php

namespace App\Controller;

use App\Entity\Materiel;
use App\Entity\Pret;
use App\Form\PretType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class PretController extends AbstractController
{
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
}
