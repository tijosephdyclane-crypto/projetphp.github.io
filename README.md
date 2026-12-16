# Faune & Flore de Guyane

Application web collaborative en PHP procédural et MySQL présentant des espèces observables en Guyane et leurs habitats naturels.

## Prérequis techniques

- Serveur web Apache et base de données MySQL (testé en local avec UwAmp)
- PHP 8.x avec les extensions `mysqli` et `json`
- Aucune programmation orientée objet, aucun gestionnaire de paquets (`npm`, Composer), aucune librairie JavaScript et aucun moteur de templates

## Structure du projet

```text
faune-flore-guyane/
├── index.php              # Galerie publique filtrable par groupe et habitat
├── install.php            # Création de la base, des tables et des données de départ
├── carnet.php             # Carnet d'observation stocké en cookie JSON (ajout, modif, suppression)
├── config/
│   ├── config.php         # Paramètres MySQL (UwAmp par défaut) et SMTP
│   └── db.php             # Connexion mysqli procédurale
├── includes/
│   ├── auth.php           # Gestion des sessions et contrôle d'accès administrateur
│   └── smtp.php           # Envoi d'e-mails SMTP procédural via fsockopen
├── auth/
│   ├── inscription.php
│   ├── connexion.php
│   ├── deconnexion.php
│   └── supprimer_compte.php
├── admin/
│   ├── index.php          # Tableau de bord réservé au rôle admin
│   ├── especes.php        # CRUD especes et liaisons espece_habitat
│   ├── habitats.php       # CRUD habitats
│   └── utilisateurs.php   # CRUD utilisateurs
└── assets/
    ├── style.css
    └── images/            # Photos locales des espèces
```

## Installation en local (UwAmp)

1. Placer le dossier du dépôt dans le répertoire `www/` de UwAmp (`UwAmp/www/faune-flore-guyane`).
2. Démarrer **Apache** et **MySQL** dans UwAmp.
3. Vérifier si besoin les identifiants dans `config/config.php` (`127.0.0.1`, port `3306`, utilisateur `root`, mot de passe `root`). Pour utiliser des identifiants locaux sans les publier sur Git, créer `config/config.local.php` (ignoré par `.gitignore`).
4. Ouvrir `http://localhost/faune-flore-guyane/install.php` dans le navigateur pour créer la base `faune_flore_guyane`, les tables (`utilisateurs`, `especes`, `habitats`, `espece_habitat`), les espèces d'exemple et le compte administrateur.
5. Ouvrir `http://localhost/faune-flore-guyane/index.php`.

## Compte administrateur initial

- E-mail : `admin@faune-guyane.local`
- Mot de passe : `AdminGuyane2026!`

## Fonctionnalités implémentées

- **Base de données MySQL (`mysqli` procédural)** : requêtes préparées (`mysqli_prepare`) et relation *many-to-many* entre `especes` et `habitats` via la table pivot `espece_habitat`.
- **Filtrage public** : recherche croisée par groupe taxonomique et par habitat sur `index.php`.
- **Cookies** : ajout, modification et suppression d'observations personnelles dans `carnet.php` (cookie JSON `carnet_guyane` valable 30 jours).
- **Comptes utilisateurs** : inscription, connexion/déconnexion et suppression de compte (`password_hash` / `password_verify`).
- **E-mails SMTP** : envoi procédural par socket (`fsockopen` dans `includes/smtp.php`, port `1025` par défaut pour un serveur SMTP local de test) à l'inscription et à la suppression de compte.
- **Administration protégée** : vérification de `$_SESSION['role'] === 'admin'` sur chaque page de `admin/`, avec CRUD complet sur les espèces, les habitats et les utilisateurs.


## Fonctionnalité à implémenté 

- récupération du mot de passe et réinitialisation du mot de passe
- faire en sorte que le compte admin@faune-guyane.local
