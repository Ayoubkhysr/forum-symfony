<?php

namespace App\Service;

use App\Entity\Publication;
use App\Entity\PublicationVote;
use App\Entity\User;
use App\Enum\VoteType;
use App\Repository\PublicationVoteRepository;
use Doctrine\ORM\EntityManagerInterface;

class PublicationVoteService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly PublicationVoteRepository $voteRepository,
    ) {
    }

    public function applyReaction(User $user, Publication $publication, VoteType $requested): void
    {
        $existing = $this->voteRepository->findOneByPublicationAndUser($publication, $user);

        if ($existing === null) {
            $vote = (new PublicationVote())
                ->setPublication($publication)
                ->setUser($user)
                ->setType($requested);
            $this->entityManager->persist($vote);

            return;
        }

        if ($existing->getType() === $requested) {
            $this->entityManager->remove($existing);

            return;
        }

        $existing->setType($requested);
    }

    public function flush(): void
    {
        $this->entityManager->flush();
    }
}
