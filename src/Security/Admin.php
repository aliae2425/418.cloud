<?php

namespace App\Security;

use Scheb\TwoFactorBundle\Model\Totp\TotpConfiguration;
use Scheb\TwoFactorBundle\Model\Totp\TotpConfigurationInterface;
use Scheb\TwoFactorBundle\Model\Totp\TwoFactorInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/** L'administrateur unique. Pas de table : il vient des variables ADMIN_*. */
final class Admin implements UserInterface, PasswordAuthenticatedUserInterface, TwoFactorInterface
{
    public function __construct(
        private string $nom,
        private string $hash,
        private string $secretTotp,
    ) {
    }

    public function getUserIdentifier(): string { return $this->nom; }
    public function getRoles(): array { return ['ROLE_ADMIN']; }
    public function getPassword(): string { return $this->hash; }
    public function eraseCredentials(): void {}

    public function isTotpAuthenticationEnabled(): bool { return $this->secretTotp !== ''; }
    public function getTotpAuthenticationUsername(): string { return $this->nom; }

    /** 6 chiffres, 30 s, SHA-1 : ce que lisent toutes les applications d'authentification. */
    public function getTotpAuthenticationConfiguration(): ?TotpConfigurationInterface
    {
        return new TotpConfiguration($this->secretTotp, TotpConfiguration::ALGORITHM_SHA1, 30, 6);
    }
}
