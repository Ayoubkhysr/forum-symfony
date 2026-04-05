<?php

namespace App\Controller;

use App\Entity\Commentaire;
use App\Entity\Publication;
use App\Entity\User;
use App\Enum\VoteType;
use App\Form\CommentaireType;
use App\Form\PublicationType;
use App\Repository\CommentaireRepository;
use App\Repository\PublicationRepository;
use App\Repository\PublicationVoteRepository;
use App\Service\PublicationVoteService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/forum')]
#[IsGranted('ROLE_USER')]
class ForumController extends AbstractController
{
    public function __construct(
        private readonly PublicationRepository $publicationRepository,
        private readonly CommentaireRepository $commentaireRepository,
        private readonly PublicationVoteRepository $publicationVoteRepository,
        private readonly PublicationVoteService $publicationVoteService,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('', name: 'forum_index', methods: ['GET'])]
    public function index(): Response
    {
        $publications = $this->publicationRepository->findFeedNewestFirst();
        $ids = array_map(fn (Publication $p) => $p->getId(), $publications);
        $counts = $this->publicationVoteRepository->countByPublicationIds($ids);
        $user = $this->getUser();
        $userVotes = $user instanceof User
            ? $this->publicationVoteRepository->findTypesByUserAndPublicationIds($user, $ids)
            : [];

        return $this->render('forum/index.html.twig', [
            'publications' => $publications,
            'vote_counts' => $counts,
            'user_votes' => $userVotes,
        ]);
    }

    #[Route('/nouveau', name: 'forum_publication_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $publication = new Publication();
        $publication->setAuthor($this->getUser());
        $form = $this->createForm(PublicationType::class, $publication);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $t = $publication->getTitle();
            if ($t !== null && trim($t) === '') {
                $publication->setTitle(null);
            }
            $this->entityManager->persist($publication);
            $this->entityManager->flush();
            $this->addFlash('success', 'Publication ajoutée avec succès.');

            return $this->redirectToRoute('forum_publication_show', ['id' => $publication->getId()]);
        }

        return $this->render('forum/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/publication/{id}', name: 'forum_publication_show', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function show(Request $request, int $id): Response
    {
        $publication = $this->publicationRepository->findOneWithAuthor($id);
        if (!$publication instanceof Publication) {
            throw $this->createNotFoundException('Publication introuvable.');
        }

        $commentaires = $this->commentaireRepository->findByPublicationNewestFirst($publication);

        $commentaire = new Commentaire();
        $commentaire->setAuthor($this->getUser());
        $commentaire->setPublication($publication);
        $commentForm = $this->createForm(CommentaireType::class, $commentaire);
        $commentForm->handleRequest($request);

        if ($commentForm->isSubmitted() && $commentForm->isValid()) {
            $this->entityManager->persist($commentaire);
            $this->entityManager->flush();
            $this->addFlash('success', 'Commentaire publié.');

            return $this->redirectToRoute('forum_publication_show', ['id' => $id]);
        }

        $pid = $publication->getId();
        $counts = $this->publicationVoteRepository->countByPublicationIds($pid !== null ? [$pid] : []);
        $user = $this->getUser();
        $userVote = null;
        if ($user instanceof User && $pid !== null) {
            $map = $this->publicationVoteRepository->findTypesByUserAndPublicationIds($user, [$pid]);
            $userVote = $map[$pid] ?? null;
        }

        return $this->render('forum/show.html.twig', [
            'publication' => $publication,
            'commentaires' => $commentaires,
            'comment_form' => $commentForm,
            'vote_counts' => $counts[$pid] ?? ['like' => 0, 'dislike' => 0],
            'user_vote' => $userVote,
        ]);
    }

    #[Route('/publication/{id}/vote', name: 'forum_publication_vote', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function vote(Request $request, int $id): Response
    {
        if (!$this->isCsrfTokenValid('forum_vote', (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide. Réessayez.');

            return $this->redirectToRoute('forum_index');
        }

        $publication = $this->publicationRepository->find($id);
        if (!$publication instanceof Publication) {
            throw $this->createNotFoundException('Publication introuvable.');
        }

        $raw = (string) $request->request->get('reaction');
        $type = VoteType::tryFrom($raw);
        if ($type === null) {
            $this->addFlash('error', 'Réaction non reconnue.');

            return $this->redirectToRoute('forum_publication_show', ['id' => $id]);
        }

        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $this->publicationVoteService->applyReaction($user, $publication, $type);
        $this->publicationVoteService->flush();

        $this->addFlash('success', 'Vos j’aime / je n’aime pas ont été mis à jour.');

        $back = $request->request->get('back');
        if ($back === 'show') {
            return $this->redirectToRoute('forum_publication_show', ['id' => $id]);
        }

        return $this->redirectToRoute('forum_index');
    }
}
