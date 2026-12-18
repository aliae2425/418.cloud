<?php

namespace App\Security;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/**
 * `<img src>` : seulement les images envoyées depuis l'admin, et l'image
 * d'attente d'une capture pas encore fournie. HtmlSanitizer sait filtrer un
 * hôte, pas un préfixe de chemin.
 */
final class SrcMedias implements AttributeSanitizerInterface
{
    public const A_VENIR = '/assets/capture-a-venir.svg';

    public function getSupportedElements(): ?array
    {
        return ['img'];
    }

    public function getSupportedAttributes(): ?array
    {
        return ['src'];
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        return str_starts_with($value, '/medias/') || $value === self::A_VENIR ? $value : null;
    }
}
