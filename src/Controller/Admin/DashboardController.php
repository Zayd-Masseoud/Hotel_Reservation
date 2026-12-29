<?php
namespace App\Controller\Admin;

use App\Repository\ReservationRepository;
use App\Repository\RoomRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DashboardController extends AbstractController
{
    #[Route('/admin', name: 'admin_dashboard', methods: ['GET'])]
    public function index(RoomRepository $rooms, UserRepository $users, ReservationRepository $reservations): Response
    {
        $clients = array_filter($users->findAll(), fn ($u) => !$u->isAdmin());

        return $this->render('admin/dashboard.html.twig', [
            'roomCount' => $rooms->count(),
            'clientCount' => count($clients),
            'reservationCount' => $reservations->count(),
            'revenue' => $reservations->revenue(),
            'byStatus' => $reservations->countByStatus(),
            'topRooms' => $reservations->topRooms(),
            'latest' => array_slice($reservations->findForAdmin(null), 0, 5),
        ]);
    }
}
