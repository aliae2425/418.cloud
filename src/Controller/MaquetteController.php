<?php

namespace App\Controller;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;

/**
 * Maquettes de mise en page, sans données (lorem ipsum) : l'accueil, l'index
 * de la documentation et une page type. Seulement en développement : en
 * production, ces adresses répondent 404.
 */
#[Route('/maquette', methods: ['GET', 'HEAD'])]
final class MaquetteController
{
    public function __construct(
        private Environment $twig,
        #[Autowire('%kernel.debug%')] private bool $debug,
    ) {
    }

    #[Route('', name: 'maquette_accueil')]
    public function accueil(): Response
    {
        return $this->page('maquette/accueil.html.twig');
    }

    #[Route('/doc', name: 'maquette_doc')]
    public function doc(): Response
    {
        return $this->page('maquette/doc.html.twig');
    }

    #[Route('/doc/page', name: 'maquette_page')]
    public function pageType(): Response
    {
        return $this->page('maquette/page.html.twig');
    }

    private function page(string $gabarit): Response
    {
        if (!$this->debug) {
            throw new NotFoundHttpException();
        }

        return new Response($this->twig->render($gabarit), 200, ['X-Robots-Tag' => 'noindex']);
    }
}
