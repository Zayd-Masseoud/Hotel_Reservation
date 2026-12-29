<?php
namespace App\Tests;

use App\Entity\Reservation;
use App\Entity\Room;
use App\Entity\User;
use App\Enum\ReservationStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class AppTest extends WebTestCase
{
    private KernelBrowser $c;

    protected function setUp(): void { $this->c = static::createClient(); }
    private function em(): EntityManagerInterface { return static::getContainer()->get(EntityManagerInterface::class); }
    private function as(string $email): void { $this->c->loginUser($this->em()->getRepository(User::class)->findOneBy(['email' => $email])); }
    private function room(string $title): Room { return $this->em()->getRepository(Room::class)->findOneBy(['title' => $title]); }
    private function day(int $n): string { return (new \DateTimeImmutable("$n days"))->format('Y-m-d'); }

    private function book(Room $room, int $in, int $out, int $guests = 1): void
    {
        $this->c->request('GET', '/chambre/'.$room->getId());
        $this->c->submitForm('Réserver', ['booking[startDate]' => $this->day($in), 'booking[endDate]' => $this->day($out), 'booking[guests]' => $guests]);
    }

    public function testRegisterThenLogin(): void
    {
        $this->c->request('GET', '/inscription');
        $this->c->submitForm("S'inscrire", ['user[fullName]' => '<script>alert(1)</script>', 'user[email]' => 'new@hotel.test', 'user[phone]' => '20123456', 'user[plainPassword][first]' => 'Secret123!', 'user[plainPassword][second]' => 'Secret123!']);
        $this->assertResponseRedirects('/connexion');
        $user = $this->em()->getRepository(User::class)->findOneBy(['email' => 'new@hotel.test']);
        $this->assertNotSame('Secret123!', $user->getPassword(), 'mot de passe haché');
        $this->c->request('GET', '/connexion');
        $this->c->submitForm('Se connecter', ['_username' => 'new@hotel.test', '_password' => 'Secret123!']);
        $this->c->followRedirect();
        $this->c->followRedirect();
        $this->assertSelectorTextContains('h1', 'Mes réservations');
        // XSS : le nom est affiché échappé
        $this->assertStringContainsString('&lt;script&gt;alert(1)', $this->c->getResponse()->getContent());
        $this->assertStringNotContainsString('<script>alert(1)', $this->c->getResponse()->getContent());
    }

    public function testDisabledAccountCannotLogin(): void
    {
        $em = $this->em();
        $u = (new User())->setEmail('off@hotel.test')->setFullName('Off')->setActive(false);
        $u->setPassword(static::getContainer()->get('security.user_password_hasher')->hashPassword($u, 'Secret123!'));
        $em->persist($u); $em->flush();
        $this->c->request('GET', '/connexion');
        $this->c->submitForm('Se connecter', ['_username' => 'off@hotel.test', '_password' => 'Secret123!']);
        $this->c->followRedirect();
        $this->assertSelectorTextContains('.alert-danger', 'désactivé');
    }

    public function testSearchCriteria(): void
    {
        $count = fn (string $q) => $this->c->request('GET', '/?'.$q)->filter('.card-img-top')->count();
        $this->assertSame(6, $count(''));
        $this->assertSame(2, $count('maxPrice=200'));
        $this->assertSame(1, $count('guests=5'));
        $this->assertSame(1, $count('q=carthage'));
        $this->assertSame(0, $count('q='.urlencode("' OR 1=1 --")), 'injection SQL sans effet');
        $this->assertSame(4, $count('start='.$this->day(6).'&end='.$this->day(9)), 'Médina et Oliviers occupées');
    }

    public function testBookingPriceOverlapAndCapacity(): void
    {
        $this->as('client@hotel.test');
        $room = $this->room('Chambre Jasmin');
        $this->book($room, 40, 43, 2);
        $this->assertResponseRedirects('/compte/reservations');
        $repo = $this->em()->getRepository(Reservation::class);
        $r = $repo->findOneBy(['room' => $room->getId()], ['id' => 'DESC']);
        $this->assertSame(420, $r->getTotalPrice());
        $n = $repo->count();
        $this->book($room, 42, 45);
        $this->c->followRedirect();
        $this->assertSelectorTextContains('.alert-danger', 'déjà réservée');
        $this->book($room, 50, 51, 9);
        $this->assertResponseStatusCodeSame(422);
        $this->book($room, 50, 49);
        $this->assertResponseStatusCodeSame(422);
        $this->book($room, -3, 2);
        $this->assertResponseStatusCodeSame(422);
        $this->assertSame($n, $this->em()->getRepository(Reservation::class)->count());
        $this->book($room, 43, 44); // arrivée le jour du départ précédent : autorisé
        $this->assertResponseRedirects('/compte/reservations');
    }

    public function testAccessControlCsrfAndIdor(): void
    {
        $this->c->request('GET', '/admin');
        $this->assertResponseRedirects('/connexion');
        $this->as('client@hotel.test');
        foreach (['/admin', '/admin/chambres', '/admin/clients'] as $url) {
            $this->c->request('GET', $url);
            $this->assertResponseStatusCodeSame(403);
        }
        $ines = $this->em()->getRepository(User::class)->findOneBy(['email' => 'ines@hotel.test']);
        $other = $this->em()->getRepository(Reservation::class)->findOneBy(['client' => $ines]);
        $token = $this->c->request('GET', '/compte/reservations')->filter('input[name=_token]')->attr('value');
        $this->c->request('POST', "/compte/reservations/{$other->getId()}/annuler", ['_token' => $token]);
        $this->assertResponseStatusCodeSame(403, "réservation d'un autre client");
        $sami = $this->em()->getRepository(User::class)->findOneBy(['email' => 'client@hotel.test']);
        $mine = $this->em()->getRepository(Reservation::class)->findOneBy(['client' => $sami, 'status' => ReservationStatus::Pending]);
        $this->c->request('POST', "/compte/reservations/{$mine->getId()}/annuler", ['_token' => 'faux']);
        $this->assertSame(ReservationStatus::Pending, $this->em()->find(Reservation::class, $mine->getId())->getStatus(), 'CSRF bloqué');
        $this->c->request('POST', "/compte/reservations/{$mine->getId()}/annuler", ['_token' => $token]);
        $this->em()->clear();
        $this->assertSame(ReservationStatus::Cancelled, $this->em()->find(Reservation::class, $mine->getId())->getStatus());
        $this->assertResponseHasHeader('Content-Security-Policy');
    }

    public function testAdminRoomCrudAndUpload(): void
    {
        $this->as('admin@hotel.test');
        $cat = $this->room('Suite Azur')->getCategory()->getId();
        $demo = dirname(__DIR__).'/demo';
        $fields = ['room[title]' => 'Suite Test', 'room[category]' => $cat, 'room[description]' => 'Une suite', 'room[pricePerNight]' => 300, 'room[capacity]' => 2, 'room[available]' => true];
        $this->c->request('GET', '/admin/chambres/ajouter');
        $this->c->submitForm('Enregistrer', $fields + ['room[imageFile]' => $demo.'/fausse-image.jpg']);
        $this->assertResponseStatusCodeSame(422, 'PHP déguisé en JPG refusé');
        $this->c->request('GET', '/admin/chambres/ajouter');
        $this->c->submitForm('Enregistrer', $fields + ['room[imageFile]' => $demo.'/photo-a-uploader.jpg']);
        $this->assertResponseRedirects('/admin/chambres');
        $room = $this->room('Suite Test');
        $file = dirname(__DIR__).'/public/uploads/rooms/'.$room->getImage();
        $this->assertFileExists($file);
        $this->c->request('GET', "/admin/chambres/{$room->getId()}/modifier");
        $this->c->submitForm('Enregistrer', ['room[pricePerNight]' => 350]);
        $this->em()->clear();
        $this->assertSame(350, $this->room('Suite Test')->getPricePerNight());
        $token = $this->c->request('GET', '/admin/chambres')->filter('input[name=_token]')->attr('value');
        $this->c->request('POST', "/admin/chambres/{$room->getId()}/supprimer", ['_token' => $token]);
        $this->assertFileDoesNotExist($file);
        // Une chambre avec réservations est protégée
        $id = $this->room('Chambre Médina')->getId();
        $this->c->request('POST', "/admin/chambres/$id/supprimer", ['_token' => $token]);
        $this->assertNotNull($this->room('Chambre Médina'));
    }

    public function testAdminOtherCrud(): void
    {
        $this->as('admin@hotel.test');
        $this->c->request('GET', '/admin/categories/ajouter');
        $this->c->submitForm('Enregistrer', ['category[name]' => 'Cat Test']);
        $this->assertResponseRedirects('/admin/categories');
        $this->c->request('GET', '/admin/clients/ajouter');
        $this->c->submitForm('Enregistrer', ['user[fullName]' => 'Client Test', 'user[email]' => 'ct@hotel.test', 'user[plainPassword][first]' => 'Secret123!', 'user[plainPassword][second]' => 'Secret123!', 'user[active]' => true]);
        $this->assertResponseRedirects('/admin/clients');
        $u = $this->em()->getRepository(User::class)->findOneBy(['email' => 'ct@hotel.test']);
        $room = $this->room('Suite Azur')->getId();
        $this->c->request('GET', '/admin/reservations/ajouter');
        $f = ['admin_reservation[client]' => $u->getId(), 'admin_reservation[room]' => $room, 'admin_reservation[startDate]' => $this->day(60), 'admin_reservation[endDate]' => $this->day(62), 'admin_reservation[guests]' => 2, 'admin_reservation[status]' => 'pending'];
        $this->c->submitForm('Enregistrer', $f);
        $this->assertResponseRedirects('/admin/reservations');
        $this->c->request('GET', '/admin/reservations/ajouter');
        $this->c->submitForm('Enregistrer', $f);
        $this->assertStringContainsString('déjà réservée', $this->c->getResponse()->getContent());
        $r = $this->em()->getRepository(Reservation::class)->findOneBy(['client' => $u->getId()]);
        $token = $this->c->request('GET', '/admin/reservations')->filter('input[name=_token]')->attr('value');
        $this->c->request('POST', "/admin/reservations/{$r->getId()}/statut/confirmed", ['_token' => $token]);
        $this->em()->clear();
        $this->assertSame(ReservationStatus::Confirmed, $this->em()->find(Reservation::class, $r->getId())->getStatus());
        $this->c->request('GET', "/admin/reservations/{$r->getId()}/modifier");
        $this->c->submitForm('Enregistrer', ['admin_reservation[endDate]' => $this->day(63)]);
        $this->em()->clear();
        $this->assertSame(1650, $this->em()->find(Reservation::class, $r->getId())->getTotalPrice());
        $this->c->request('POST', "/admin/reservations/{$r->getId()}/supprimer", ['_token' => $token]);
        $this->c->request('POST', "/admin/clients/{$u->getId()}/supprimer", ['_token' => $token]);
        $this->assertNull($this->em()->getRepository(User::class)->findOneBy(['email' => 'ct@hotel.test']));
        foreach (['', '/chambres', '/categories', '/reservations?statut=pending', '/clients'] as $p) {
            $this->c->request('GET', "/admin$p");
            $this->assertResponseIsSuccessful();
        }
    }
}
