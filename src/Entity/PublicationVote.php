<?php

namespace App\Entity;

use App\Enum\VoteType;
use App\Repository\PublicationVoteRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PublicationVoteRepository::class)]
#[ORM\Table(name: 'publication_vote')]
#[ORM\UniqueConstraint(name: 'uniq_publication_vote_user', columns: ['publication_id', 'user_id'])]
class PublicationVote
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'votes')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Publication $publication = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column(enumType: VoteType::class)]
    private VoteType $type;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPublication(): ?Publication
    {
        return $this->publication;
    }

    public function setPublication(?Publication $publication): static
    {
        $this->publication = $publication;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getType(): VoteType
    {
        return $this->type;
    }

    public function setType(VoteType $type): static
    {
        $this->type = $type;

        return $this;
    }
}
