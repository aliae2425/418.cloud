<?php

namespace App\Controller\Admin;

use App\Entity\Page;
use App\Entity\TypePage;
use App\Form\SectionType;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FieldCollection;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FilterCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\SearchDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/** Les patch notes. DocCrudController hérite d'ici pour la documentation. */
class PageCrudController extends AbstractCrudController
{
    protected const TYPE = TypePage::News;

    public static function getEntityFqcn(): string
    {
        return Page::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Patch note')
            ->setEntityLabelInPlural('Patch notes')
            ->setPageTitle('index', 'Patch notes')
            ->setPageTitle('new', 'Nouvelle patch note')
            ->setPageTitle('edit', fn (Page $p) => 'Patch note '.$p->getCle())
            ->setDefaultSort(['majLe' => 'DESC']);
    }

    /** Chaque liste ne montre que son type de page. */
    public function createIndexQueryBuilder(SearchDto $searchDto, EntityDto $entityDto, FieldCollection $fields, FilterCollection $filters): QueryBuilder
    {
        return parent::createIndexQueryBuilder($searchDto, $entityDto, $fields, $filters)
            ->andWhere('entity.type = :type')->setParameter('type', static::TYPE);
    }

    public function createEntity(string $entityFqcn): Page
    {
        return (new Page())->setType(static::TYPE);
    }

    /** PreUpdate ne voit pas les changements des seules sections. */
    public function updateEntity(EntityManagerInterface $em, $page): void
    {
        $page->toucher();
        parent::updateEntity($em, $page);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('cle', 'Version')->setHelp('Ex. : v2.16.0. Donne l\'adresse /news/v2.16.0.');
        yield TextField::new('titre');
        yield BooleanField::new('publiee', 'Publiée');
        yield DateTimeField::new('majLe', 'Modifiée le')->hideOnForm();
        yield CollectionField::new('sections')
            ->setEntryType(SectionType::class)
            ->setFormTypeOption('by_reference', false)
            ->allowAdd()->allowDelete()
            ->setColumns(12)
            ->hideOnIndex();
    }
}
