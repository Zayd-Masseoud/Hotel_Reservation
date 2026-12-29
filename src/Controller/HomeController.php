<?php
namespace App\Controller;

use App\Entity\Reservation;
use App\Entity\Room;
use App\Form\BookingType;
use App\Form\RoomSearchType;
use App\Repository\RoomRepository;
use App\Service\BookingService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** Partie publique : recherche, détail d'une chambre, réservation. */
class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(Request $request, RoomRepository $rooms): Response
    {
        $form = $this->createForm(RoomSearchType::class);
        $form->handleRequest($request);
        $criteria = $form->isSubmitted() && $form->isValid() ? $form->getData() : [];
        $start = $criteria['start'] ?? null;
        $end = $criteria['end'] ?? null;
        if (($start || $end) && (!$start || !$end || $end <= $start)) {
            $this->addFlash('warning', "Pour filtrer par dates, indiquez une arrivée et un départ postérieur à l'arrivée.");
        }

        return $this->render('home/index.html.twig', ['form' => $form, 'rooms' => $rooms->search($criteria)]);
    }

    #[Route('/chambre/{id<\d+>}', name: 'app_room', methods: ['GET'])]
    public function show(Room $room): Response
    {
        $this->assertBookable($room);
        $form = $this->getUser() ? $this->createForm(BookingType::class, (new Reservation())->setRoom($room), [
            'action' => $this->generateUrl('app_book', ['id' => $room->getId()]),
        ]) : null;

        return $this->render('home/show.html.twig', ['room' => $room, 'form' => $form]);
    }

    #[Route('/reserver/{id<\d+>}', name: 'app_book', methods: ['GET', 'POST'])]
    public function book(Room $room, Request $request, BookingService $booking): Response
    {
        $this->assertBookable($room);
        // La chambre et le client viennent du serveur, pas du formulaire
        $reservation = (new Reservation())->setRoom($room)->setClient($this->getUser());
        $form = $this->createForm(BookingType::class, $reservation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($booking->save($reservation)) {
                $this->addFlash('success', 'Réservation enregistrée, en attente de confirmation.');

                return $this->redirectToRoute('app_reservations');
            }
            $this->addFlash('danger', 'Cette chambre est déjà réservée sur cette période.');

            return $this->redirectToRoute('app_room', ['id' => $room->getId()]);
        }

        return $this->render('home/show.html.twig', ['room' => $room, 'form' => $form]);
    }

    private function assertBookable(Room $room): void
    {
        if (!$room->isAvailable()) {
            throw $this->createNotFoundException();
        }
    }
}
