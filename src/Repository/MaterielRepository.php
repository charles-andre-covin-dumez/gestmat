<?php

namespace App\Repository;

use App\Entity\Materiel;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Materiel>
 */
class MaterielRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Materiel::class);
    }

    /**
     * @return Materiel[]
     */
    public function findAvecCategorie(?string $recherche = null): array
    {
        // Les prêts sont chargés dans la même requête (LEFT JOIN : un matériel
        // jamais prêté doit quand même apparaître) pour que estDisponible()
        // n'ait pas à relancer une requête par matériel dans le catalogue.
        $qb = $this->createQueryBuilder('m')
            ->innerJoin('m.categorie', 'c')
            ->addSelect('c')
            ->leftJoin('m.prets', 'p')
            ->addSelect('p')
            ->orderBy('m.nom', 'ASC');

        if ($recherche !== null && $recherche !== '') {
            $qb->andWhere('m.nom LIKE :recherche')
               ->setParameter('recherche', '%'.$recherche.'%');
        }

        return $qb->getQuery()->getResult();
    }
}
