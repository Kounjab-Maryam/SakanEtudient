# 🏠 SakanEtudient

## 1. Présentation du projet

**SakanEtudient** est une application web dédiée à la gestion du logement étudiant. Elle a pour objectif de faciliter la recherche de logements et la gestion des informations relatives aux étudiants et aux hébergements.

L'application permet de centraliser les informations liées aux étudiants et aux logements dans une plateforme web afin de simplifier et d'améliorer la gestion du logement étudiant.

## 2. Objectifs du projet

- Faciliter la recherche de logements pour les étudiants.
- Centraliser les informations relatives aux étudiants.
- Assurer une meilleure gestion des hébergements.
- Simplifier le suivi des informations liées aux logements.
- Proposer une interface web accessible et facile à utiliser.

## 3. Technologies utilisées

- **Backend :** PHP et Laravel.
- **Frontend :** HTML, CSS, JavaScript et Blade.
- **Base de données :** MySQL.
- **Gestion des dépendances :** Composer et NPM.
- **Gestion de versions :** Git et GitHub.

## 4. Fonctionnalités de l'application

L'application SakanEtudient permet de faciliter la gestion du logement étudiant.

Les fonctionnalités principales comprennent :

- La recherche de logements étudiants.
- La gestion des informations des étudiants.
- La gestion des hébergements.
- La centralisation des informations relatives aux logements.

## 5. Prérequis

Pour installer et exécuter le projet, les outils suivants sont nécessaires :

- PHP (version compatible avec Laravel).
- Composer.
- MySQL.
- Node.js et NPM.
- Git.

## 6. Installation du projet

### Étape 1 : Cloner le projet

```bash
git clone https://github.com/Kounjab-Maryam/
```

### Étape 2 : Accéder au dossier du projet

```bash
cd SakanEtudient
```

### Étape 3 : Installer les dépendances PHP

```bash
composer install
```

### Étape 4 : Installer les dépendances JavaScript

```bash
npm install
```

### Étape 5 : Configurer le fichier d'environnement

Créer une copie du fichier `.env.example` :

```bash
cp .env.example .env
```

### Étape 6 : Générer la clé de l'application

```bash
php artisan key:generate
```

### Étape 7 : Configurer la base de données MySQL

Créer une base de données MySQL nommée `sakanetudiant`, puis configurer les informations de connexion dans le fichier `.env` :

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sakanetudiant
DB_USERNAME=root
DB_PASSWORD=
```

**Remarque :** Adapter les paramètres selon la configuration de votre serveur MySQL.

### Étape 8 : Préparer la base de données

Si les migrations Laravel sont disponibles :

```bash
php artisan migrate
```

Si le projet contient des seeders :

```bash
php artisan db:seed
```

Si la base de données est fournie sous forme de fichier SQL, importer ce fichier dans MySQL ou phpMyAdmin.

### Étape 9 : Compiler les ressources frontend

```bash
npm run build
```

### Étape 10 : Démarrer l'application

```bash
php artisan serve
```

L'application sera accessible à l'adresse suivante :

http://127.0.0.1:8000

## 7. Structure du projet

Le projet utilise l'architecture MVC (Modèle-Vue-Contrôleur) proposée par Laravel.

- `app/` : contient la logique métier, les modèles et les contrôleurs.
- `routes/` : contient les routes de l'application.
- `resources/views/` : contient les interfaces utilisateur Blade.
- `public/` : contient les ressources publiques.
- `database/` : contient les migrations, les seeders et les factories.
- `config/` : contient les fichiers de configuration.
- `storage/` : contient les fichiers générés par l'application.

## 8. Base de données

Le projet utilise **MySQL** pour stocker et gérer les informations relatives aux étudiants et aux logements.

Le script SQL de création et d'initialisation de la base de données doit être disponible dans le dépôt afin de faciliter la mise en place du projet.

## 9. État du projet

Le projet **SakanEtudient** est terminé. L'application web a été développée avec Laravel et utilise MySQL pour la gestion et le stockage des données.

Les fonctionnalités prévues dans le cadre du projet ont été réalisées.

## 10. Auteur

- **Nom et prénom :** Kounjab Maryam
- **Établissement :** École Supérieure de Technologie de Sidi Bennour (ESTSB).
- **Module :** Développement Web PHP.
- **Projet :** SakanEtudient.

## 11. Sécurité

- Le fichier `.env` contenant les informations confidentielles ne doit pas être partagé.
- Le fichier `.env.example` doit être fourni avec des valeurs fictives.
- Les identifiants de connexion et les clés secrètes doivent rester confidentiels.
