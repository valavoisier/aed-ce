<?php

namespace App\Entity;

use App\Enum\CategoriePlanning;
use App\Enum\JourSemaine;
use App\Repository\PlanningRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: PlanningRepository::class)]
class Planning
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[Assert\NotNull(message: 'Le jour est obligatoire.')]
    #[ORM\Column(length: 20, enumType: JourSemaine::class)]
    private ?JourSemaine $jour = null;

    #[Assert\NotNull(message: 'L\'heure de début est obligatoire.')]
    #[ORM\Column(type: Types::TIME_IMMUTABLE)]
    private ?\DateTimeImmutable $heureDebut = null;

    #[Assert\NotNull(message: 'L\'heure de fin est obligatoire.')]
    #[ORM\Column(type: Types::TIME_IMMUTABLE)]
    private ?\DateTimeImmutable $heureFin = null;

    #[Assert\NotBlank(message: 'Le titre est obligatoire.')]
    #[Assert\Length(max: 255, maxMessage: 'Le titre ne peut pas dépasser {{ limit }} caractères.')]
    #[ORM\Column(length: 255)]
    private ?string $titre = null;

    #[Assert\NotNull(message: 'La catégorie est obligatoire.')]
    #[ORM\Column(length: 30, enumType: CategoriePlanning::class)]
    private ?CategoriePlanning $categorie = null;

    #[Assert\Length(max: 255, maxMessage: 'La description ne peut pas dépasser {{ limit }} caractères.')]
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $description = null;

    #[ORM\Column]
    private bool $masque = false;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getJour(): ?JourSemaine
    {
        return $this->jour;
    }

    public function setJour(?JourSemaine $jour): static
    {
        $this->jour = $jour;

        return $this;
    }

    public function getHeureDebut(): ?\DateTimeImmutable
    {
        return $this->heureDebut;
    }

    public function setHeureDebut(?\DateTimeImmutable $heureDebut): static
    {
        $this->heureDebut = $heureDebut;

        return $this;
    }

    public function getHeureFin(): ?\DateTimeImmutable
    {
        return $this->heureFin;
    }

    public function setHeureFin(?\DateTimeImmutable $heureFin): static
    {
        $this->heureFin = $heureFin;

        return $this;
    }

    public function getTitre(): ?string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): static
    {
        $this->titre = $titre;

        return $this;
    }

    public function getCategorie(): ?CategoriePlanning
    {
        return $this->categorie;
    }

    public function setCategorie(?CategoriePlanning $categorie): static
    {
        $this->categorie = $categorie;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function isMasque(): bool
    {
        return $this->masque;
    }

    public function setMasque(bool $masque): static
    {
        $this->masque = $masque;

        return $this;
    }

    public function __toString(): string
    {
        return sprintf('%s - %s', $this->jour?->label() ?? '', $this->titre ?? '');
    }
}
