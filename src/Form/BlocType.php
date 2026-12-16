<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;

/**
 * Un bloc : son type, et les deux champs toujours rendus. admin.js n'affiche
 * que celui du type choisi ; BlocsTransformer ne garde que lui.
 */
final class BlocType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('type', ChoiceType::class, [
                'choices' => ['Texte' => 'texte', 'Code' => 'code'],
                'attr' => ['data-bloc-type' => ''],
            ])
            ->add('html', TextareaType::class, ['required' => false, 'label' => 'Texte', 'attr' => ['data-tinymce' => '']])
            ->add('code', TextareaType::class, ['required' => false, 'label' => 'Code', 'attr' => ['data-bloc-code' => '', 'rows' => 6]]);
    }
}
