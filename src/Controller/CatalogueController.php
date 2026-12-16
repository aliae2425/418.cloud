<?php

namespace App\Controller;

use App\Service\Catalogue;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CatalogueController
{
    public function __construct(private Catalogue $catalogue)
    {
    }

    /** Lu en dur par OpenArchi (418.extension, harnais/catalogue.js). */
    #[Route('/api.json', methods: ['GET', 'HEAD'])]
    public function catalogue(): Response
    {
        try {
            $brut = $this->catalogue->brut();
        } catch (\Throwable $e) {
            return new JsonResponse(['erreur' => 'catalogue illisible : '.$e->getMessage()], 503);
        }

        return (new Response($brut, 200, ['Content-Type' => 'application/json; charset=utf-8']))
            ->setPublic()
            ->setMaxAge(900);
    }

    /** Healthcheck Docker et Traefik : la base ET le catalogue. */
    #[Route('/sante', methods: ['GET', 'HEAD'])]
    public function sante(Connection $base): Response
    {
        try {
            $base->executeQuery('SELECT 1');
            $this->catalogue->brut();
        } catch (\Throwable) {
            return new Response('malade', 503, ['Cache-Control' => 'no-store']);
        }

        return new Response('ok', 200, ['Cache-Control' => 'no-store']);
    }
}
