<?php

namespace App\Controller;

use App\Entity\Page;
use App\Entity\TypePage;
use App\Repository\PageRepository;
use App\Service\Rendu;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;

/**
 * Le site : `/`, `/wiki`, `/news`, `/news/{version}`. Avec et sans barre
 * oblique finale, sans redirection : les liens du site visent `/news/`.
 * (Deux routes `/wiki` et `/wiki/` ne suffisent pas : Symfony redirigerait
 * l'une vers l'autre. D'où le paramètre `{barre}`.)
 */
#[Route(methods: ['GET', 'HEAD'])]
final class SiteController
{
    public function __construct(private Environment $twig, private PageRepository $pages, private Rendu $rendu)
    {
    }

    /**
     * Deux accueils. L'extension ouvre toujours `/?version=…` (modale « À propos »,
     * 760 × 440) : elle a sa vue compacte, sans barre. Un navigateur a la vitrine.
     * `?theme` est lu par theme.js.
     */
    #[Route('/', name: 'accueil')]
    public function accueil(Request $requete): Response
    {
        if ($requete->query->has('version')) {
            return $this->page('accueil_revit.html.twig');
        }
        // Les 3 dernières notes publiées, la plus récente d'abord.
        $notes = array_map(fn ($v) => $this->pages->publiee(TypePage::News, $v), array_slice($this->pages->versionsPubliees(), 0, 3));

        return $this->page('accueil.html.twig', ['notes' => array_filter($notes)]);
    }

    #[Route('/wiki{barre}', name: 'wiki', requirements: ['barre' => '/?'], defaults: ['barre' => ''])]
    public function wiki(): Response
    {
        $page = $this->pages->publiee(TypePage::Wiki, 'wiki');

        return $this->page('wiki.html.twig', [
            'page' => $page,
            'sections' => $page ? $this->rendu->sections($page, pourApi: false) : [],
        ]);
    }

    /** Sans version : la note la plus récente. Version inconnue : 200 « pas encore de note ». */
    #[Route('/news{barre}', name: 'news', requirements: ['barre' => '/?'], defaults: ['barre' => ''])]
    #[Route('/news/{version}', name: 'news_version', requirements: ['version' => Page::REGEX_VERSION])]
    public function news(?string $version = null): Response
    {
        $versions = $this->pages->versionsPubliees();
        $cle = $version ?? $versions[0] ?? null;
        $page = $cle === null ? null : $this->pages->publiee(TypePage::News, $cle);

        return $this->page('news.html.twig', [
            'versions' => $versions,
            'page' => $page,
            'demandee' => $page ? null : $version,
            'sections' => $page ? $this->rendu->sections($page, pourApi: false) : [],
        ]);
    }

    private function page(string $gabarit, array $vars = []): Response
    {
        return new Response($this->twig->render($gabarit, $vars + ['rendu' => $this->rendu]));
    }
}
