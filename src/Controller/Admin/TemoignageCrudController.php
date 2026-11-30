<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Temoignage;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class TemoignageCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Temoignage::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Témoignage')
            ->setEntityLabelInPlural('Témoignages')
            ->setDefaultSort(['ordreAffichage' => 'ASC', 'id' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id', 'N°')
            ->hideOnForm();

        yield TextField::new('prenom', 'Prénom');

        yield TextField::new('nom', 'Nom');

        yield TextareaField::new('contenu', 'Contenu')
            ->setNumOfRows(6)
            ->hideOnIndex();

        yield ImageField::new('photo', 'Photo')
            ->setBasePath('/uploads/temoignages/')
            ->setUploadDir('public/uploads/temoignages/')
            ->setUploadedFileNamePattern('[randomhash].[extension]')
            ->setRequired(false);

        yield TextField::new('etablissement', 'Établissement')
            ->setRequired(false);

        yield IntegerField::new('ordreAffichage', 'Ordre d\'affichage')
            ->setHelp('Ordre croissant (0 en premier).');

        yield BooleanField::new('actif', 'Actif')
            ->setHelp('Un témoignage inactif n\'apparaît plus sur le site.');
    }
}
