<?php
namespace App\Controller\Admin;

use App\Entity\Category;
use App\Form\CategoryType;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

#[Route('/admin/categories')]
class CategoryController extends AbstractController
{
    #[Route('', name: 'admin_category_index', methods: ['GET'])]
    public function index(CategoryRepository $repo): Response
    {
        return $this->render('admin/categories.html.twig', ['categories' => $repo->findBy([], ['name' => 'ASC'])]);
    }

    #[Route('/ajouter', name: 'admin_category_new', methods: ['GET', 'POST'])]
    #[Route('/{id<\d+>}/modifier', name: 'admin_category_edit', methods: ['GET', 'POST'])]
    public function form(Request $request, EntityManagerInterface $em, ?Category $category = null): Response
    {
        $category ??= new Category();
        $form = $this->createForm(CategoryType::class, $category);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($category);
            $em->flush();
            $this->addFlash('success', 'Catégorie enregistrée.');

            return $this->redirectToRoute('admin_category_index');
        }

        return $this->render('admin/form.html.twig', ['form' => $form, 'title' => $category->getId() ? 'Modifier la catégorie' : 'Nouvelle catégorie', 'back' => 'admin_category_index']);
    }

    #[Route('/{id<\d+>}/supprimer', name: 'admin_category_delete', methods: ['POST'])]
    #[IsCsrfTokenValid('action')]
    public function delete(Category $category, EntityManagerInterface $em): Response
    {
        if (!$category->getRooms()->isEmpty()) {
            $this->addFlash('danger', 'Impossible : cette catégorie contient des chambres.');
        } else {
            $em->remove($category);
            $em->flush();
            $this->addFlash('success', 'Catégorie supprimée.');
        }

        return $this->redirectToRoute('admin_category_index');
    }
}
