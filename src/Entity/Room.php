<?php
namespace App\Entity;

use App\Repository\RoomRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/** Chambre : le « produit » que le client réserve. */
#[ORM\Entity(repositoryClass: RoomRepository::class)]
class Room
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank, Assert\Length(min: 3, max: 120)]
    private ?string $title = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank, Assert\Length(max: 2000)]
    private ?string $description = null;

    /** Prix par nuit, en dinars (TND). */
    #[ORM\Column]
    #[Assert\NotNull, Assert\Range(min: 1, max: 100000)]
    private ?int $pricePerNight = null;

    #[ORM\Column]
    #[Assert\NotNull, Assert\Range(min: 1, max: 10)]
    private ?int $capacity = 2;

    /** Nom du fichier image dans public/uploads/rooms (rempli par ImageUploader). */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $image = null;

    #[ORM\Column]
    private bool $available = true;

    #[ORM\ManyToOne(inversedBy: 'rooms')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?Category $category = null;

    /** @var Collection<int, Reservation> */
    #[ORM\OneToMany(targetEntity: Reservation::class, mappedBy: 'room')]
    private Collection $reservations;

    public function __construct() { $this->reservations = new ArrayCollection(); }
    public function getId(): ?int { return $this->id; }
    public function getTitle(): ?string { return $this->title; }
    public function setTitle(?string $v): static { $this->title = $v; return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $v): static { $this->description = $v; return $this; }
    public function getPricePerNight(): ?int { return $this->pricePerNight; }
    public function setPricePerNight(?int $v): static { $this->pricePerNight = $v; return $this; }
    public function getCapacity(): ?int { return $this->capacity; }
    public function setCapacity(?int $v): static { $this->capacity = $v; return $this; }
    public function getImage(): ?string { return $this->image; }
    public function setImage(?string $v): static { $this->image = $v; return $this; }
    public function isAvailable(): bool { return $this->available; }
    public function setAvailable(bool $v): static { $this->available = $v; return $this; }
    public function getCategory(): ?Category { return $this->category; }
    public function setCategory(?Category $v): static { $this->category = $v; return $this; }
    public function getReservations(): Collection { return $this->reservations; }
    public function __toString(): string { return (string) $this->title; }
}
