<?php

namespace App\Entity;

use App\Repository\PageRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Une page de la documentation (`/wiki/installation`, rangée par rubrique)
 * ou une patch note (`/news/v2.16.0`).
 */
#[ORM\Entity(repositoryClass: PageRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[UniqueEntity('cle')]
class Page
{
    /** Clé d'une note : la même règle que l'URL `/news/{version}`. */
    public const REGEX_VERSION = '[A-Za-z0-9_-][A-Za-z0-9_.-]{0,63}';

    /** Les rubriques de la documentation, dans l'ordre de l'index. */
    public const RUBRIQUES = [
        'demarrer' => 'Démarrer',
        'outils' => 'Outils',
        'beta' => 'Bêta',
        'reference' => 'Référence',
        'depannage' => 'Dépannage',
    ];

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 8, enumType: TypePage::class)]
    private TypePage $type = TypePage::News;

    #[ORM\Column(length: 64, unique: true)]
    #[Assert\Regex('/^'.self::REGEX_VERSION.'$/', message: 'Version invalide (ex. : v2.16.0).')]
    private string $cle = '';

    #[ORM\Column(length: 255)]
    private string $titre = '';

    #[ORM\Column]
    private bool $publiee = false;

    /** Documentation seulement : une clé de RUBRIQUES. */
    #[ORM\Column(length: 16, nullable: true)]
    private ?string $rubrique = null;

    /** Documentation seulement : la place dans la rubrique (croissant). */
    #[ORM\Column(options: ['default' => 0])]
    private int $ordre = 0;

    #[ORM\Column]
    private \DateTimeImmutable $majLe;

    /** @var Collection<int, Section> */
    #[ORM\OneToMany(targetEntity: Section::class, mappedBy: 'page', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['ordre' => 'ASC'])]
    private Collection $sections;

    public function __construct()
    {
        $this->sections = new ArrayCollection();
        $this->majLe = new \DateTimeImmutable();
    }

    /**
     * Appelé à chaque enregistrement. PreUpdate ne voit pas les changements
     * des seules sections : l'admin appelle aussi `toucher()` explicitement.
     */
    #[ORM\PrePersist, ORM\PreUpdate]
    public function toucher(): void
    {
        $this->majLe = new \DateTimeImmutable();
    }

    #[Assert\Callback]
    public function verifierRubrique(ExecutionContextInterface $contexte): void
    {
        if ($this->type === TypePage::Wiki && !isset(self::RUBRIQUES[$this->rubrique])) {
            $contexte->buildViolation('Choisissez une rubrique.')->atPath('rubrique')->addViolation();
        }
    }

    public function getId(): ?int { return $this->id; }

    public function getType(): TypePage { return $this->type; }
    public function setType(TypePage $type): static { $this->type = $type; return $this; }

    public function getCle(): string { return $this->cle; }
    public function setCle(string $cle): static { $this->cle = $cle; return $this; }

    public function getTitre(): string { return $this->titre; }
    public function setTitre(string $titre): static { $this->titre = $titre; return $this; }

    public function isPubliee(): bool { return $this->publiee; }
    public function setPubliee(bool $publiee): static { $this->publiee = $publiee; return $this; }

    public function getRubrique(): ?string { return $this->rubrique; }
    public function setRubrique(?string $rubrique): static { $this->rubrique = $rubrique; return $this; }
    public function getNomRubrique(): string { return self::RUBRIQUES[$this->rubrique] ?? ''; }

    public function getOrdre(): int { return $this->ordre; }
    public function setOrdre(int $ordre): static { $this->ordre = $ordre; return $this; }

    public function getMajLe(): \DateTimeImmutable { return $this->majLe; }

    /** @return Collection<int, Section> */
    public function getSections(): Collection { return $this->sections; }

    public function addSection(Section $section): static
    {
        if (!$this->sections->contains($section)) {
            $this->sections->add($section);
            $section->setPage($this);
        }

        return $this;
    }

    public function removeSection(Section $section): static
    {
        $this->sections->removeElement($section);

        return $this;
    }

    public function __toString(): string { return $this->titre ?: $this->cle; }
}
