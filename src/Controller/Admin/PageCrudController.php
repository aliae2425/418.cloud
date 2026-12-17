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

/** Les patch notes (liste) et le wiki (édition seule, via le menu). */
final class PageCrudController extends AbstractCrudController
{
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
            ->setPageTitle('edit', fn (Page $p) => $p->getType() === TypePage::Wiki ? 'Le wiki' : 'Patch note '.$p->getCle())
            ->setDefaultSort(['majLe' => 'DESC']);
    }

    /** La liste ne montre que les notes : le wiki a son entrée de menu. */
    public function createIndexQueryBuilder(SearchDto $searchDto, EntityDto $entityDto, FieldCollection $fields, FilterCollection $filters): QueryBuilder
    {
        return parent::createIndexQueryBuilder($searchDto, $entityDto, $fields, $filters)
            ->andWhere('entity.type = :type')->setParameter('type', TypePage::News);
    }

    public function createEntity(string $entityFqcn): Page
    {
        return (new Page())->setType(TypePage::News);
    }

    /** PreUpdate ne voit pas les changements des seules sections. */
    public function updateEntity(EntityManagerInterface $em, $page): void
    {
        $page->toucher();
        parent::updateEntity($em, $page);
    }

    public function configureFields(string $pageName): iterable
    {
        $page = $this->getContext()?->getEntity()?->getInstance();
        $estWiki = $page instanceof Page && $page->getType() === TypePage::Wiki;

        // Le wiki garde sa clé « wiki » : pas de champ Version.
        if (!$estWiki) {
            yield TextField::new('cle', 'Version')->setHelp('Ex. : v2.16.0. Donne l\'adresse /news/v2.16.0.');
        }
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
