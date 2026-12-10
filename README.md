# Pokédle — Jeu de devinettes Pokémon

**Pokédle** est un site web développée sous **Symfony** inspirée du concept *Wordle* / *Pokédle*. L'objectif est de deviner un Pokémon mystère à travers différents modes de jeu interactifs, avec un système d'indices et d'économie basé sur les **Pokécoins**.

---

## Modes de jeu disponibles

* **Mode Classique (`/classique`)** : Devinez le Pokémon mystère en comparant **7 attributs** (Type 1, Type 2, Habitat, Couleurs, Stade d'évolution, Hauteur et Poids). Un code couleur (Vert : exact, Jaune : partiel, Rouge : incorrect) et des flèches directionnelles (`↑` / `↓`) guident le joueur à chaque essai.
* **Mode Carte (`/carte`)** : Identifiez le Pokémon à partir d'une carte officielle du JCC (TCGdex) fortement zoomée et floutée. L'illustration devient progressivement plus nette à chaque tentative (avec protection anti-triche intégrée).
* **Système d'indices & Pokécoins** : Possibilité de dépenser **60 Pokécoins** en cours de partie pour débloquer un indice ciblé sur le Pokémon recherché.
* **Autocomplétion dynamique** : Barre de recherche instantanée affichant les sprites et noms des Pokémon au fil de la saisie.

---

## Stack technique

* **Backend** : PHP 8.x, Symfony 7/8, Doctrine ORM
* **Base de données** : MySQL 8.4 (WampServer)
* **Frontend** : Twig, CSS3 (design pixel-art inspiré d'Unys), JavaScript Vanilla, Symfony UX Turbo
* **API externe** : [TCGdex API](https://tcgdex.dev/) (importation automatisée des visuels de cartes Pokémon en français)

---

## Installation en local

1. **Cloner le dépôt**
   ```bash
   git clone https://github.com/nrouge212/pokedle.git
   cd pokedle
   ```

2. **Installer les dépendances PHP**
   ```bash
   composer install
   ```

3. **Configurer la base de données locale**
   Créez un fichier `.env.local` à la racine du projet et renseignez vos accès MySQL :
   ```dotenv
   DATABASE_URL="mysql://root:@127.0.0.1:3306/pokedle_db?serverVersion=8.4.7&charset=utf8mb4"
   ```

4. **Créer la base et exécuter les migrations**
   ```bash
   php bin/console doctrine:database:create
   php bin/console doctrine:migrations:migrate
   ```

5. **Importer les visuels des cartes Pokémon (optionnel)**
   ```bash
   php bin/console app:import-cards
   ```

6. **Lancer le serveur de développement**
   ```bash
   php -d max_execution_time=120 -S 127.0.0.1:9000 -t public
   ```
   Rendez-vous ensuite sur `http://127.0.0.1:9000/`.

---

## Structure principale du projet

* `src/Controller/HomeController.php` : Page d'accueil et sélection des modes.
* `src/Controller/ClassicGameController.php` : Logique de comparaison des 7 attributs, autocomplétion et gestion des indices du mode Classique.
* `src/Controller/CardGameController.php` : Gestion du flou/zoom progressif, de l'anti-triche et des indices du mode Carte.
* `src/Command/ImportPokemonCardsCommand.php` : Commande console pour récupérer les illustrations de cartes depuis TCGdex.
* `templates/` & `public/css/` : Vues Twig et feuilles de style pixel-art dédiées.
