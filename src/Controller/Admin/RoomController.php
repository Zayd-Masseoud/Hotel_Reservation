<?php
namespace App\Controller\Admin;

use App\Entity\Room;
use App\Form\RoomType;
use App\Repository\RoomRepository;
use App\Service\ImageUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

#[Route('/admin/chambres')]
class RoomController extends AbstractController
{
    #[Route('', name: 'admin_room_index', methods: ['GET'])]
    public function index(RoomRepository $repo): Response
    {
        return $this->render('admin/rooms.html.twig', ['rooms' => $repo->findBy([], ['id' => 'DESC'])]);
    }

    #[Route('/ajouter', name: 'admin_room_new', methods: ['GET', 'POST'])]
    #[Route('/{id<\d+>}/modifier', name: 'admin_room_edit', methods: ['GET', 'POST'])]
    public function form(Request $request, EntityManagerInterface $em, ImageUploader $uploader, ?Room $room = null): Response
    {
        $room ??= new Room();
        $form = $this->createForm(RoomType::class, $room, ['image_required' => null === $room->getImage()]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $old = null;
            if ($file = $form->get('imageFile')->getData()) {
                $old = $room->getImage();
                $room->setImage($uploader->upload($file));
            }
            $em->persist($room);
            $em->flush();
            $uploader->remove($old);
            $this->addFlash('success', 'Chambre enregistrée.');

            return $this->redirectToRoute('admin_room_index');
        }

        return $this->render('admin/form.html.twig', ['form' => $form, 'title' => $room->getId() ? 'Modifier la chambre' : 'Nouvelle chambre', 'back' => 'admin_room_index', 'image' => $room->getImage()]);
    }

    #[Route('/{id<\d+>}/supprimer', name: 'admin_room_delete', methods: ['POST'])]
    #[IsCsrfTokenValid('action')]
    public function delete(Room $room, EntityManagerInterface $em, ImageUploader $uploader): Response
    {
        if (!$room->getReservations()->isEmpty()) {
            $this->addFlash('danger', 'Impossible : cette chambre a des réservations. Décochez plutôt « Visible » pour la masquer.');
        } else {
            $image = $room->getImage();
            $em->remove($room);
            $em->flush();
            $uploader->remove($image);
            $this->addFlash('success', 'Chambre supprimée.');
        }

        return $this->redirectToRoute('admin_room_index');
    }
}
