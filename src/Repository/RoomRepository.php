<?php
namespace App\Repository;

use App\Entity\Reservation;
use App\Entity\Room;
use App\Enum\ReservationStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Room> */
class RoomRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry) { parent::__construct($registry, Room::class); }

    /**
     * Recherche multicritère. Chaque valeur passe par setParameter() :
     * elle n'est jamais concaténée au SQL, donc pas d'injection SQL.
     *
     * @return Room[]
     */
    public function search(array $criteria): array
    {
        $qb = $this->createQueryBuilder('r')
            ->join('r.category', 'c')->addSelect('c')
            ->andWhere('r.available = true')
            ->orderBy('r.pricePerNight', 'ASC');

        if (!empty($criteria['q'])) {
            $qb->andWhere('LOWER(r.title) LIKE :q OR LOWER(r.description) LIKE :q')
               ->setParameter('q', '%'.mb_strtolower($criteria['q']).'%');
        }
        if (!empty($criteria['category'])) {
            $qb->andWhere('r.category = :category')->setParameter('category', $criteria['category']);
        }
        if (!empty($criteria['maxPrice'])) {
            $qb->andWhere('r.pricePerNight <= :maxPrice')->setParameter('maxPrice', $criteria['maxPrice']);
        }
        if (!empty($criteria['guests'])) {
            $qb->andWhere('r.capacity >= :guests')->setParameter('guests', $criteria['guests']);
        }
        if (!empty($criteria['start']) && !empty($criteria['end'])) {
            // Exclut les chambres ayant une réservation active qui chevauche la période
            $busy = $this->getEntityManager()->createQueryBuilder()
                ->select('IDENTITY(b.room)')->from(Reservation::class, 'b')
                ->where('b.status != :cancelled AND b.startDate < :end AND b.endDate > :start')->getDQL();
            $qb->andWhere($qb->expr()->notIn('r.id', $busy))
               ->setParameter('cancelled', ReservationStatus::Cancelled->value)
               ->setParameter('start', $criteria['start'], Types::DATE_IMMUTABLE)
               ->setParameter('end', $criteria['end'], Types::DATE_IMMUTABLE);
        }

        return $qb->getQuery()->getResult();
    }
}
