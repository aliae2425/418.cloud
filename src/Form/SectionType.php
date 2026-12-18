<?php

namespace App\Form;

use App\Entity\Section;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\String\Slugger\AsciiSlugger;

final class SectionType extends AbstractType
{
    public function __construct(private BlocsTransformer $blocs)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', TextType::class, [
                'help' => 'Étiquettes, ici comme dans le texte : [bêta] pour un outil en bêta, [release] quand il en sort.',
            ])
            ->add('niveau', ChoiceType::class, [
                'choices' => ['Titre 1' => 1, 'Titre 2' => 2, 'Titre 3' => 3],
                'help' => 'Son rang dans le sommaire : un Titre 2 se range sous le Titre 1 qui le précède.',
            ])
            ->add('ancre', TextType::class, [
                'required' => false,
                'help' => 'Vide : tirée du titre. Ne change plus une fois la section enregistrée.',
            ])
            ->add('ordre', IntegerType::class)
            ->add('webSeulement', CheckboxType::class, [
                'required' => false,
                'label' => 'Site web seulement (absente de l\'API)',
            ])
            ->add('blocs', CollectionType::class, [
                'entry_type' => BlocType::class,
                'allow_add' => true,
                'allow_delete' => true,
                // Distinct de celui des sections : sinon le JS remplacerait
                // les deux niveaux d'un coup.
                'prototype_name' => '__bloc__',
            ]);
        $builder->get('blocs')->addModelTransformer($this->blocs);

        // Ancre en lecture seule une fois la section enregistrée.
        $builder->addEventListener(FormEvents::PRE_SET_DATA, function (FormEvent $event) {
            $section = $event->getData();
            if ($section instanceof Section && $section->getId() !== null) {
                $event->getForm()->add('ancre', TextType::class, ['disabled' => true]);
            }
        });
        // Ancre vide : tirée du titre (« Export PDF » → « export-pdf »).
        $builder->addEventListener(FormEvents::PRE_SUBMIT, function (FormEvent $event) {
            $donnees = $event->getData();
            if (is_array($donnees) && array_key_exists('ancre', $donnees) && trim((string) $donnees['ancre']) === '') {
                $donnees['ancre'] = (new AsciiSlugger('fr'))->slug((string) ($donnees['titre'] ?? ''))->lower()->toString();
                $event->setData($donnees);
            }
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Section::class]);
    }
}
