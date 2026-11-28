<?php

namespace App\Controller\Admin;

use App\Entity\Planning;
use App\Enum\CategoriePlanning;
use App\Enum\JourSemaine;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FieldCollection;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FilterCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\SearchDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TimeField;

class PlanningCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Planning::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Cours du planning')
            ->setEntityLabelInPlural('Planning');
    }

    /**
     * La liste est toujours triée par jour de la semaine (lundi -> dimanche) puis par heure
     * de début. `ORDER BY jour` serait alphabétique (dimanche, jeudi, lundi...), donc on force
     * cet ordre via une expression CASE plutôt que via setDefaultSort().
     */
    public function createIndexQueryBuilder(SearchDto $searchDto, EntityDto $entityDto, FieldCollection $fields, FilterCollection $filters): QueryBuilder
    {
        $queryBuilder = parent::createIndexQueryBuilder($searchDto, $entityDto, $fields, $filters);
        $alias = $queryBuilder->getRootAliases()[0];

        $casWhen = [];
        foreach (JourSemaine::cases() as $rang => $jour) {
            $casWhen[] = sprintf("WHEN %s.jour = '%s' THEN %d", $alias, $jour->value, $rang + 1);
        }
        $ordreJour = sprintf('CASE %s ELSE 8 END', implode(' ', $casWhen));

        return $queryBuilder
            ->resetDQLPart('orderBy')
            ->addSelect(sprintf('(%s) AS HIDDEN jour_ordre', $ordreJour))
            ->orderBy('jour_ordre', 'ASC')
            ->addOrderBy($alias.'.heureDebut', 'ASC');
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id', 'N°')
                ->hideOnForm(),

            ChoiceField::new('jour', 'Jour')
                ->setChoices($this->choicesFromCases(JourSemaine::cases())),

            TimeField::new('heureDebut', 'Heure début')
                ->setFormat('HH:mm'),

            TimeField::new('heureFin', 'Heure fin')
                ->setFormat('HH:mm'),

            TextField::new('titre', 'Titre'),

            ChoiceField::new('categorie', 'Catégorie')
                ->setChoices($this->choicesFromCases(CategoriePlanning::cases()))
                ->formatValue(
                    fn ($value, ?Planning $planning) =>
                        $planning?->getCategorie()?->label()
                ),

            TextField::new('description', 'Description')
                ->setHelp('Mention complémentaire affichée sous le titre (ex : "1 semaine sur 2", "Compétition").')
                ->setRequired(false),

            BooleanField::new('masque', 'Masquer')
                ->setHelp('Un cours masqué n\'apparaît jamais sur le planning public.'),
        ];
    }

    /**
     * @param list<JourSemaine|CategoriePlanning> $cases
     *
     * @return array<string, JourSemaine|CategoriePlanning>
     */
    private function choicesFromCases(array $cases): array
    {
        $choices = [];
        foreach ($cases as $case) {
            $choices[$case->label()] = $case;
        }

        return $choices;
    }
}
