<?php

namespace App\Controller\Admin;

use App\Entity\Activite;
use App\Repository\TarifRepository;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ArrayField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FileField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\SlugField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Validator\Constraints\File;

class ActiviteCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly TarifRepository $tarifRepository
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Activite::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Activité')
            ->setEntityLabelInPlural('Activités')
            ->setDefaultSort(['position' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id', 'N°')->hideOnForm(),

            TextField::new('titre', 'Titre'),

            SlugField::new('slug', 'Slug')
                ->setTargetFieldName('titre')
                ->setHelp('Adresse de la page : /activites/slug'),

            IntegerField::new('position', 'Position')
                ->setHelp('Ordre d\'affichage dans le menu'),

            ChoiceField::new('imageEntete', 'Image du bandeau')
                ->setChoices([
                    'Cheval Bai' => 'cheval-bai.png',
                    'Cheval Gris' => 'cheval-gris.png',
                    'Palfrenier' => 'palfrenier.png',
                    'Poney' => 'poney.png',
                    'Dressage' => 'cheval-dressage.png',
                    'Obstacle' => 'cheval-saut-obstacle.png',
                    'Pension' => 'cheval-pension.png',
                    'Stage' => 'equifun.png',
                    'Anniversaire' => 'anniversaire-poney.png'
                ])
                ->setHelp('Choisissez une image parmi les bandeaux disponibles.'),

            TextField::new('capo', 'Capo'),

            TextField::new('titrePrincipal', 'Titre principal'),

            ImageField::new('imagePrincipale', 'Image principale')
                ->setBasePath('/uploads/activites/')
                ->setUploadDir('public/uploads/activites/')
                ->setUploadedFileNamePattern('[randomhash].[extension]')
                ->setRequired(false),

            TextField::new('sousTitre', 'Sous-titre'),

            TextEditorField::new('description', 'Description'),

            TextField::new('titreEncart', 'Titre encart'),

            ImageField::new('imageEncart', 'Image encart')
                ->setBasePath('/uploads/activites/')
                ->setUploadDir('public/uploads/activites/')
                ->setUploadedFileNamePattern('[randomhash].[extension]')
                ->setRequired(false),

            TextEditorField::new('descriptionEncart', 'Description encart'),

            ImageField::new('galerieImages', 'Galerie')
                ->setFormTypeOptions([
                    'multiple' => true,
                    'attr' => [
                        'accept' => 'image/jpeg,image/png,image/webp',
                    ],
                ])
                ->setBasePath('/uploads/activites/')
                ->setUploadDir('public/uploads/activites/')
                ->setUploadedFileNamePattern('[randomhash].[extension]')
                ->setRequired(false),

            ArrayField::new('galerieVideos', 'Galerie vidéos')
                ->setHelp('Une URL YouTube embed par ligne'),

            ChoiceField::new('categoriesTarifs', 'Catégories de tarifs')
                ->setChoices($this->tarifCategoryChoices())
                ->allowMultipleChoices()
                ->setRequired(false),

            FileField::new('videoFond', 'Vidéo de fond')
                ->setFormTypeOptions([
                    'attr' => [
                        'accept' => 'video/mp4',
                    ],
                ])
                ->setBasePath('/video/')
                ->setUploadDir('public/video/')
                ->setUploadedFileNamePattern('[randomhash].[extension]')
                ->setFileConstraints(
                    new File(
                        maxSize: '20M',
                        maxSizeMessage: 'La vidéo ne doit pas dépasser 20 Mo.',
                        mimeTypes: ['video/mp4'],
                        mimeTypesMessage: 'Seuls les fichiers .mp4 sont acceptés.'
                    )
                )
                ->setHelp('🎥 Vidéo MP4 - 20 Mo maximum.')
                ->setRequired(false),
        ];
    }

    private function tarifCategoryChoices(): array
    {
        $choices = [];

        foreach ($this->tarifRepository->findCategories() as $categorie) {
            $choices[ucfirst(str_replace('_', ' ', $categorie))] = $categorie;
        }

        return $choices;
    }
}