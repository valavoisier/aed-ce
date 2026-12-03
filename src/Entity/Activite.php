<?php

namespace App\Entity;

use App\Repository\ActiviteRepository;
use App\Validator\SupportedVideoUrl;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ActiviteRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_activite_slug', columns: ['slug'])]
#[UniqueEntity(fields: ['slug'], message: 'Ce slug est déjà utilisé par une autre activité.')]
class Activite
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[Assert\NotBlank(message: 'Le titre est obligatoire.')]
    #[Assert\Length(max: 255, maxMessage: 'Le titre ne peut pas dépasser {{ limit }} caractères.')]
    #[ORM\Column(length: 255)]
    private ?string $titre = null;

    #[Assert\NotBlank(message: 'Le slug est obligatoire.')]
    #[Assert\Length(max: 255, maxMessage: 'Le slug ne peut pas dépasser {{ limit }} caractères.')]
    #[Assert\Regex(pattern: '/^[a-z0-9]+(?:-[a-z0-9]+)*$/', message: 'Le slug ne peut contenir que des minuscules, des chiffres et des tirets.')]
    #[ORM\Column(length: 255)]
    private ?string $slug = null;

    #[Assert\NotBlank(message: 'L\'image d\'entête est obligatoire.')]
    #[Assert\Length(max: 255, maxMessage: 'Le nom de l\'image ne peut pas dépasser {{ limit }} caractères.')]
    #[ORM\Column(length: 255)]
    private ?string $imageEntete = null;

    #[Assert\NotBlank(message: 'Le capo est obligatoire.')]
    #[Assert\Length(max: 255, maxMessage: 'Le capo ne peut pas dépasser {{ limit }} caractères.')]
    #[ORM\Column(length: 255)]
    private ?string $capo = null;

    #[Assert\NotBlank(message: 'Le titre principal est obligatoire.')]
    #[Assert\Length(max: 255, maxMessage: 'Le titre principal ne peut pas dépasser {{ limit }} caractères.')]
    #[ORM\Column(length: 255)]
    private ?string $titrePrincipal = null;

    #[Assert\NotBlank(message: 'L\'image principale est obligatoire.')]
    #[Assert\Length(max: 255, maxMessage: 'Le nom de l\'image principale ne peut pas dépasser {{ limit }} caractères.')]
    #[ORM\Column(length: 255)]
    private ?string $imagePrincipale = null;

    #[Assert\NotBlank(message: 'Le sous-titre est obligatoire.')]
    #[Assert\Length(max: 255, maxMessage: 'Le sous-titre ne peut pas dépasser {{ limit }} caractères.')]
    #[ORM\Column(length: 255)]
    private ?string $sousTitre = null;

    #[Assert\NotBlank(message: 'La description est obligatoire.')]
    #[ORM\Column(type: Types::TEXT)]
    private ?string $description = null;

    #[Assert\NotBlank(message: 'Le titre de l\'encart est obligatoire.')]
    #[Assert\Length(max: 255, maxMessage: 'Le titre de l\'encart ne peut pas dépasser {{ limit }} caractères.')]
    #[ORM\Column(length: 255)]
    private ?string $titreEncart = null;

    #[Assert\NotBlank(message: 'L\'image de l\'encart est obligatoire.')]
    #[Assert\Length(max: 255, maxMessage: 'Le nom de l\'image de l\'encart ne peut pas dépasser {{ limit }} caractères.')]
    #[ORM\Column(length: 255)]
    private ?string $imageEncart = null;

    #[Assert\NotBlank(message: 'La description de l\'encart est obligatoire.')]
    #[ORM\Column(type: Types::TEXT)]
    private ?string $descriptionEncart = null;

    /** @var list<string>|null noms des fichiers dans public/uploads/activites/ */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $galerieImages = [];

    /** @var list<string>|null URLs des vidéos publiques YouTube ou Facebook (le fournisseur est détecté à l'affichage) */
    #[Assert\All([
        new Assert\Url(message: 'L\'URL de la vidéo n\'est pas valide.', protocols: ['https']),
        new SupportedVideoUrl(),
    ])]
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $galerieVideos = null;

    /** @var list<string>|null catégories de Tarif à afficher dans la colonne latérale */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $categoriesTarifs = null;

    #[Assert\Length(max: 255, maxMessage: 'Le nom de la vidéo de fond ne peut pas dépasser {{ limit }} caractères.')]
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $videoFond = null;

    #[Assert\NotBlank(message: 'La position est obligatoire.')]
    #[Assert\Positive(message: 'La position doit être un nombre positif.')]
    #[ORM\Column]
    private ?int $position = null;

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

    public function getSlug(): ?string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): static
    {
        $this->slug = $slug;

        return $this;
    }

    public function getImageEntete(): ?string
    {
        return $this->imageEntete;
    }

    public function setImageEntete(string $imageEntete): static
    {
        $this->imageEntete = $imageEntete;

        return $this;
    }

    public function getCapo(): ?string
    {
        return $this->capo;
    }

    public function setCapo(string $capo): static
    {
        $this->capo = $capo;

        return $this;
    }

    public function getTitrePrincipal(): ?string
    {
        return $this->titrePrincipal;
    }

    public function setTitrePrincipal(string $titrePrincipal): static
    {
        $this->titrePrincipal = $titrePrincipal;

        return $this;
    }

    public function getImagePrincipale(): ?string
    {
        return $this->imagePrincipale;
    }

    public function setImagePrincipale(string $imagePrincipale): static
    {
        $this->imagePrincipale = $imagePrincipale;

        return $this;
    }

    public function getSousTitre(): ?string
    {
        return $this->sousTitre;
    }

    public function setSousTitre(string $sousTitre): static
    {
        $this->sousTitre = $sousTitre;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getTitreEncart(): ?string
    {
        return $this->titreEncart;
    }

    public function setTitreEncart(string $titreEncart): static
    {
        $this->titreEncart = $titreEncart;

        return $this;
    }

    public function getImageEncart(): ?string
    {
        return $this->imageEncart;
    }

    public function setImageEncart(string $imageEncart): static
    {
        $this->imageEncart = $imageEncart;

        return $this;
    }

    public function getDescriptionEncart(): ?string
    {
        return $this->descriptionEncart;
    }

    public function setDescriptionEncart(string $descriptionEncart): static
    {
        $this->descriptionEncart = $descriptionEncart;

        return $this;
    }

    /** @return list<string> */
    public function getGalerieImages(): array
    {
        return $this->galerieImages ?? [];
    }

    /** @param list<string>|null $galerieImages */
    public function setGalerieImages(?array $galerieImages): static
    {
        $this->galerieImages = self::cleanList($galerieImages);

        return $this;
    }

    /** @return list<string> */
    public function getGalerieVideos(): array
    {
        return $this->galerieVideos ?? [];
    }

    /** @param list<string>|null $galerieVideos */
    public function setGalerieVideos(?array $galerieVideos): static
    {
        $this->galerieVideos = self::cleanList($galerieVideos);

        return $this;
    }

    /** @return list<string> */
    public function getCategoriesTarifs(): array
    {
        return $this->categoriesTarifs ?? [];
    }

    /** @param list<string>|null $categoriesTarifs */
    public function setCategoriesTarifs(?array $categoriesTarifs): static
    {
        $this->categoriesTarifs = self::cleanList($categoriesTarifs);

        return $this;
    }

    public function hasGalerieImages(): bool
    {
        return [] !== $this->getGalerieImages();
    }

    /**
     * Tous les fichiers image stockés dans public/uploads/activites/.
     *
     * @return list<string>
     */
    public function getImageFiles(): array
    {
        return array_values(array_filter([
            $this->imageEntete,
            $this->imagePrincipale,
            $this->imageEncart,
            ...$this->getGalerieImages(),
        ]));
    }

    public function hasGalerieVideos(): bool
    {
        return [] !== $this->getGalerieVideos();
    }

    public function getVideoFond(): ?string
    {
        return $this->videoFond;
    }

    public function setVideoFond(?string $videoFond): static
    {
        $this->videoFond = $videoFond;

        return $this;
    }

    public function getPosition(): ?int
    {
        return $this->position;
    }

    public function setPosition(int $position): static
    {
        $this->position = $position;

        return $this;
    }

    public function __toString(): string
    {
        return (string) $this->titre;
    }

    /**
     * @param list<string>|null $values
     *
     * @return list<string>
     */
    private static function cleanList(?array $values): array
    {
        return array_values(array_filter(
            array_map(static fn (mixed $value): string => trim((string) $value), $values ?? []),
            static fn (string $value): bool => '' !== $value,
        ));
    }
}
