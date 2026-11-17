<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;
use flight\Session;
use App\Model\BookModel;

class BookshopController
{
    public function __construct(
        protected Engine $app,
        private BookModel $bookModel,
        private Session $session
    ) {
    }

    public function index(): void
    {
        $userId = (int) $this->session->get('user_id');

        $books = $this->bookModel->findAvailableForUser($userId);

        $this->app->render('bookshop', [
            'title' => 'Librairie',
            'username' => $this->session->get('username'),
            'books' => $books,
        ]);
    }

    public function add(string $id): void
    {
        $userId = (int) $this->session->get('user_id');
        $bookId = (int) $id;

        $this->bookModel->addToLibrary($userId, $bookId);

        $this->app->redirect('bookshop');
    }
}