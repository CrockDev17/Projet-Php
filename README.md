# Projet 7 : Gestion de vente de voiture

Application web PHP / MySQL pour la gestion de la vente de voitures :
clients, voitures, achats (factures), recherche, recette mensuelle.

## Fonctionnalités

- **CRUD Clients** : créer, lister, modifier, supprimer
- **CRUD Voitures** : créer, lister, modifier, supprimer, avec gestion du stock
- **CRUD Achats / Factures** : un achat = une facture qui peut contenir plusieurs
  lignes de voitures différentes (comme dans l'exemple du sujet : MITSUBISHI + PEUGEOT
  sur la même facture). Le stock de chaque voiture est automatiquement décrémenté.
- **Recherche de voiture** par id ou désignation avec `LIKE`
- **Facture** générée automatiquement après un achat, affichée à l'écran
- **Export PDF** de la facture (via dompdf)
- **Recherche d'achats entre deux dates**
- **Recette totale accumulée par mois** sur les 6 derniers mois (avec graphique)

## Prérequis

- PHP 7.4 ou supérieur (avec extensions `pdo_mysql`, `mbstring`)
- MySQL / MariaDB
- Composer (pour installer dompdf, nécessaire seulement à l'export PDF)
- Un serveur local : WAMP, XAMPP, MAMP, ou `php -S`

## Installation

### 1. Copier le projet

Placez le dossier `gestion_vente_voiture` dans le répertoire servi par votre serveur
(ex : `C:\wamp64\www\` pour WAMP, ou `htdocs` pour XAMPP).

### 2. Créer la base de données

Importez le script SQL fourni :

```bash
mysql -u root -p < sql/database.sql
```

Ou bien, via phpMyAdmin : créez une base puis importez le fichier `sql/database.sql`
dans l'onglet "Importer".

Ce script crée la base `gestion_vente_voiture`, les 3 tables (`client`, `voiture`, `achat`)
et insère des données de test.

### 3. Configurer la connexion à la base

Modifiez si besoin le fichier `config/database.php` :

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'gestion_vente_voiture');
define('DB_USER', 'root');
define('DB_PASS', '');
```

### 4. Installer dompdf (pour l'export PDF)

Depuis la racine du projet :

```bash
composer install
```

(ou `composer require dompdf/dompdf` si vous n'avez pas de fichier `composer.lock`)

Sans cette étape, toutes les fonctionnalités marchent **sauf** le bouton
"Télécharger en PDF" (`facture_pdf.php`), qui affichera un message d'instructions.

### 5. Lancer l'application

- Avec WAMP/XAMPP : démarrez Apache + MySQL, puis ouvrez
  `http://localhost/gestion_vente_voiture/`
- Ou en autonome :
  ```bash
  php -S localhost:8000
  ```
  puis ouvrez `http://localhost:8000/`

## Structure du projet

```
gestion_vente_voiture/
├── composer.json           # Dépendance dompdf
├── config/
│   └── database.php        # Connexion PDO
├── models/
│   ├── Client.php           # CRUD client
│   ├── Voiture.php          # CRUD voiture + recherche LIKE + gestion stock
│   └── Achat.php             # CRUD achat (factures multi-lignes), recherche par dates, recette mensuelle
├── includes/
│   ├── header.php / footer.php
│   └── fonctions.php        # Formatage, nombre en lettres, helpers
├── assets/css/style.css
├── sql/database.sql          # Script de création + données de test
├── index.php                 # Tableau de bord
├── clients.php                # CRUD clients
├── voitures.php                # CRUD voitures + recherche LIKE
├── achats.php                   # Création d'achats (factures multi-lignes) + liste
├── facture.php                    # Affichage détaillé d'une facture
├── facture_pdf.php                  # Export PDF de la facture (dompdf)
├── factures.php                       # Liste de toutes les factures
├── recherche_achats.php                 # Recherche entre deux dates
└── recette.php                            # Recette par mois (6 derniers mois)
```

## Choix de conception importants

- **Clé composite sur `achat`** : `(numAchat, idvoit)` est la clé primaire de la table
  `achat`, car l'exemple de facture du sujet montre clairement qu'**une facture peut
  contenir plusieurs voitures différentes** (MITSUBISHI et PEUGEOT sur la Facture N°02).
  Un seul `numAchat` (VARCHAR) seul comme clé primaire n'aurait permis qu'une ligne par facture.
- **Décrément du stock** : géré dans une transaction SQL (`BEGIN`/`COMMIT`/`ROLLBACK`)
  pour garantir qu'un achat sur plusieurs voitures soit atomique (tout ou rien),
  et que le stock ne devienne jamais négatif.
- **Suppression d'un achat** restitue automatiquement le stock correspondant.

## Identifiants de test (après import du script SQL)

| Client | ID    |
|--------|-------|
| NJIVASON Eric | CLI01 |
| RAKOTO Hery   | CLI02 |
| RASOA Mialy   | CLI03 |

| Voiture | ID | Prix | Stock |
|---------|----|------|-------|
| MITSUBISHI | V001 | 40 000 000 Ar | 10 |
| PEUGEOT | V002 | 5 000 000 Ar | 20 |
| TOYOTA HILUX | V003 | 60 000 000 Ar | 5 |
| RENAULT CLIO | V004 | 25 000 000 Ar | 8 |
