<?php

namespace App\Controller;

use App\Entity\Categorie;
use App\Entity\Materiel;
use App\Form\MaterielType;
use App\Repository\MaterielRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/materiels')]
class MaterielController extends AbstractController
{
    #[Route('', name: 'app_materiel_index', methods: ['GET'])]
    public function index(Request $request, MaterielRepository $materielRepository): Response
    {
        $recherche = trim($request->query->getString('q'));

        return $this->render('materiel/index.html.twig', [
            'materiels' => $materielRepository->findAvecCategorie($recherche),
            'recherche' => $recherche,
        ]);
    }

    // Gestion du matériel : réservée aux gestionnaires (et donc aux admins, par héritage)
    #[IsGranted('ROLE_GESTIONNAIRE')]
    #[Route('/nouveau', name: 'app_materiel_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $materiel = new Materiel();
        $form = $this->createForm(MaterielType::class, $materiel);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($materiel);
            $entityManager->flush();

            $this->addFlash('success', sprintf('Le matériel « %s » a été ajouté.', $materiel->getNom()));

            return $this->redirectToRoute('app_materiel_show', ['id' => $materiel->getId()]);
        }

        return $this->render('materiel/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_materiel_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Materiel $materiel): Response
    {
        return $this->render('materiel/show.html.twig', [
            'materiel' => $materiel,
        ]);
    }

    #[IsGranted('ROLE_GESTIONNAIRE')]
    #[Route('/{id}/modifier', name: 'app_materiel_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, Materiel $materiel, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(MaterielType::class, $materiel);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', sprintf('Le matériel « %s » a été modifié.', $materiel->getNom()));

            return $this->redirectToRoute('app_materiel_show', ['id' => $materiel->getId()]);
        }

        return $this->render('materiel/edit.html.twig', [
            'materiel' => $materiel,
            'form' => $form,
        ]);
    }

    #[IsGranted('ROLE_GESTIONNAIRE')]
    #[Route('/{id}/supprimer', name: 'app_materiel_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, Materiel $materiel, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('supprimer'.$materiel->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide : le matériel n\'a pas été supprimé.');

            return $this->redirectToRoute('app_materiel_show', ['id' => $materiel->getId()]);
        }

        $nom = $materiel->getNom();
        $entityManager->remove($materiel);
        $entityManager->flush();

        $this->addFlash('success', sprintf('Le matériel « %s » a été supprimé.', $nom));

        return $this->redirectToRoute('app_materiel_index');
    }

    #[Route('/categorie/{id}', name: 'app_materiel_categorie', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function categorie(Categorie $categorie): Response
    {
        return $this->render('materiel/categorie.html.twig', [
            'categorie' => $categorie,
        ]);
    }
}
