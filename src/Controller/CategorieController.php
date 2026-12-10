<?php

namespace App\Controller;

use App\Entity\Categorie;
use App\Form\CategorieType;
use App\Repository\CategorieRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// Toutes les pages des catégories sont réservées aux administrateurs :
// posé sur la classe, l'attribut s'applique à chacune de ses actions.
#[IsGranted('ROLE_ADMIN')]
#[Route('/categorie')]
final class CategorieController extends AbstractController
{
    #[Route(name: 'app_categorie_index', methods: ['GET'])]
    public function index(CategorieRepository $categorieRepository): Response
    {
        return $this->render('categorie/index.html.twig', [
            'categories' => $categorieRepository->findBy([], ['nom' => 'ASC']),
        ]);
    }

    #[Route('/new', name: 'app_categorie_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $categorie = new Categorie();
        $form = $this->createForm(CategorieType::class, $categorie);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($categorie);
            $entityManager->flush();

            $this->addFlash('success', sprintf('La catégorie « %s » a été ajoutée.', $categorie->getNom()));

            return $this->redirectToRoute('app_categorie_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('categorie/new.html.twig', [
            'categorie' => $categorie,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_categorie_show', methods: ['GET'])]
    public function show(Categorie $categorie): Response
    {
        return $this->render('categorie/show.html.twig', [
            'categorie' => $categorie,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_categorie_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Categorie $categorie, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(CategorieType::class, $categorie);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', sprintf('La catégorie « %s » a été modifiée.', $categorie->getNom()));

            return $this->redirectToRoute('app_categorie_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('categorie/edit.html.twig', [
            'categorie' => $categorie,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_categorie_delete', methods: ['POST'])]
    public function delete(Request $request, Categorie $categorie, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('delete'.$categorie->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide : la catégorie n\'a pas été supprimée.');

            return $this->redirectToRoute('app_categorie_show', ['id' => $categorie->getId()], Response::HTTP_SEE_OTHER);
        }

        // Une catégorie qui contient encore du matériel ne peut pas être supprimée :
        // la base le refuserait (clé étrangère) et on afficherait une erreur 500.
        // On refuse donc proprement, sans rien supprimer en cascade.
        $nbMateriels = $categorie->getMateriels()->count();
        if ($nbMateriels > 0) {
            $pluriel = $nbMateriels > 1;
            $this->addFlash('danger', sprintf(
                'Impossible de supprimer la catégorie « %s » : elle contient encore %d matériel%s. Supprimez-%s ou changez-%s de catégorie d\'abord.',
                $categorie->getNom(),
                $nbMateriels,
                $pluriel ? 's' : '',
                $pluriel ? 'les' : 'le',
                $pluriel ? 'les' : 'le',
            ));

            return $this->redirectToRoute('app_categorie_show', ['id' => $categorie->getId()], Response::HTTP_SEE_OTHER);
        }

        $nom = $categorie->getNom();
        $entityManager->remove($categorie);
        $entityManager->flush();

        $this->addFlash('success', sprintf('La catégorie « %s » a été supprimée.', $nom));

        return $this->redirectToRoute('app_categorie_index', [], Response::HTTP_SEE_OTHER);
    }
}
