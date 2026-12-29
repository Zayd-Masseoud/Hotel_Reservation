<?php
namespace App\Controller\Admin;

use App\Entity\Reservation;
use App\Enum\ReservationStatus;
use App\Form\AdminReservationType;
use App\Repository\ReservationRepository;
use App\Service\BookingService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

#[Route('/admin/reservations')]
class ReservationController extends AbstractController
{
    #[Route('', name: 'admin_reservation_index', methods: ['GET'])]
    public function index(Request $request, ReservationRepository $repo): Response
    {
        $status = ReservationStatus::tryFrom($request->query->getString('statut'));

        return $this->render('admin/reservations.html.twig', [
            'reservations' => $repo->findForAdmin($status),
            'statuses' => ReservationStatus::cases(),
            'current' => $status,
        ]);
    }

    #[Route('/ajouter', name: 'admin_reservation_new', methods: ['GET', 'POST'])]
    #[Route('/{id<\d+>}/modifier', name: 'admin_reservation_edit', methods: ['GET', 'POST'])]
    public function form(Request $request, BookingService $booking, ?Reservation $reservation = null): Response
    {
        $reservation ??= new Reservation();
        $form = $this->createForm(AdminReservationType::class, $reservation);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            if ($booking->save($reservation)) {
                $this->addFlash('success', 'Réservation enregistrée.');

                return $this->redirectToRoute('admin_reservation_index');
            }
            $form->addError(new FormError('Cette chambre est déjà réservée sur cette période.'));
        }

        return $this->render('admin/form.html.twig', ['form' => $form, 'title' => $reservation->getId() ? 'Modifier la réservation' : 'Nouvelle réservation', 'back' => 'admin_reservation_index']);
    }

    /** Boutons rapides Confirmer / Annuler. */
    #[Route('/{id<\d+>}/statut/{status}', name: 'admin_reservation_status', methods: ['POST'])]
    #[IsCsrfTokenValid('action')]
    public function status(Reservation $reservation, ReservationStatus $status, EntityManagerInterface $em, ReservationRepository $repo): Response
    {
        if (ReservationStatus::Cancelled !== $status && $repo->hasOverlap($reservation)) {
            $this->addFlash('danger', 'Cette chambre est déjà réservée sur cette période.');
        } else {
            $reservation->setStatus($status);
            $em->flush();
            $this->addFlash('success', 'Statut : '.$status->label().'.');
        }

        return $this->redirectToRoute('admin_reservation_index');
    }

    #[Route('/{id<\d+>}/supprimer', name: 'admin_reservation_delete', methods: ['POST'])]
    #[IsCsrfTokenValid('action')]
    public function delete(Reservation $reservation, EntityManagerInterface $em): Response
    {
        $em->remove($reservation);
        $em->flush();
        $this->addFlash('success', 'Réservation supprimée.');

        return $this->redirectToRoute('admin_reservation_index');
    }
}
