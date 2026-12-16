<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Twig\Environment;

final class ConnexionController
{
    /** Le formulaire ; le POST est traité par `form_login` (security.yaml). */
    #[Route('/login', name: 'connexion', methods: ['GET', 'POST'])]
    public function connexion(AuthenticationUtils $auth, Environment $twig): Response
    {
        return new Response($twig->render('securite/connexion.html.twig', [
            'dernier_nom' => $auth->getLastUsername(),
            'erreur' => $auth->getLastAuthenticationError(),
        ]));
    }
}
