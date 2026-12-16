# Récapitulatif des modifications - Talweg Reader

Ce document synthétise l'ensemble des évolutions, corrections techniques et harmonisations d'interface réalisées sur les différentes pages et composants de l'application **Talweg Reader (nom à revoir)**.

---

## 1. Architecture Générale & Thème (`layout.twig`, `reader.css`)
* **Système de thème Clair / Sombre unifié :**
  * Ajout d'un interrupteur global dans l'en-tête (`header.twig`) synchronisé avec la page des réglages via `localStorage` (`talweg_theme`).
  * Application immédiate de la classe `html.theme-light` avant le rendu pour éviter tout clignotement au changement de page.
  * Harmonisation des variables et surcharges CSS dans `public/assets/css/reader.css` pour garantir la lisibilité des textes, cartes, pilules de filtres et barre de navigation dans les deux thèmes.
* **Propagation de l'avatar utilisateur :**
  * Transmission systématique de `user_avatar` depuis les contrôleurs vers `layout.twig` et `components/avatar-mini.twig` afin d'afficher le héros personnalisé sur toutes les pages.

---

## 2. Catalogue, Bibliothèque & Lecteur à Embranchements (`BookModel.php`, `ReaderController.php`, `BranchingReaderModel.php`)
* **Résolution automatique des livres et couvertures :**
  * Indexation dynamique des fichiers JSON de `storage/books/{book_uid}/{slug}.json` dans `BookModel::applyJsonMeta()` et résolution automatique des images de couverture dans `public/img/` et `public/assets/img/`.
  * Ajout automatique d'un livre consulté depuis la librairie à `user_books` dans `ReaderController::read()` pour éviter les erreurs `404 Livre introuvable`.
* **Compatibilité SQLite sur la fin de lecture :**
  * Remplacement de la fonction MySQL `NOW()` par `CURRENT_TIMESTAMP` dans `BranchingReaderModel::completeReading()` afin d'enregistrer correctement `completed_at` lorsqu'un lecteur atteint un nœud de fin (`ending`).

---

## 3. Studio de Personnalisation de l'Avatar (`avatar.twig`, `avatar-mini.twig`, `AvatarController.php`)
* **Alignement unifié multi-échelles :**
  * Remplacement des styles inline (`style="transform:..."`) par un système unique de classes CSS (`.layer-base`, `.layer-hair`, `.layer-accessory`, `.acc-*`, `.hair-*`) garantissant une disposition identique dans le Studio (`240px`), sur le Profil (`74px`) et dans l'en-tête (`42px`).
  * Calibrage précis des coiffures (`hair-1`, `hair-2`, `hair-3`) et des accessoires (couvre-chefs, lunettes, masque, bandana, moustache, baguette).
* **Correction du contrôleur (`AvatarController.php`) :**
  * Séparation nette entre `index()` (rendu de la vue avec `catalog` et `currentAvatar`) et `save()` (enregistrement en session et redirection).

---

## 4. Profil, XP & Boutique d'Équipement (`profile.twig`, `ProfileController.php`, `RewardModel.php`)
* **Système de progression :**
  * Calcul automatique de l'expérience (`+50 XP` par livre enregistré, `+150 XP` supplémentaires par livre terminé) et montée de niveau tous les `200 XP` (*Novice*, *Apprenti lecteur*, *Explorateur*, *Aventurier*, *Érudit*, *Maître des récits*).
* **Équipement & Boutique :**
  * Filtrage par catégorie (*Tout*, *Haut de tête*, *Visage*, *Objet*) via des pilules interactives.
  * Déblocage automatique des accessoires liés aux badges/lectures et possibilité de débloquer les articles de boutique selon le niveau atteint (`/profile/buy`), puis de les équiper/retirer en un clic (`/profile/equip`).

---

## 5. Collections & Badges (`award.twig`, `components/badge.twig`, `BadgeModel.php`, `AwardController.php`)
* **Badges multi-critères :**
  * **Badges de paliers globaux :** *Premier Chapitre* (1 livre terminé), *Dévoreur d'histoires* (3 livres terminés).
  * **Badges de niveau :** *Apprenti Lecteur (Niv. 2)*, *Explorateur (Niv. 3)*, *Érudit (Niv. 5)*.
  * **Badges par genre littéraire :** progression évolutive **Bronze** (1 livre), **Argent** (3 livres) et **Or** (5 livres) reliée à `book_genres`.
* **Filtrage & Lisibilité :**
  * Activation des onglets **Mes Collections** (badges obtenus) et **Toutes les collections** (obtenus + verrouillés avec barre de progression) dans `award.twig`.
  * Correction du rendu verrouillé (`badge--locked`) et maintien du texte blanc sur les cartes de badges en mode clair.

---

## 6. Réglages (`setting.twig`, `SettingController.php`)
* **Intégration du profil :**
  * Remplacement de l'image statique manquante par le composant `components/avatar-mini.twig` sans imbrication de balises `<a>`.
* **Fonctionnalités interactives (sans routes mortes) :**
  * **Mon compte :** panneau dépliable des informations personnelles (pseudo, e-mail, XP, raccourci vers `/avatar`) et interrupteur de notifications (`talweg_notifications`) ,non fonctionnel pour le moment.
  * **Apparence :** sélecteur de taille de police (`Petite`, `Normale`, `Grande`, `XL` via `talweg_font_size`) et interrupteur de thème clair synchronisé avec l'en-tête.
  * **Lecture & Stockage :** activation/désactivation du fond immersif (`talweg_ambient_bg`), compteur de livres enregistrés, calcul de l'espace `localStorage` et bouton de réinitialisation des préférences locales.
  * **Autres :** panneaux dépliables *Aide* et *Conditions d'utilisation*, et redirection fonctionnelle de *Se déconnecter* vers `/logout`.
