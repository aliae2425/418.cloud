<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Sous `/api`, les erreurs sont du JSON `{"erreur": "…"}`, comme le reste de
 * l'API. Une erreur interne ne dévoile pas son message.
 */
#[AsEventListener]
final class ErreursApi
{
    public function __invoke(ExceptionEvent $event): void
    {
        $chemin = $event->getRequest()->getPathInfo();
        if ($chemin !== '/api.json' && !str_starts_with($chemin, '/api/')) {
            return;
        }
        $e = $event->getThrowable();
        [$statut, $message, $entetes] = $e instanceof HttpExceptionInterface
            ? [$e->getStatusCode(), $e->getMessage(), $e->getHeaders()]
            : [500, 'erreur interne', []];

        $event->setResponse((new JsonResponse(['erreur' => $message], $statut, $entetes))
            ->setEncodingOptions(JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
