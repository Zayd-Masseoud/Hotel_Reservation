<?php
namespace App\Command;

use App\Entity\Category;
use App\Entity\Reservation;
use App\Entity\Room;
use App\Entity\User;
use App\Enum\ReservationStatus;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand('app:seed', 'Insère les données de démonstration (si la base est vide)')]
class SeedCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserRepository $users,
        private UserPasswordHasherInterface $hasher,
        private string $uploadDir,
        private string $demoDir,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if ($this->users->count() > 0) {
            $output->writeln('Base déjà remplie : rien à faire.');

            return Command::SUCCESS;
        }
        $this->user('Administrateur', 'admin@hotel.test', 'Admin1234!', ['ROLE_ADMIN']);
        $sami = $this->user('Sami Ben Ali', 'client@hotel.test', 'Client1234!');
        $ines = $this->user('Ines Trabelsi', 'ines@hotel.test', 'Client1234!');

        $rooms = [];
        foreach ([
            ['Standard', "L'essentiel, tout confort", [
                ['Chambre Médina', 'Chambre calme avec lit double, climatisation et wifi. Vue sur la cour intérieure.', 120, 2],
                ['Chambre Jasmin', 'Deux lits simples, bureau et salle de bain avec douche italienne.', 140, 2],
            ]],
            ['Familiale', 'Pour les séjours en famille', [
                ['Chambre Oliviers', 'Un lit double et deux lits simples, coin salon et vue sur le jardin.', 230, 4],
                ['Chambre Oasis', 'Grande chambre pour cinq personnes avec terrasse ombragée.', 280, 5],
            ]],
            ['Suite', 'Espace et vue sur la mer', [
                ['Suite Carthage', 'Salon séparé, baignoire et balcon face à la mer.', 420, 3],
                ['Suite Azur', 'La plus grande suite : terrasse panoramique et petit-déjeuner inclus.', 550, 4],
            ]],
        ] as [$name, $desc, $list]) {
            $this->em->persist($cat = (new Category())->setName($name)->setDescription($desc));
            foreach ($list as [$title, $text, $price, $cap]) {
                $file = 'demo-'.(count($rooms) + 1).'.jpg';
                copy($this->demoDir.'/room-'.(count($rooms) + 1).'.jpg', $this->uploadDir.'/'.$file);
                $this->em->persist($rooms[] = (new Room())->setTitle($title)->setDescription($text)->setPricePerNight($price)->setCapacity($cap)->setCategory($cat)->setImage($file));
            }
        }
        // [client, chambre, arrivée (jours à partir d'aujourd'hui), nuits, personnes, statut]
        foreach ([
            [$sami, 0, 5, 3, 2, ReservationStatus::Confirmed],
            [$sami, 4, 20, 2, 2, ReservationStatus::Pending],
            [$ines, 2, 7, 4, 4, ReservationStatus::Confirmed],
            [$ines, 0, 15, 2, 1, ReservationStatus::Cancelled],
            [$ines, 0, 25, 2, 2, ReservationStatus::Confirmed],
            [$sami, 1, -10, 2, 2, ReservationStatus::Confirmed],
        ] as [$client, $i, $in, $nights, $guests, $status]) {
            $start = (new \DateTimeImmutable('today'))->modify("$in days");
            $r = (new Reservation())->setClient($client)->setRoom($rooms[$i])->setGuests($guests)->setStatus($status)
                ->setStartDate($start)->setEndDate($start->modify("+$nights days"));
            $r->computeTotal();
            $this->em->persist($r);
        }
        $this->em->flush();
        $output->writeln('Données de démonstration insérées.');

        return Command::SUCCESS;
    }

    private function user(string $name, string $email, string $password, array $roles = []): User
    {
        $u = (new User())->setFullName($name)->setEmail($email)->setRoles($roles)->setPhone('20 000 000');
        $u->setPassword($this->hasher->hashPassword($u, $password));
        $this->em->persist($u);

        return $u;
    }
}
