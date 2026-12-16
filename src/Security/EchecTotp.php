<?php

namespace App\Security;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;
use Symfony\Component\Security\Http\SecurityRequestAttributes;

/**
 * Un code TOTP faux. `login_throttling` ne protège que le mot de passe : sans
 * cette limite, un mot de passe qui a fuité laisserait essayer les codes à
 * volonté. Au 5ᵉ échec par IP : session détruite, retour à la connexion, et
 * BlocageTotp refuse toute tentative pendant 15 minutes.
 */
final class EchecTotp implements AuthenticationFailureHandlerInterface
{
    public const MESSAGE = 'Trop de codes faux : réessayez dans 15 minutes.';

    public function __construct(private RateLimiterFactoryInterface $totpLimiter)
    {
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        $session = $request->getSession();
        $limite = $this->totpLimiter->create($request->getClientIp())->consume(1);
        if (!$limite->isAccepted() || $limite->getRemainingTokens() === 0) {
            $session->invalidate();
            $session->getFlashBag()->add('erreur', self::MESSAGE);

            return new RedirectResponse('/login');
        }
        $session->set(SecurityRequestAttributes::AUTHENTICATION_ERROR, $exception);

        return new RedirectResponse('/2fa');
    }
}
