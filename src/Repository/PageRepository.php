<?php

namespace App\Repository;

use App\Entity\Page;
use App\Entity\TypePage;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Page> */
class PageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Page::class);
    }

    public function publiee(TypePage $type, string $cle): ?Page
    {
        return $this->findOneBy(['type' => $type, 'cle' => $cle, 'publiee' => true]);
    }

    /**
     * Les pages de documentation publiées, dans l'ordre de lecture : par
     * rubrique (ordre de Page::RUBRIQUES), puis par `ordre`.
     *
     * @return list<Page>
     */
    public function docPubliee(): array
    {
        $pages = $this->findBy(['type' => TypePage::Wiki, 'publiee' => true], ['ordre' => 'ASC', 'titre' => 'ASC']);
        $rang = array_flip(array_keys(Page::RUBRIQUES));
        usort($pages, fn (Page $a, Page $b) => ($rang[$a->getRubrique()] ?? 99) <=> ($rang[$b->getRubrique()] ?? 99));

        return $pages;
    }

    /**
     * Les clés des notes publiées, de la plus récente à la plus ancienne.
     * Tri en PHP : `ORDER BY` mettrait v2.9.0 après v2.10.0.
     *
     * @return list<string>
     */
    public function versionsPubliees(): array
    {
        $cles = array_column($this->createQueryBuilder('p')
            ->select('p.cle')
            ->where('p.type = :type AND p.publiee = true')
            ->setParameter('type', TypePage::News)
            ->getQuery()->getArrayResult(), 'cle');
        usort($cles, fn ($a, $b) => version_compare(ltrim($b, 'v'), ltrim($a, 'v')));

        return $cles;
    }
}
