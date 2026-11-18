<?php

class BookController
{
    public function resume($slug)
    {
        // Chemin vers le fichier JSON du livre
        $path = __DIR__ . '/../../storage/books/' . $slug . '.json';

        if (!file_exists($path)) {
            http_response_code(404);
            echo 'Livre introuvable';
            return;
        }

        $json = json_decode(file_get_contents($path), true);

        // On prépare un tableau "book" simple pour la vue
        $book = [
            'id'          => $slug,
            'slug'        => $json['meta']['slug'] ?? $slug,
            'title'       => $json['meta']['title'] ?? '',
            'authors'     => implode(', ', $json['meta']['authors'] ?? []),
            'cover'       => $json['meta']['cover'] ?? null,
            'description' => $json['meta']['description'] ?? '',
            'authorNote'  => $json['meta']['authorNote'] ?? '',
        ];

        // Adapte selon ton moteur Twig (ex : $twig->render(...))
        echo $twig->render('resume.twig', [
            'book'     => $book,
            'base_url' => $baseUrl,
        ]);
    }
}