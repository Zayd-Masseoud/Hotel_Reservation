<?php
namespace App\Security;

use App\Entity\Reservation;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/** Un client ne peut annuler que SES réservations (protection contre l'IDOR). */
class ReservationVoter extends Voter
{
    public const CANCEL = 'RESERVATION_CANCEL';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::CANCEL === $attribute && $subject instanceof Reservation;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ...$extra): bool
    {
        return $subject->getClient() === $token->getUser();
    }
}
