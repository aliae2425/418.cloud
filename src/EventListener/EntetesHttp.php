<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;

/**
 * Pose les en-têtes communs et répond 304 quand l'ETag n'a pas bougé.
 *
 * Priorité 10 : avant le ResponseListener de Symfony, qui vide le corps des
 * HEAD. Sinon l'ETag d'un HEAD serait celui d'un corps vide.
 */
#[AsEventListener(priority: 10)]
final class EntetesHttp
{
    /** Préfixes de l'administration : jamais en cache, jamais en CORS. */
    private const PRIVES = ['/admin', '/login', '/2fa', '/logout'];

    public function __invoke(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }
        $requete = $event->getRequest();
        $reponse = $event->getResponse();
        $chemin = $requete->getPathInfo();

        foreach (self::PRIVES as $prefixe) {
            if (str_starts_with($chemin, $prefixe)) {
                $reponse->headers->set('Cache-Control', 'private, no-store');

                return;
            }
        }

        // Le volet de l'extension tourne sur une origine locale (WebView2) :
        // sans CORS, le navigateur refuse la réponse. L'ETag doit être EXPOSÉ,
        // sinon le script ne le voit pas et le 304 ne sert à rien.
        if ($chemin === '/api.json' || str_starts_with($chemin, '/api/')) {
            $reponse->headers->set('Access-Control-Allow-Origin', '*');
            $reponse->headers->set('Access-Control-Expose-Headers', 'ETag');
        }

        if (!$reponse->headers->hasCacheControlDirective('max-age')
            && !$reponse->headers->hasCacheControlDirective('no-store')) {
            // Toujours revalider : une modification de l'admin se voit à la
            // requête suivante, et le 304 ne coûte presque rien.
            $reponse->headers->set('Cache-Control', 'no-cache');
        }

        if ($reponse->getStatusCode() === 200 && $requete->isMethodCacheable()) {
            $reponse->setEtag(substr(hash('sha256', (string) $reponse->getContent()), 0, 16));
            // Gère aussi la forme faible W/"…" qu'un proxy qui compresse envoie.
            $reponse->isNotModified($requete);
        }
    }
}
