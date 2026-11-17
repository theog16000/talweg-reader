<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\BookFileModel;
use App\Model\BookModel;
use flight\Engine;
use flight\Session;

use App\Controller\BranchingReaderController;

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

        // Le livre doit appartenir à la bibliothèque de l'utilisateur.
        $book = $this->bookModel->findForUser($bookId, $userId);

        if ($book === null) {
            $this->app->halt(404, 'Livre introuvable dans votre bibliothèque.');
            return;
        }

        // Chargement du fichier JSON portable.
        $bookData = $this->bookFileModel->load($book);

        if ($bookData === null) {
            $this->app->halt(404, 'Fichier du livre introuvable ou invalide.');
            return;
        }

        // C'est le JSON qui détermine le lecteur à utiliser.
        $core = $bookData['core'] ?? null;

        switch ($core) {
            case 'branching_core':
                $this->branchingReaderController->read($book, $bookData);
                return;

            default:
                $this->app->halt(400, 'Core non pris en charge.');
                return;
        }
    }
}