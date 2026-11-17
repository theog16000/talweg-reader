<?php

declare(strict_types=1);

namespace App\Model;

use App\Utils\Config;

class BookFileModel
{
    public function __construct(
        private Config $config
    ) {}

    public function load(array $book): ?array
    {
        $storagePath = (string) $this->config->get('storage.books_path');

        $filepath = sprintf(
            '%s/%s/%s.json',
            rtrim($storagePath, '/'),
            $book['book_uid'],
            $book['slug']
        );

        if (!is_file($filepath)) {
            return null;
        }

        $content = file_get_contents($filepath);

        if ($content === false) {
            return null;
        }

        $data = json_decode($content, true);

        return is_array($data) ? $data : null;
    }
}