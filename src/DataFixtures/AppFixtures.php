<?php

namespace App\DataFixtures;

use App\Entity\Commentaire;
use App\Entity\Publication;
use App\Entity\PublicationVote;
use App\Entity\User;
use App\Enum\VoteType;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $alice = (new User())
            ->setEmail('alice@workhive.demo')
            ->setDisplayName('Alice Martin')
            ->setRoles([]);
        $alice->setPassword($this->passwordHasher->hashPassword($alice, 'demo123'));

        $bob = (new User())
            ->setEmail('bob@workhive.demo')
            ->setDisplayName('Bob Leroy')
            ->setRoles([]);
        $bob->setPassword($this->passwordHasher->hashPassword($bob, 'demo123'));

        $manager->persist($alice);
        $manager->persist($bob);

        $p1 = (new Publication())
            ->setTitle('Bienvenue sur le fil WorkHive')
            ->setBody("Ce fil d’actualité fait partie du module Gestion forum (démonstration académique).\n\nVous pouvez publier, commenter et réagir avec j’aime / je n’aime pas.")
            ->setAuthor($alice);

        $p2 = (new Publication())
            ->setTitle(null)
            ->setBody('Publication sans titre : le titre reste optionnel pour coller à un usage type réseau social RH.')
            ->setAuthor($bob);

        $manager->persist($p1);
        $manager->persist($p2);
        $manager->flush();

        $c1 = (new Commentaire())
            ->setPublication($p1)
            ->setAuthor($bob)
            ->setBody('Super démo pour le jury, merci !');

        $manager->persist($c1);

        $v1 = (new PublicationVote())
            ->setPublication($p1)
            ->setUser($alice)
            ->setType(VoteType::Like);

        $v2 = (new PublicationVote())
            ->setPublication($p1)
            ->setUser($bob)
            ->setType(VoteType::Like);

        $manager->persist($v1);
        $manager->persist($v2);

        $manager->flush();
    }
}
