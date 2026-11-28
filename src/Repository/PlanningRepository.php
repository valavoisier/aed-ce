<?php

namespace App\Repository;

use App\Entity\Planning;
use App\Enum\JourSemaine;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Planning>
 */
class PlanningRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Planning::class);
    }

    /**
     * Cours visibles (masque = false), triés par jour de la semaine (lundi -> dimanche)
     * puis par heure de début.
     *
     * Le tri par jour ne peut pas être un simple `ORDER BY jour` (ce serait alphabétique :
     * dimanche, jeudi, lundi...). On trie donc en PHP selon l'ordre de JourSemaine::cases(),
     * après un tri SQL par heure de début (les fonctions de tri de PHP sont stables depuis 8.0,
     * ce qui préserve cet ordre au sein de chaque jour).
     *
     * @return list<Planning>
     */
    public function findVisibleOrdered(): array
    {
        $plannings = $this->createQueryBuilder('p')
            ->andWhere('p.masque = :masque')
            ->setParameter('masque', false)
            ->orderBy('p.heureDebut', 'ASC')
            ->getQuery()
            ->getResult();

        $rangParJour = array_flip(array_map(
            static fn (JourSemaine $jour): string => $jour->value,
            JourSemaine::cases(),
        ));

        usort(
            $plannings,
            static fn (Planning $a, Planning $b): int => $rangParJour[$a->getJour()->value] <=> $rangParJour[$b->getJour()->value],
        );

        return $plannings;
    }
}
