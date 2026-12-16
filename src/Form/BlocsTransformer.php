<?php

namespace App\Form;

use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Form\DataTransformerInterface;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;

/**
 * Entre le formulaire et la colonne JSON `blocs`. À l'enregistrement, ne garde
 * que le champ du type choisi, et passe le HTML dans le filtre `contenu` :
 * rien d'autre n'écrit de HTML en base.
 *
 * @implements DataTransformerInterface<list<array>, list<array>>
 */
final class BlocsTransformer implements DataTransformerInterface
{
    public function __construct(#[Target('contenu')] private HtmlSanitizerInterface $sanitizer)
    {
    }

    /** Base → formulaire : les deux champs existent toujours. */
    public function transform(mixed $blocs): array
    {
        return array_map(fn (array $b) => $b + ['html' => '', 'code' => ''], $blocs ?? []);
    }

    /** Formulaire → base. */
    public function reverseTransform(mixed $blocs): array
    {
        return array_values(array_map(fn (array $b) => ($b['type'] ?? '') === 'code'
            ? ['type' => 'code', 'code' => (string) ($b['code'] ?? '')]
            : ['type' => 'texte', 'html' => $this->sanitizer->sanitize((string) ($b['html'] ?? ''))],
            $blocs ?? []));
    }
}
