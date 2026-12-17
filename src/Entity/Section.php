<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Une section d'une page : un titre, une ancre, et ses blocs en JSON
 * (`{type: texte, html}` ou `{type: code, code}`). Ajouter un type de bloc ne
 * demande donc pas de migration.
 */
#[ORM\Entity]
#[ORM\UniqueConstraint(columns: ['page_id', 'ancre'])]
#[UniqueEntity(fields: ['page', 'ancre'], message: 'Ancre déjà utilisée dans cette page : {{ value }}')]
class Section
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'sections')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Page $page = null;

    #[ORM\Column]
    private int $ordre = 0;

    #[ORM\Column(length: 64)]
    private string $ancre = '';

    #[ORM\Column(length: 255)]
    private string $titre = '';

    /** Importance du titre : 1 (Titre 1, <h2>), 2 (<h3>) ou 3 (<h4>). */
    #[ORM\Column(options: ['default' => 1])]
    #[Assert\Range(min: 1, max: 3)]
    private int $niveau = 1;

    /** Visible sur le site, absente de l'API (ex. : l'installation). */
    #[ORM\Column]
    private bool $webSeulement = false;

    /** @var list<array{type: string, html?: string, code?: string}> */
    #[ORM\Column(type: 'json')]
    private array $blocs = [];

    public function getId(): ?int { return $this->id; }

    public function getPage(): ?Page { return $this->page; }
    public function setPage(?Page $page): static { $this->page = $page; return $this; }

    public function getOrdre(): int { return $this->ordre; }
    public function setOrdre(int $ordre): static { $this->ordre = $ordre; return $this; }

    public function getAncre(): string { return $this->ancre; }

    /**
     * L'ancre est fixée à la création : elle sert de lien `#ancre` et, plus
     * tard, de clé au lecteur PDA pour masquer une section.
     */
    public function setAncre(string $ancre): static
    {
        if ($this->id !== null && $ancre !== $this->ancre) {
            throw new \LogicException("L'ancre d'une section enregistrée ne change plus ({$this->ancre}).");
        }
        $this->ancre = $ancre;

        return $this;
    }

    public function getTitre(): string { return $this->titre; }
    public function setTitre(string $titre): static { $this->titre = $titre; return $this; }

    public function getNiveau(): int { return $this->niveau; }
    public function setNiveau(int $niveau): static { $this->niveau = $niveau; return $this; }

    public function isWebSeulement(): bool { return $this->webSeulement; }
    public function setWebSeulement(bool $webSeulement): static { $this->webSeulement = $webSeulement; return $this; }

    /** @return list<array{type: string, html?: string, code?: string}> */
    public function getBlocs(): array { return $this->blocs; }
    public function setBlocs(array $blocs): static { $this->blocs = array_values($blocs); return $this; }
}
