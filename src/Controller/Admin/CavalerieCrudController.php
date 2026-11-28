<?php

namespace App\Controller\Admin;

use App\Entity\Cavalerie;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class CavalerieCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Cavalerie::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Équidé')
            ->setEntityLabelInPlural('Équidés');
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id', 'N°')
                ->hideOnForm(),

            TextField::new('nom', 'Nom'),

            ImageField::new('image', 'Photo')
                ->setBasePath('/uploads/cavalerie/')
                ->setUploadDir('public/uploads/cavalerie/')
                ->setUploadedFileNamePattern('[randomhash].[extension]')
                ->setRequired(false)
                 ->setHelp('Téléchargez une image carrée de 800 × 800 px.'),

            ChoiceField::new('categorie', 'Catégorie')
                ->setChoices([
                    'Cheval' => 'cheval',
                    'Poney A' => 'Poney A',
                    'Poney B' => 'Poney B',
                    'Poney C' => 'Poney C',
                    'Poney D' => 'Poney D',
                ]),
        ];
    }
}
