# ElevatorTrack

Application de gestion d'un parc d'ascenseurs, développée avec Symfony 6.4, React, Vite et MySQL.

## Rôles

- **Responsable d'exploitation (ROLE_ADMIN)** : administration de l'application et création des comptes techniciens.
- **Technicien de maintenance (ROLE_TECHNICIEN)** : accès aux fonctions de maintenance.
- **Utilisateur enregistré (ROLE_USER)** : inscription publique et accès utilisateur.

L'inscription publique attribue toujours ROLE_USER côté serveur. Un visiteur ne peut pas choisir son rôle.

## Stack technique

- PHP 8.1+
- Symfony 6.4 / Symfony Security
- Doctrine ORM et Doctrine Migrations
- MySQL 8
- React 18 et Vite
- Twig pour les pages d'authentification et le shell de l'application

## Installation locale

1. Installer les dépendances PHP :

   ```bash
   composer install
   ```

2. Copier `.env.example` vers `.env.local`, puis adapter `APP_SECRET` (valeur aléatoire) et `DATABASE_URL` à votre MySQL :

   ```bash
   cp .env.example .env.local
   ```

3. Créer la base et appliquer les migrations :

   ```bash
   php bin/console doctrine:database:create
   php bin/console doctrine:migrations:migrate
   ```

4. Installer les dépendances JavaScript et compiler React :

   ```bash
   npm install
   npm run build
   ```

5. Créer le premier compte administrateur. Le mot de passe sera demandé de manière masquée :

   ```bash
   php bin/console app:create-admin admin@example.com Nom Prenom
   ```

6. Lancer le serveur Symfony :

   ```bash
   symfony server:start
   ```

Pour recompiler automatiquement les assets après modification du code React, lancer `npm run dev` dans un second terminal.

## État actuel

La fondation du projet et le premier périmètre d'authentification sont en cours sur la branche `feat/project-foundation-auth` : inscription, connexion, rôles, création du premier administrateur et création des comptes techniciens par l'administrateur.

Les modules immeubles, ascenseurs, inspections, pannes et recherche seront implémentés dans les étapes suivantes.

Ne jamais committer de mots de passe réels, de secrets ou de fichiers `.env.local`.


## Modules métier implémentés

- **Immeubles** : création, consultation, modification et suppression (si aucun ascenseur n'est associé).
- **Ascenseurs** : création, consultation, recherche par numéro de série, marque ou adresse, filtrage par immeuble, modification et suppression.
- **Inspections** : enregistrement des inspections avec calcul de la prochaine échéance annuelle.
- **Pannes** : déclaration et suivi des statuts Ouverte, En cours et Résolue.
- **Tableau de bord** : compteurs des ascenseurs, immeubles, inspections arrivées à échéance et pannes non résolues.

Les endpoints métier sont protégés par authentification et jeton CSRF pour les écritures. Après installation des dépendances, exécuter :

```bash
php bin/console doctrine:migrations:migrate
npm run build
```

