<?php
namespace App\Controller;

use App\Entity\Reservation;
use App\Entity\User;
use App\Enum\ReservationStatus;
use App\Form\UserType;
use App\Repository\ReservationRepository;
use App\Security\ReservationVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Espace client (ROLE_USER obligatoire, voir access_control). */
#[Route('/compte')]
class AccountController extends AbstractController
{
    #[Route('', name: 'app_account', methods: ['GET', 'POST'])]
    public function profile(Request $request, UserPasswordHasherInterface $hasher, EntityManagerInterface $em): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $form = $this->createForm(UserType::class, $user);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            if ($plain = $form->get('plainPassword')->getData()) {
                $user->setPassword($hasher->hashPassword($user, $plain));
            }
            $em->flush();
            $this->addFlash('success', 'Compte mis à jour.');

            return $this->redirectToRoute('app_account');
        }
        if ($form->isSubmitted()) {
            $em->refresh($user); // ne pas garder en session des valeurs invalides
        }

        return $this->render('client/account.html.twig', ['form' => $form]);
    }

    #[Route('/reservations', name: 'app_reservations', methods: ['GET'])]
    public function reservations(ReservationRepository $repo): Response
    {
        return $this->render('client/reservations.html.twig', [
            'reservations' => $repo->findBy(['client' => $this->getUser()], ['startDate' => 'DESC']),
        ]);
    }

    #[Route('/reservations/{id<\d+>}/annuler', name: 'app_reservation_cancel', methods: ['POST'])]
    #[IsGranted(ReservationVoter::CANCEL, 'reservation')]
    #[IsCsrfTokenValid('action')]
    public function cancel(Reservation $reservation, EntityManagerInterface $em): Response
    {
        if ($reservation->isCancellable()) {
            $reservation->setStatus(ReservationStatus::Cancelled);
            $em->flush();
            $this->addFlash('success', 'Réservation annulée.');
        } else {
            $this->addFlash('danger', 'Cette réservation ne peut plus être annulée.');
        }

        return $this->redirectToRoute('app_reservations');
    }
}
