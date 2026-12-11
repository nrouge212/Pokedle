# Pokédle

Application web quotidienne de devinette autour de l'univers Pokémon, développée avec **Symfony** et **MariaDB** dans le cadre du BUT Informatique (IUT de Nevers).

**Site en ligne :** [https://pokedle.alwaysdata.net]

---

## Fonctionnalités et modes de jeu

Chaque jour, le joueur tente d'identifier les Pokémon mystères à travers trois modes complémentaires suivis en session :

* **Accueil (`/`) :** présentation des modes de jeu et accès rapide aux défis du jour.
* **Mode Classique (`/classique`) :** deviner le Pokémon du jour grâce aux indices comparatifs sur ses caractéristiques (types, génération, etc.) et à l'autocomplétion en base.
* **Mode Carte (`/carte`) :** identifier le Pokémon à partir d'un aperçu de sa carte.
* **Mode Silhouette (`/silhouette`) :** reconnaître le Pokémon uniquement à partir de son ombre.
* **Tableau de résultats (`/resultat`) :** récapitulatif de la session quotidienne (`pokedle_run`), du nombre de modes réussis et du score cumulé.

---

## Stack technique

* **Backend :** PHP 8.x, Symfony (Routing, Twig, Doctrine ORM / DBAL, AssetMapper)
* **Frontend :** Twig, HTML5, CSS3, JavaScript (Importmap / AssetMapper)
* **Base de données :** MariaDB 11.8 (catalogue de 307 Pokémon)
* **Hébergement & CI/CD :** Alwaysdata (PHP + MariaDB) avec déploiement automatisé via **GitHub Actions**

---

## Structure du projet

```text
pokedle/
├── .github/workflows/
│   └── deploy.yml          # Pipeline de déploiement automatique vers Alwaysdata
├── assets/                 # Feuilles de style CSS et scripts JS (AssetMapper)
├── config/                 # Configuration Symfony, Doctrine et routes
├── migrations/             # Migrations Doctrine de la base de données
├── public/                 # Point d'entrée web (index.php) et assets compilés
├── src/
│   ├── Controller/         # HomeController, ClassiqueController, CarteController, SilhouetteController, ResultatController
│   ├── Entity/             # Entités Doctrine (Pokemon, etc.)
│   └── Repository/         # Requêtes personnalisées Doctrine
└── templates/              # Vues Twig par mode de jeu
```

---

## Installation en local

### Prérequis

* PHP 8.2+ avec les extensions `pdo_mysql`, `intl`, `ctype`, `iconv`
* Composer
* MySQL ou MariaDB (WampServer, UwAmp, Laragon ou Docker)

### Étapes d'installation

1. **Cloner le dépôt :**
   ```bash
   git clone [https://github.com/nrouge212/pokedle.git](https://github.com/nrouge212/pokedle.git)
   cd pokedle
   ```

2. **Installer les dépendances PHP :**
   ```bash
   composer install
   ```

3. **Configurer l'environnement local :**
   Créer un fichier `.env.local` à la racine du projet (ignoré par Git) :
   ```dotenv
   APP_ENV=dev
   APP_DEBUG=1
   APP_SECRET=cle_locale_aleatoire
   DATABASE_URL="mysql://root:@127.0.0.1:3306/pokedle?serverVersion=mariadb-11.8.10&charset=utf8mb4"
   ```

4. **Initialiser la base de données :**
   ```bash
   php bin/console doctrine:database:create
   php bin/console doctrine:migrations:migrate
   ```
   *(Importer ensuite le dump SQL contenant les 307 Pokémon si la table est vide.)*

5. **Lancer le serveur de développement :**
   ```bash
   symfony server:start
   # ou : php -S 127.0.0.1:8000 -t public
   ```
   L'application est accessible sur `http://127.0.0.1:8000`.

---

## Déploiement continu (Alwaysdata)

Le projet est hébergé sur **Alwaysdata** avec le répertoire racine pointant vers `/home/pokedle/www/pokedle/public`.

À chaque `push` ou fusion sur la branche `main`, le workflow `.github/workflows/deploy.yml` se connecte en SSH au serveur et exécute automatiquement :

```bash
git pull origin main
COMPOSER_MEMORY_LIMIT=-1 composer install --no-dev --optimize-autoloader
php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
php bin/console asset-map:compile
php bin/console cache:clear --env=prod
```

Le fichier `.env.local` de production reste stocké uniquement sur le serveur Alwaysdata afin de préserver les identifiants de base de données et la clé `APP_SECRET`.

---

## Équipe

* **Noha Rougé** (`@nrouge212`)
* **Léo Masuyer**
* **Enzo Pereira**
