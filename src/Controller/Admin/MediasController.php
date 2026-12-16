<?php

namespace App\Controller\Admin;

use App\Service\Medias;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/** L'envoi d'image de TinyMCE. `/admin` exige ROLE_ADMIN (security.yaml). */
final class MediasController
{
    #[Route('/admin/medias', name: 'admin_medias', methods: ['POST'])]
    public function envoyer(Request $requete, Medias $medias, CsrfTokenManagerInterface $csrf): JsonResponse
    {
        if (!$csrf->isTokenValid(new CsrfToken('medias', (string) $requete->headers->get('X-CSRF-Token')))) {
            return new JsonResponse(['erreur' => 'jeton CSRF invalide'], 403);
        }
        try {
            return new JsonResponse(['location' => $medias->enregistrer($requete->files->get('file'))]);
        } catch (HttpException $e) {
            return new JsonResponse(['erreur' => $e->getMessage()], $e->getStatusCode());
        }
    }
}
