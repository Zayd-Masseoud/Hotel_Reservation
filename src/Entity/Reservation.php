<?php
namespace App\Entity;

use App\Enum\ReservationStatus;
use App\Repository\ReservationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/** Réservation d'une chambre par un client, entre deux dates. */
#[ORM\Entity(repositoryClass: ReservationRepository::class)]
class Reservation
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'reservations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $client = null;

    #[ORM\ManyToOne(inversedBy: 'reservations')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?Room $room = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Assert\NotNull(message: "Indiquez la date d'arrivée.")]
    #[Assert\GreaterThanOrEqual('today', message: "La date d'arrivée ne peut pas être passée.", groups: ['booking'])]
    private ?\DateTimeImmutable $startDate = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Assert\NotNull(message: 'Indiquez la date de départ.')]
    #[Assert\GreaterThan(propertyPath: 'startDate', message: "Le départ doit être après l'arrivée.")]
    private ?\DateTimeImmutable $endDate = null;

    #[ORM\Column]
    #[Assert\NotNull, Assert\Range(min: 1, max: 10)]
    private ?int $guests = 1;

    /** Prix figé au moment de la réservation (nuits x prix de la chambre). */
    #[ORM\Column]
    private int $totalPrice = 0;

    #[ORM\Column(length: 20, enumType: ReservationStatus::class)]
    private ReservationStatus $status = ReservationStatus::Pending;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct() { $this->createdAt = new \DateTimeImmutable(); }

    #[Assert\IsTrue(message: 'Le nombre de personnes dépasse la capacité de la chambre.')]
    public function isCapacityRespected(): bool
    {
        return !$this->room || !$this->guests || $this->guests <= $this->room->getCapacity();
    }

    public function getNights(): int
    {
        return $this->startDate && $this->endDate ? (int) $this->startDate->diff($this->endDate)->days : 0;
    }

    public function computeTotal(): void
    {
        $this->totalPrice = $this->getNights() * $this->room->getPricePerNight();
    }

    /** Le client peut annuler tant que le séjour n'a pas commencé. */
    public function isCancellable(): bool
    {
        return ReservationStatus::Cancelled !== $this->status && $this->startDate > new \DateTimeImmutable('today');
    }

    public function getId(): ?int { return $this->id; }
    public function getClient(): ?User { return $this->client; }
    public function setClient(?User $v): static { $this->client = $v; return $this; }
    public function getRoom(): ?Room { return $this->room; }
    public function setRoom(?Room $v): static { $this->room = $v; return $this; }
    public function getStartDate(): ?\DateTimeImmutable { return $this->startDate; }
    public function setStartDate(?\DateTimeImmutable $v): static { $this->startDate = $v; return $this; }
    public function getEndDate(): ?\DateTimeImmutable { return $this->endDate; }
    public function setEndDate(?\DateTimeImmutable $v): static { $this->endDate = $v; return $this; }
    public function getGuests(): ?int { return $this->guests; }
    public function setGuests(?int $v): static { $this->guests = $v; return $this; }
    public function getTotalPrice(): int { return $this->totalPrice; }
    public function getStatus(): ReservationStatus { return $this->status; }
    public function setStatus(ReservationStatus $v): static { $this->status = $v; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
