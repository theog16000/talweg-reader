<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\BookFileModel;
use App\Model\BookModel;
use App\Model\BranchingReaderModel;
use App\Model\BadgeModel;
use flight\Engine;
use flight\Session;

class BranchingReaderController
{
    public function __construct(
        protected Engine $app,
        private BranchingReaderModel $branchingReaderModel,
        private BookModel $bookModel,
        private BookFileModel $bookFileModel,
        private Session $session,
        private BadgeModel $badgeModel
    ) {
    }

    public function read(array $book, array $bookData): void
    {
        $userId    = (int) $this->session->get('user_id');
        $bookId    = (int) $book['id'];
        $genreSlug = $this->bookModel->getPrimaryGenreSlug($bookId);

        $reading = $this->branchingReaderModel->findReading(
            $userId,
            $bookId
        );

        if ($reading === null) {
            $prologue = trim(
                (string) ($bookData['meta']['prologue'] ?? '')
            );

            if ($prologue !== '') {
                $this->app->render('readers/branching-prologue', [
                    'title'       => $book['title'],
                    'book'        => $book,
                    'prologue'    => $prologue,
                    'genre_slug'  => $genreSlug,
                    'username'    => $this->session->get('username'),
                    'user_avatar' => $this->session->get('avatar'),
                ]);

                return;
            }

            $reading = $this->startReading(
                $userId,
                $bookId,
                $bookData
            );
        }

        $nodeKey = (string) $reading['current_node_key'];

        if (!isset($bookData['nodes'][$nodeKey])) {
            $this->app->halt(500, 'Nœud courant introuvable.');
            return;
        }

        $node = $bookData['nodes'][$nodeKey];

        $this->app->render('readers/branching', [
            'title'       => $book['title'],
            'book'        => $book,
            'node'        => $node,
            'nodeKey'     => $nodeKey,
            'genre_slug'  => $genreSlug,
            'username'    => $this->session->get('username'),
            'user_avatar' => $this->session->get('avatar'),
        ]);
    }

    private function startReading(
        int $userId,
        int $bookId,
        array $bookData
    ): array {
        $startNodeKey = (string) ($bookData['start'] ?? '');

        if ($startNodeKey === '') {
            $this->app->halt(500, 'Nœud de départ introuvable.');
        }

        return $this->branchingReaderModel->startReading(
            $userId,
            $bookId,
            $startNodeKey
        );
    }

    public function start(string $id): void
    {
        $bookId = (int) $id;
        $userId = (int) $this->session->get('user_id');

        $book = $this->bookModel->findForUser($bookId, $userId);

        if ($book === null) {
            $this->app->halt(
                404,
                'Livre introuvable dans votre bibliothèque.'
            );
            return;
        }

        $bookData = $this->bookFileModel->load($book);

        if ($bookData === null) {
            $this->app->halt(
                404,
                'Fichier du livre introuvable ou invalide.'
            );
            return;
        }

        if (($bookData['core'] ?? null) !== 'branching_core') {
            $this->app->halt(
                400,
                'Ce livre ne correspond pas au lecteur branching_core.'
            );
            return;
        }

        $reading = $this->branchingReaderModel->findReading(
            $userId,
            $bookId
        );

        if ($reading === null) {
            $this->startReading(
                $userId,
                $bookId,
                $bookData
            );
        }

        $this->app->redirect('/read/' . $bookId, 303);
    }

    public function choose(string $id): void
    {
        $bookId = (int) $id;
        $userId = (int) $this->session->get('user_id');

        $book = $this->bookModel->findForUser($bookId, $userId);

        if ($book === null) {
            $this->app->halt(404, 'Livre introuvable dans votre bibliothèque.');
            return;
        }

        $bookData = $this->bookFileModel->load($book);

        if ($bookData === null) {
            $this->app->halt(404, 'Fichier du livre introuvable ou invalide.');
            return;
        }

        if (($bookData['core'] ?? null) !== 'branching_core') {
            $this->app->halt(400, 'Ce livre ne correspond pas au lecteur branching_core.');
            return;
        }

        $reading = $this->branchingReaderModel->findReading(
            $userId,
            $bookId
        );

        if ($reading === null) {
            $this->app->halt(400, 'Aucune lecture en cours.');
            return;
        }

        if ($reading['completed_at'] !== null) {
            $this->app->halt(400, 'Cette lecture est terminée.');
            return;
        }

        $currentNodeKey = (string) $reading['current_node_key'];

        if (!isset($bookData['nodes'][$currentNodeKey])) {
            $this->app->halt(500, 'Nœud courant introuvable.');
            return;
        }

        $currentNode = $bookData['nodes'][$currentNodeKey];
        $target      = (string) ($this->app->request()->data->target ?? '');

        if ($target === '') {
            $this->app->halt(400, 'Destination manquante.');
            return;
        }

        $allowed = false;

        foreach ($currentNode['choices'] ?? [] as $choice) {
            if ((string) ($choice['target'] ?? '') === $target) {
                $allowed = true;
                break;
            }
        }

        if (!$allowed) {
            $this->app->halt(400, 'Choix invalide.');
            return;
        }

        if (!isset($bookData['nodes'][$target])) {
            $this->app->halt(500, 'Nœud cible introuvable.');
            return;
        }

        $this->branchingReaderModel->moveToNode(
            (int) $reading['id'],
            $target
        );

        $targetNode = $bookData['nodes'][$target];

        if (($targetNode['type'] ?? null) === 'ending') {
            $before = $this->badgeModel->findForUser($userId);

            $this->branchingReaderModel->completeReading((int) $reading['id']);

            if (method_exists($this->badgeModel, 'newlyUnlocked')) {
                $unlocked = $this->badgeModel->newlyUnlocked(
                    $before,
                    $this->badgeModel->findForUser($userId)
                );

                if ($unlocked) {
                    $this->session->set('new_badges', $unlocked);
                }
            }
        }

        $this->app->redirect('/read/' . $bookId);
    }
}