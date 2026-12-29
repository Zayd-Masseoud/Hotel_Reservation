<?php
namespace App\Controller\Admin;

use App\Entity\User;
use App\Form\UserType;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

#[Route('/admin/clients')]
class ClientController extends AbstractController
{
    #[Route('', name: 'admin_client_index', methods: ['GET'])]
    public function index(UserRepository $repo): Response
    {
        return $this->render('admin/clients.html.twig', [
            'clients' => array_filter($repo->findBy([], ['fullName' => 'ASC']), fn (User $u) => !$u->isAdmin()),
        ]);
    }

    #[Route('/ajouter', name: 'admin_client_new', methods: ['GET', 'POST'])]
    #[Route('/{id<\d+>}/modifier', name: 'admin_client_edit', methods: ['GET', 'POST'])]
    public function form(Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $hasher, ?User $client = null): Response
    {
        $client ??= new User();
        $this->denyIfAdmin($client);
        $form = $this->createForm(UserType::class, $client, ['admin' => true, 'password_required' => null === $client->getId()]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            if ($plain = $form->get('plainPassword')->getData()) {
                $client->setPassword($hasher->hashPassword($client, $plain));
            }
            $em->persist($client);
            $em->flush();
            $this->addFlash('success', 'Client enregistré.');

            return $this->redirectToRoute('admin_client_index');
        }

        return $this->render('admin/form.html.twig', ['form' => $form, 'title' => $client->getId() ? 'Modifier le client' : 'Nouveau client', 'back' => 'admin_client_index']);
    }

    #[Route('/{id<\d+>}/supprimer', name: 'admin_client_delete', methods: ['POST'])]
    #[IsCsrfTokenValid('action')]
    public function delete(User $client, EntityManagerInterface $em): Response
    {
        $this->denyIfAdmin($client);
        if (!$client->getReservations()->isEmpty()) {
            $this->addFlash('danger', 'Impossible : ce client a des réservations. Désactivez plutôt son compte.');
        } else {
            $em->remove($client);
            $em->flush();
            $this->addFlash('success', 'Client supprimé.');
        }

        return $this->redirectToRoute('admin_client_index');
    }

    private function denyIfAdmin(User $user): void
    {
        if ($user->isAdmin()) {
            throw $this->createAccessDeniedException();
        }
    }
}
