<?php
namespace App\Repository;

use App\Entity\Pokemon;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class PokemonRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Pokemon::class);
    }

    public function findRandomWithImage(?int $excludeId = null): ?Pokemon
    {
        $queryBuilder = $this->createQueryBuilder('p')
            ->where('p.image IS NOT NULL')
            ->andWhere("p.image != ''");

        if ($excludeId !== null) {
            $queryBuilder
                ->andWhere('p.id != :excludeId')
                ->setParameter('excludeId', $excludeId);
        }

        $pokemons = $queryBuilder->getQuery()->getResult();

        if (empty($pokemons) && $excludeId !== null) {
            $pokemons = $this->createQueryBuilder('p')
                ->where('p.image IS NOT NULL')
                ->andWhere("p.image != ''")
                ->getQuery()
                ->getResult();
        }

        if (empty($pokemons)) {
            return null;
        }

        return $pokemons[array_rand($pokemons)];
    }
}
