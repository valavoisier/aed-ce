<?php

namespace App\Controller\Admin;

use App\Entity\Moniteur;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class MoniteurCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Moniteur::class;
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id', 'N°')
                ->hideOnForm(),

            TextField::new('nom', 'Nom'),

            TextField::new('prenom', 'Prénom'),

            ImageField::new('photo', 'Photo')
                ->setBasePath('/uploads/moniteurs/')
                ->setUploadDir('public/uploads/moniteurs/')
                ->setUploadedFileNamePattern('[randomhash].[extension]')
                ->setRequired(false)
                ->setHelp('Téléchargez une image au format  __ × __ px.'),

            TextField::new('qualification', 'Qualification'),

            TextField::new('diplome', 'Diplôme'),

            TextEditorField::new('description', 'Description'),
        ];
    }
}
