<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;
use flight\Session;
use App\Model\BookModel;

class LibraryController
{
    public function __construct(
        protected Engine $app,
        private Session $session,
        private BookModel $bookModel
    ) {
    }

    public function index(): void
    {
        $userId = (int) $this->session->get('user_id');

        $books = $this->bookModel->findLibraryForUser($userId);

        $this->app->render('library', [
            'title' => 'Bibliothèque',
            'username' => $this->session->get('username'),
            'books' => $books,
        ]);
    }
}