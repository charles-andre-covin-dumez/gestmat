<?php

namespace App\Repository;

use App\Entity\Pret;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Pret>
 */
class PretRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Pret::class);
    }

    /**
     * Les prêts d'un emprunteur, du plus récent au plus ancien, avec leur
     * matériel chargé dans la même requête.
     *
     * @return Pret[]
     */
    public function findDeEmprunteur(User $emprunteur): array
    {
        return $this->createQueryBuilder('p')
            ->innerJoin('p.materiel', 'm')
            ->addSelect('m')
            ->andWhere('p.emprunteur = :emprunteur')
            ->setParameter('emprunteur', $emprunteur)
            ->orderBy('p.dateDebut', 'DESC')
            ->addOrderBy('p.id', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Tous les prêts en retard (non rendus, date de retour prévue passée),
     * les plus en retard d'abord, avec matériel et emprunteur en une requête.
     * Même règle que Pret::estEnRetard(), mais appliquée par la base.
     *
     * @return Pret[]
     */
    public function findEnRetard(): array
    {
        return $this->createQueryBuilder('p')
            ->innerJoin('p.materiel', 'm')
            ->addSelect('m')
            ->innerJoin('p.emprunteur', 'u')
            ->addSelect('u')
            ->andWhere('p.dateRetour IS NULL')
            ->andWhere('p.dateRetourPrevue < :aujourdhui')
            ->setParameter('aujourdhui', new \DateTimeImmutable('today'), 'date_immutable')
            ->orderBy('p.dateRetourPrevue', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
