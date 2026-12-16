<?php

namespace App\EventListener;

use App\Security\EchecTotp;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

/**
 * Pendant le blocage, une IP qui a épuisé ses codes TOTP ne peut ni
 * resoumettre un mot de passe ni un code, même le bon. Priorité 9 : avant le
 * pare-feu (8), donc avant toute vérification.
 */
#[AsEventListener(priority: 9)]
final class BlocageTotp
{
    public function __construct(private RateLimiterFactoryInterface $totpLimiter)
    {
    }

    public function __invoke(RequestEvent $event): void
    {
        $requete = $event->getRequest();
        if (!$event->isMainRequest() || !$requete->isMethod('POST')
            || !in_array($requete->getPathInfo(), ['/login', '/2fa_check'], true)) {
            return;
        }
        if ($this->totpLimiter->create($requete->getClientIp())->consume(0)->getRemainingTokens() > 0) {
            return;
        }
        $requete->getSession()->getFlashBag()->add('erreur', EchecTotp::MESSAGE);
        $event->setResponse(new RedirectResponse('/login'));
    }
}
