<?php

namespace App\Controller\Admin;

use App\Entity\Tarif;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class TarifCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Tarif::class;
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            yield IdField::new('id', 'N°'),
            yield TextField::new('titre', 'Prestation'),
            yield TextField::new('categorie', 'Catégorie'),
            yield TextField::new('prix', 'Prix'),
            yield IntegerField::new('ordre', 'Position'),
        ];
    }

    /*
    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id'),
            TextField::new('title'),
            TextEditorField::new('description'),
        ];
    }
    */
}
