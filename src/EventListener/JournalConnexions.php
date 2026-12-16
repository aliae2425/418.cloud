<?php

namespace App\EventListener;

use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

/** Chaque connexion, réussie ou non, avec l'IP : une ligne sur stderr (docker logs). */
final class JournalConnexions
{
    public function __construct(private LoggerInterface $logger)
    {
    }

    #[AsEventListener]
    public function reussie(LoginSuccessEvent $event): void
    {
        $this->logger->notice('connexion admin réussie', ['ip' => $event->getRequest()->getClientIp()]);
    }

    #[AsEventListener]
    public function echouee(LoginFailureEvent $event): void
    {
        $this->logger->warning('connexion admin échouée', [
            'ip' => $event->getRequest()->getClientIp(),
            'raison' => $event->getException()->getMessageKey(),
        ]);
    }
}
