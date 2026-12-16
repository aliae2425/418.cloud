<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Les images envoyées depuis l'admin, dans le volume. Le nom est l'empreinte
 * du fichier : la même image envoyée deux fois ne prend qu'une place, et un
 * nom choisi par l'utilisateur n'arrive jamais sur le disque.
 */
final class Medias
{
    public const TAILLE_MAX = 5 * 1024 * 1024;

    /** Type réel (lu dans le fichier, pas dans son nom) → extension. Pas de SVG : il peut porter du script. */
    private const TYPES = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];

    public function __construct(#[Autowire('%kernel.project_dir%/var/donnees/medias')] private string $dossier)
    {
    }

    /** Enregistre et renvoie l'URL publique (`/medias/<sha256>.<ext>`). Lève 413 ou 415. */
    public function enregistrer(?UploadedFile $fichier): string
    {
        if ($fichier === null || in_array($fichier->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
            || $fichier->getSize() > self::TAILLE_MAX) {
            throw new HttpException(413, 'image trop lourde (5 Mo au plus)');
        }
        $extension = self::TYPES[$fichier->getMimeType()] ?? throw new HttpException(415, 'PNG, JPEG ou WebP seulement');
        $nom = hash_file('sha256', $fichier->getPathname()).'.'.$extension;
        if (!is_file("{$this->dossier}/$nom")) {
            $fichier->move($this->dossier, $nom);
        }

        return "/medias/$nom";
    }
}
