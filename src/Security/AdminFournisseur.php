<?php

namespace App\Security;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * Construit l'administrateur depuis ADMIN_NOM, ADMIN_HASH et ADMIN_TOTP.
 * Sans hash ou sans secret TOTP, personne ne se connecte : une pile mal
 * configurée ne doit jamais ouvrir l'admin sans second facteur.
 *
 * @implements UserProviderInterface<Admin>
 */
final class AdminFournisseur implements UserProviderInterface
{
    public function __construct(
        #[Autowire('%env(ADMIN_NOM)%')] private string $nom,
        #[Autowire('%env(ADMIN_HASH)%')] private string $hash,
        #[Autowire('%env(ADMIN_TOTP)%')] private string $secretTotp,
    ) {
    }

    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        if ($this->nom === '' || $this->hash === '' || $this->secretTotp === '' || $identifier !== $this->nom) {
            throw new UserNotFoundException();
        }

        return new Admin($this->nom, $this->hash, $this->secretTotp);
    }

    public function refreshUser(UserInterface $user): UserInterface
    {
        if (!$user instanceof Admin) {
            throw new UnsupportedUserException();
        }

        return $this->loadUserByIdentifier($user->getUserIdentifier());
    }

    public function supportsClass(string $class): bool
    {
        return $class === Admin::class;
    }
}
