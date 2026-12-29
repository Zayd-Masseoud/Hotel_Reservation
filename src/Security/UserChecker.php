<?php
namespace App\Security;

use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/** Empêche la connexion d'un client désactivé par l'administrateur. */
class UserChecker implements UserCheckerInterface
{
    public function checkPreAuth(UserInterface $user): void {}

    // Après vérification du mot de passe : on ne révèle pas l'état du compte à un inconnu
    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void
    {
        if ($user instanceof User && !$user->isActive()) {
            throw new CustomUserMessageAccountStatusException('Votre compte est désactivé.');
        }
    }
}
