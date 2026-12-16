<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Le catalogue d'OpenArchi : `data/catalogue.json`, généré par
 * `outils/generer.py`. Servi tel quel par `/api.json`.
 */
final class Catalogue
{
    public function __construct(
        #[Autowire('%env(resolve:CATALOGUE_CHEMIN)%')] private string $chemin,
    ) {
    }

    /**
     * Les octets du catalogue. Lève si le fichier manque ou n'est pas du JSON :
     * un service qui répond 200 avec une liste vide est pire qu'un service qui
     * dit franchement qu'il n'a rien.
     */
    public function brut(): string
    {
        $brut = @file_get_contents($this->chemin);
        if ($brut === false) {
            throw new \RuntimeException("introuvable : {$this->chemin}");
        }
        json_decode($brut, flags: JSON_THROW_ON_ERROR);

        return $brut;
    }
}
