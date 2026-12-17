<?php

namespace App\Controller\Admin;

use App\Entity\Page;
use App\Entity\TypePage;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use App\Form\SectionType;

/** Les pages de la documentation : même entité que les notes, autres champs. */
final class DocCrudController extends PageCrudController
{
    protected const TYPE = TypePage::Wiki;

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Page de doc')
            ->setEntityLabelInPlural('Documentation')
            ->setPageTitle('index', 'Documentation')
            ->setPageTitle('new', 'Nouvelle page de doc')
            ->setPageTitle('edit', fn (Page $p) => 'Doc · '.$p->getTitre())
            ->setDefaultSort(['rubrique' => 'ASC', 'ordre' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('titre');
        yield TextField::new('cle', 'Adresse')->setHelp('Ex. : installation. Donne l\'adresse /wiki/installation.');
        yield ChoiceField::new('rubrique')->setChoices(array_flip(Page::RUBRIQUES));
        yield IntegerField::new('ordre')->setHelp('Place dans la rubrique, du plus petit au plus grand.');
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
