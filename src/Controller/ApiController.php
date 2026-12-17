<?php

namespace App\Controller;

use App\Entity\Page;
use App\Entity\TypePage;
use App\Repository\PageRepository;
use App\Service\Rendu;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * L'API de contenu, `format: 1`. Le contrat : les clés ci-dessous et la
 * structure du HTML des partials. Dans ce format, on ne fait que des ajouts.
 */
#[Route('/api', methods: ['GET', 'HEAD'])]
final class ApiController
{
    private const FORMAT = 1;

    public function __construct(private PageRepository $pages, private Rendu $rendu)
    {
    }

    /** Le sommaire de la documentation, dans l'ordre de lecture. */
    #[Route('/wiki')]
    public function wiki(Request $requete): JsonResponse
    {
        $this->exigerFormat($requete);

        return $this->json(['format' => self::FORMAT, 'pages' => array_map(fn (Page $p) => [
            'cle' => $p->getCle(),
            'titre' => $p->getTitre(),
            'rubrique' => $p->getRubrique(),
        ], $this->pages->docPubliee())]);
    }

    #[Route('/wiki/{cle}', requirements: ['cle' => Page::REGEX_VERSION])]
    public function wikiPage(Request $requete, string $cle): JsonResponse
    {
        return $this->page($requete, TypePage::Wiki, $cle);
    }

    #[Route('/news')]
    public function versions(Request $requete): JsonResponse
    {
        $this->exigerFormat($requete);

        return $this->json(['format' => self::FORMAT, 'versions' => $this->pages->versionsPubliees()]);
    }

    #[Route('/news/{version}', requirements: ['version' => Page::REGEX_VERSION])]
    public function note(Request $requete, string $version): JsonResponse
    {
        return $this->page($requete, TypePage::News, $version);
    }

    private function page(Request $requete, TypePage $type, string $cle): JsonResponse
    {
        $this->exigerFormat($requete);
        $page = $this->pages->publiee($type, $cle) ?? throw new NotFoundHttpException("aucune page publiée : $cle");
        $hote = $requete->getSchemeAndHttpHost();

        return $this->json([
            'format' => self::FORMAT,
            'cle' => $page->getCle(),
            'titre' => $page->getTitre(),
            'majLe' => $page->getMajLe()->format(DATE_ATOM),
            'sections' => array_map(fn ($s) => [
                'ancre' => $s->getAncre(),
                'titre' => $s->getTitre(),
                'niveau' => $s->getNiveau(),
                'html' => $this->rendu->section($s, $hote),
            ], $this->rendu->sections($page, pourApi: true)),
        ]);
    }

    /** Un client qui attend un autre format doit le savoir, pas deviner. */
    private function exigerFormat(Request $requete): void
    {
        if ($requete->query->get('format') !== (string) self::FORMAT) {
            throw new BadRequestHttpException('format attendu : '.self::FORMAT);
        }
    }

    private function json(array $donnees): JsonResponse
    {
        return (new JsonResponse($donnees))->setEncodingOptions(JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
