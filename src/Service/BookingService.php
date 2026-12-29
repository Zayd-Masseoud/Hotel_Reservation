<?php
namespace App\Service;

use App\Entity\Reservation;
use App\Enum\ReservationStatus;
use App\Repository\ReservationRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

/** Règle métier : une chambre ne peut pas être réservée deux fois sur la même période. */
class BookingService
{
    public function __construct(private EntityManagerInterface $em, private ReservationRepository $reservations) {}

    /** @return bool false si la chambre est déjà prise */
    public function save(Reservation $reservation): bool
    {
        return $this->em->wrapInTransaction(function () use ($reservation) {
            // Verrou sur la chambre (effectif sur MySQL/PostgreSQL ; SQLite ne gère pas ce type de verrou)
            $this->em->lock($reservation->getRoom(), LockMode::PESSIMISTIC_WRITE);

            if (ReservationStatus::Cancelled !== $reservation->getStatus() && $this->reservations->hasOverlap($reservation)) {
                $this->em->detach($reservation);

                return false;
            }
            $reservation->computeTotal();
            $this->em->persist($reservation);

            return true;
        });
    }
}
