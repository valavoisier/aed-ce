<?php

namespace App\Entity;

use App\Enum\CategorieFacebookPost;
use App\Repository\FacebookPostRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: FacebookPostRepository::class)]
class FacebookPost
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[Assert\NotBlank(message: 'Le titre est obligatoire.')]
    #[Assert\Length(max: 255, maxMessage: 'Le titre ne peut pas dépasser {{ limit }} caractères.')]
    #[ORM\Column(length: 255)]
    private ?string $titre = null;

    #[Assert\NotNull(message: 'La catégorie est obligatoire.')]
    #[ORM\Column(length: 20, enumType: CategorieFacebookPost::class)]
    private ?CategorieFacebookPost $categorie = null;

    #[Assert\NotBlank(message: 'Le code iframe est obligatoire.')]
    #[Assert\Regex(pattern: '/<iframe\b/i', message: 'Collez le code complet fourni par Facebook (« Intégrer la publication »).')]
    #[ORM\Column(type: Types::TEXT)]
    private ?string $iframe = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $cache = false;

    #[ORM\Column(nullable: true)]
    private ?int $ordre = null;

    public function getId(): ?int
    {
        return $this->id;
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

    public function getCategorie(): ?CategorieFacebookPost
    {
        return $this->categorie;
    }

    public function setCategorie(CategorieFacebookPost $categorie): static
    {
        $this->categorie = $categorie;

        return $this;
    }

    public function getIframe(): ?string
    {
        return $this->iframe;
    }

    public function setIframe(string $iframe): static
    {
        $this->iframe = $iframe;

        return $this;
    }

    public function isCache(): bool
    {
        return $this->cache;
    }

    public function setCache(bool $cache): static
    {
        $this->cache = $cache;

        return $this;
    }

    public function getOrdre(): ?int
    {
        return $this->ordre;
    }

    public function setOrdre(?int $ordre): static
    {
        $this->ordre = $ordre;

        return $this;
    }
}
