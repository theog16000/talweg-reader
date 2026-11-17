# Talweg Reader — Version étudiant

## Présentation

Talweg Reader est une application Web permettant de lire des livres-jeux interactifs.

Cette version contient l'ensemble des éléments nécessaires au fonctionnement du Reader ainsi qu'une base de données de démonstration.

L'objectif du projet est de travailler sur **l'interface utilisateur du Reader**, sans modifier son fonctionnement interne.

## Données de démonstration

Une base SQLite est fournie dans :

`storage/talweg_reader_etudiants.sqlite`

Elle contient deux livres de démonstration :

- *Inquisition*
- *Profession Mercenaire*

Un compte utilisateur est déjà configuré :

**Utilisateur :** `etudiant`  
**Mot de passe :** `talweg`

Les deux livres sont déjà présents dans la bibliothèque de cet utilisateur.

## Configuration

Le fichier `.env` fourni configure automatiquement le Reader pour utiliser la base SQLite.

Aucune base de données externe n'est nécessaire.

Le serveur Web/PHP doit disposer des **droits d'écriture sur le dossier `storage/`**, car le Reader y enregistre notamment la progression des lectures.

## Organisation du projet

Les fichiers concernant principalement l'interface se trouvent dans :

`app/views/`

Templates Twig utilisés pour générer les pages HTML.

`public/assets/`

Fichiers CSS, JavaScript, images et autres ressources utilisées par l'interface.

## Périmètre de travail

Le travail porte sur **l'interface et sa présentation**.

Vous pouvez modifier principalement :

- les templates présents dans `app/views/` ;
- les feuilles de style dans `public/assets/css/` ;
- les ressources présentes dans `public/assets/` ;
- le JavaScript de présentation si nécessaire.

L'application fonctionnelle vous est fournie comme socle.

Sauf indication contraire, ne modifiez pas :

- les contrôleurs ;
- les modèles ;
- les middlewares ;
- la configuration PHP ;
- la base SQLite ;
- le dossier `vendor/`.

## Important

Avant de commencer vos modifications, vérifiez que :

1. le Reader s'affiche correctement ;
2. vous pouvez vous connecter avec le compte `etudiant` ;
3. les deux livres apparaissent dans la bibliothèque ;
4. vous pouvez ouvrir un livre et effectuer des choix.

À partir de ce fonctionnement initial, vous pouvez travailler sur l'interface sans modifier la logique applicative.

## Librairie / Bibliothèque

1. La bibliothèque est personnelle : c'est la liste des livres de l'utilisateur.
2. La librairie est la liste de tous les livres disponibles sur "le marché".
