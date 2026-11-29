<?php

namespace App\Controller\Admin;

use App\Entity\FacebookPost;
use App\Enum\CategorieFacebookPost;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class FacebookPostCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return FacebookPost::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Publication Facebook')
            ->setEntityLabelInPlural('Publications Facebook')
            ->setDefaultSort(['ordre' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id', 'N°')
            ->hideOnForm();

        yield TextField::new('titre', 'Titre')
            ->setHelp('Visible uniquement dans l\'administration, pour reconnaître la publication.');

        yield ChoiceField::new('categorie', 'Catégorie')
            ->setChoices($this->categorieChoices())
            ->formatValue(static fn ($value, ?FacebookPost $post) => $post?->getCategorie()?->label());

        yield TextareaField::new('iframe', 'Code iframe Facebook')
            ->setHelp('Sur Facebook : « ... » > « Intégrer » > copiez le code et collez-le tel quel.')
            ->setNumOfRows(8)
            ->hideOnIndex();

        yield BooleanField::new('cache', 'Masquer')
            ->setHelp('Une publication masquée n\'apparaît plus sur le site.');

        yield IntegerField::new('ordre', 'Ordre')
            ->setHelp('Ordre d\'affichage croissant (1 en premier).')
            ->setRequired(false);
    }

    /**
     * @return array<string, CategorieFacebookPost>
     */
    private function categorieChoices(): array
    {
        $choices = [];
        foreach (CategorieFacebookPost::cases() as $case) {
            $choices[$case->label()] = $case;
        }

        return $choices;
    }
}
