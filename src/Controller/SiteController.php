<?php

namespace App\Controller;

use App\Entity\Page;
use App\Entity\TypePage;
use App\Repository\PageRepository;
use App\Service\Rendu;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;

/**
 * Le site : `/`, `/wiki`, `/wiki/{page}`, `/news`, `/news/{version}`. Avec et sans barre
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
     * La fenêtre « À propos » de l'extension (760 × 440 dans Revit) ouvre
     * `/extension?version=…` ; site.css la met en compact à cette taille.
     * `?theme` est lu par theme.js.
     */
    #[Route('/extension', name: 'extension')]
    public function extension(Request $requete): Response
    {
        $version = (string) $requete->query->get('version', '');

        return $this->page('extension.html.twig', [
            'version' => preg_match('/^'.Page::REGEX_VERSION.'$/', $version) ? ltrim($version, 'v') : null,
        ]);
    }

    /**
     * L'accueil du site. Les extensions jusqu'à la 2.15 ouvrent `/?version=…` :
     * elles gardent la page de l'extension.
     */
    #[Route('/', name: 'accueil')]
    public function accueil(Request $requete): Response
    {
        if ($requete->query->has('version')) {
            return $this->extension($requete);
        }
        $versions = $this->pages->versionsPubliees();

        return $this->page('accueil.html.twig', [
            'derniere' => $versions ? $this->pages->publiee(TypePage::News, $versions[0]) : null,
        ]);
    }

    /** L'index de la documentation : les pages publiées, par rubrique. */
    #[Route('/wiki{barre}', name: 'wiki', requirements: ['barre' => '/?'], defaults: ['barre' => ''])]
    public function wiki(): Response
    {
        $rubriques = [];
        foreach ($this->pages->docPubliee() as $page) {
            $rubriques[$page->getRubrique()][] = $page;
        }

        return $this->page('wiki.html.twig', ['rubriques' => $rubriques]);
    }

    /** Une page de la documentation, avec ses voisines dans l'ordre de lecture. */
    #[Route('/wiki/{cle}', name: 'wiki_page', requirements: ['cle' => Page::REGEX_VERSION])]
    public function wikiPage(string $cle): Response
    {
        $toutes = $this->pages->docPubliee();
        $i = array_search($cle, array_map(fn (Page $p) => $p->getCle(), $toutes), true);
        if ($i === false) {
            throw new NotFoundHttpException("aucune page publiée : $cle");
        }

        return $this->page('wiki_page.html.twig', [
            'page' => $toutes[$i],
            'toutes' => $toutes,
            'precedente' => $toutes[$i - 1] ?? null,
            'suivante' => $toutes[$i + 1] ?? null,
            'sections' => $this->rendu->sections($toutes[$i], pourApi: false),
        ]);
    }

    /** Sans version : la note la plus récente. Version inconnue : 200 « pas encore de note ». */
    #[Route('/news{barre}', name: 'news', requirements: ['barre' => '/?'], defaults: ['barre' => ''])]
    #[Route('/news/{version}', name: 'news_version', requirements: ['version' => Page::REGEX_VERSION])]
    public function news(?string $version = null): Response
    {
        $notes = $this->pages->notesPubliees();
        $i = $version === null ? ($notes ? 0 : false)
            : array_search($version, array_map(fn (Page $p) => $p->getCle(), $notes), true);
        $page = $i === false ? null : $notes[$i];

        return $this->page('news.html.twig', [
            'notes' => $notes,
            'page' => $page,
            'demandee' => $page ? null : $version,
            // Plus ancienne à gauche, plus récente à droite, comme une frise.
            'precedente' => $page ? ($notes[$i + 1] ?? null) : null,
            'suivante' => $page && $i > 0 ? $notes[$i - 1] : null,
            'sections' => $page ? $this->rendu->sections($page, pourApi: false) : [],
        ]);
    }

    private function page(string $gabarit, array $vars = []): Response
    {
        return new Response($this->twig->render($gabarit, $vars + ['rendu' => $this->rendu]));
    }
}
