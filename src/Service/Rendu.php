<?php

namespace App\Service;

use App\Entity\Page;
use App\Entity\Section;
use Psr\Log\LoggerInterface;
use Twig\Environment;

/**
 * Le seul endroit qui transforme le contenu en HTML : les pages du site et
 * l'API passent par ici, le HTML est donc le même partout.
 */
final class Rendu
{
    /**
     * Étiquettes à taper dans le texte ou le titre d'une section : un outil
     * en bêta, un outil qui en sort. Rendues en pastille (composants.css).
     */
    public const ETIQUETTES = [
        '[bêta]' => '<span class="pastille pastille--attente">Bêta</span>',
        '[beta]' => '<span class="pastille pastille--attente">Bêta</span>',
        '[release]' => '<span class="pastille pastille--ok">Release</span>',
    ];

    public function __construct(private Environment $twig, private LoggerInterface $logger)
    {
    }

    /**
     * Les sections à montrer. L'API n'a pas les sections « site web
     * seulement » (ex. : l'installation, inutile dans Revit).
     *
     * @return list<Section>
     */
    public function sections(Page $page, bool $pourApi): array
    {
        return array_values(array_filter(
            $page->getSections()->toArray(),
            fn (Section $s) => !($pourApi && $s->isWebSeulement()),
        ));
    }

    /** Remplace les étiquettes `[bêta]`, `[release]` par leur pastille ; le HTML reçu est déjà sûr. */
    public function etiquettes(string $html): string
    {
        return strtr($html, self::ETIQUETTES);
    }

    /**
     * Le HTML d'une section. Avec `$hote` (`https://cloud.418.archi`), les
     * images et liens internes deviennent absolus, pour un client qui tourne
     * sur un autre domaine ; les `#ancre` restent relatives.
     */
    public function section(Section $section, ?string $hote = null): string
    {
        $blocs = '';
        foreach ($section->getBlocs() as $bloc) {
            $type = $bloc['type'] ?? '';
            if (!in_array($type, ['texte', 'code'], true)) {
                $this->logger->warning('type de bloc inconnu', ['type' => $type, 'ancre' => $section->getAncre()]);
                continue;
            }
            $rendu = $this->twig->render("blocs/$type.html.twig", ['bloc' => $bloc]);
            // Pas dans un bloc de code : `[bêta]` y reste du texte.
            $blocs .= $type === 'texte' ? $this->etiquettes($rendu) : $rendu;
        }
        $html = $this->twig->render('partials/section.html.twig', [
            'section' => $section,
            'titre' => $this->etiquettes(htmlspecialchars($section->getTitre())),
            'blocs' => $blocs,
        ]);

        return $hote === null ? $html : preg_replace('#\b(src|href)="/(?!/)#', '$1="'.$hote.'/', $html);
    }
}
