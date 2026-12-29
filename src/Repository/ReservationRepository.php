<?php
namespace App\Repository;

use App\Entity\Reservation;
use App\Enum\ReservationStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Reservation> */
class ReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry) { parent::__construct($registry, Reservation::class); }

    /** Deux périodes se chevauchent si : début1 < fin2 ET fin1 > début2. */
    public function hasOverlap(Reservation $r): bool
    {
        $qb = $this->createQueryBuilder('b')->select('COUNT(b.id)')
            ->where('b.room = :room AND b.status != :cancelled')
            ->andWhere('b.startDate < :end AND b.endDate > :start')
            ->setParameter('room', $r->getRoom())
            ->setParameter('cancelled', ReservationStatus::Cancelled->value)
            ->setParameter('start', $r->getStartDate(), Types::DATE_IMMUTABLE)
            ->setParameter('end', $r->getEndDate(), Types::DATE_IMMUTABLE);
        if ($r->getId()) {
            $qb->andWhere('b.id != :id')->setParameter('id', $r->getId());
        }

        return $qb->getQuery()->getSingleScalarResult() > 0;
    }

    /** @return Reservation[] */
    public function findForAdmin(?ReservationStatus $status): array
    {
        $qb = $this->createQueryBuilder('b')->join('b.room', 'r')->addSelect('r')
            ->join('b.client', 'u')->addSelect('u')->orderBy('b.createdAt', 'DESC')->addOrderBy('b.id', 'DESC');
        if ($status) {
            $qb->where('b.status = :s')->setParameter('s', $status->value);
        }

        return $qb->getQuery()->getResult();
    }

    /** Chiffre d'affaires : uniquement les réservations confirmées. */
    public function revenue(): int
    {
        return (int) $this->createQueryBuilder('b')->select('SUM(b.totalPrice)')
            ->where('b.status = :s')->setParameter('s', ReservationStatus::Confirmed->value)
            ->getQuery()->getSingleScalarResult();
    }

    /** @return array<string,int> nombre de réservations par statut */
    public function countByStatus(): array
    {
        $out = [];
        foreach (ReservationStatus::cases() as $s) {
            $out[$s->label()] = $this->count(['status' => $s]);
        }

        return $out;
    }

    /** @return list<array{title:string,total:int}> */
    public function topRooms(int $limit = 5): array
    {
        return $this->createQueryBuilder('b')->select('r.title AS title, COUNT(b.id) AS total')
            ->join('b.room', 'r')->where('b.status != :c')->setParameter('c', ReservationStatus::Cancelled->value)
            ->groupBy('r.id')->addGroupBy('r.title')->orderBy('total', 'DESC')->setMaxResults($limit)
            ->getQuery()->getArrayResult();
    }
}
