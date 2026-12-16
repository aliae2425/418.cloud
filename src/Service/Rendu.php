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
            $blocs .= $this->twig->render("blocs/$type.html.twig", ['bloc' => $bloc]);
        }
        $html = $this->twig->render('partials/section.html.twig', ['section' => $section, 'blocs' => $blocs]);

        return $hote === null ? $html : preg_replace('#\b(src|href)="/(?!/)#', '$1="'.$hote.'/', $html);
    }
}
