<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\BookFileModel;
use App\Model\BookModel;
use flight\Engine;
use flight\Session;

class ReaderController
{
    public function __construct(
        protected Engine $app,
        private BookModel $bookModel,
        private BookFileModel $bookFileModel,
        private BranchingReaderController $branchingReaderController,
        private Session $session
    ) {}

    public function read(string $id): void
    {
        $bookId = (int) $id;
        $userId = (int) $this->session->get('user_id');

        $book = $this->bookModel->findForUser($bookId, $userId);

        if ($book === null) {
            // Livre consulté depuis la librairie : on l'ajoute à la bibliothèque.
            $book = $this->bookModel->findById($bookId);

            if ($book === null) {
                $this->app->halt(404, 'Livre introuvable.');
                return;
            }

            $this->bookModel->addToLibrary($userId, $bookId);
        }

        $bookData = $this->bookFileModel->load($book);

        if ($bookData === null) {
            $this->app->halt(404, 'Fichier du livre introuvable ou invalide.');
            return;
        }

        switch ($bookData['core'] ?? null) {
            case 'branching_core':
                $this->branchingReaderController->read($book, $bookData);
                return;

            default:
                $this->app->halt(400, 'Core non pris en charge.');
                return;
        }
    }
}