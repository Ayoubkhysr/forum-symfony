<?php

namespace App\Repository;

use App\Entity\Publication;
use App\Entity\PublicationVote;
use App\Entity\User;
use App\Enum\VoteType;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PublicationVote>
 */
class PublicationVoteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PublicationVote::class);
    }

    public function findOneByPublicationAndUser(Publication $publication, User $user): ?PublicationVote
    {
        return $this->findOneBy(['publication' => $publication, 'user' => $user]);
    }

    /**
     * @param int[] $publicationIds
     *
     * @return array<int, array{like: int, dislike: int}>
     */
    public function countByPublicationIds(array $publicationIds): array
    {
        if ($publicationIds === []) {
            return [];
        }

        $rows = $this->createQueryBuilder('v')
            ->select('IDENTITY(v.publication) AS pid')
            ->addSelect('v.type AS t')
            ->addSelect('COUNT(v.id) AS cnt')
            ->andWhere('v.publication IN (:ids)')
            ->setParameter('ids', $publicationIds)
            ->groupBy('v.publication')
            ->addGroupBy('v.type')
            ->getQuery()
            ->getArrayResult();

        $out = [];
        foreach ($publicationIds as $id) {
            $out[$id] = ['like' => 0, 'dislike' => 0];
        }

        foreach ($rows as $row) {
            $pid = (int) $row['pid'];
            $type = $row['t'] instanceof VoteType ? $row['t']->value : (string) $row['t'];
            $cnt = (int) $row['cnt'];
            if (!isset($out[$pid])) {
                $out[$pid] = ['like' => 0, 'dislike' => 0];
            }
            if ($type === VoteType::Like->value) {
                $out[$pid]['like'] = $cnt;
            } elseif ($type === VoteType::Dislike->value) {
                $out[$pid]['dislike'] = $cnt;
            }
        }

        return $out;
    }

    /**
     * @param int[] $publicationIds
     *
     * @return array<int, VoteType>
     */
    public function findTypesByUserAndPublicationIds(User $user, array $publicationIds): array
    {
        if ($publicationIds === []) {
            return [];
        }

        $votes = $this->createQueryBuilder('v')
            ->andWhere('v.user = :user')
            ->andWhere('v.publication IN (:ids)')
            ->setParameter('user', $user)
            ->setParameter('ids', $publicationIds)
            ->getQuery()
            ->getResult();

        $out = [];
        foreach ($votes as $vote) {
            if ($vote instanceof PublicationVote && $vote->getPublication()) {
                $out[$vote->getPublication()->getId()] = $vote->getType();
            }
        }

        return $out;
    }
}
