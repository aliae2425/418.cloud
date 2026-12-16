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
 * Le wiki (une seule page, `cle = wiki`) ou une patch note (`cle = v2.16.0`).
 */
#[ORM\Entity(repositoryClass: PageRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[UniqueEntity('cle')]
class Page
{
    /** Clé d'une note : la même règle que l'URL `/news/{version}`. */
    public const REGEX_VERSION = '[A-Za-z0-9_-][A-Za-z0-9_.-]{0,63}';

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

    /** `/news/wiki` ne doit pas exister : une note ne prend pas la clé du wiki. */
    #[Assert\Callback]
    public function verifierCle(ExecutionContextInterface $contexte): void
    {
        if ($this->type === TypePage::News && $this->cle === 'wiki') {
            $contexte->buildViolation('« wiki » est réservé au wiki.')->atPath('cle')->addViolation();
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
