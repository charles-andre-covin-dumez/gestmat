# GestMat — prêt de matériel

Application Symfony qui recense le matériel du lycée (ordinateurs portables,
vidéoprojecteurs, caméras, kits Arduino…) et enregistre les prêts et les retours.

TP de synthèse Symfony, BTS SIO 2e année.

## Technologies

- PHP 8.4 ou plus, Symfony 8.1 (`symfony new gestmat --webapp`)
- Doctrine ORM et migrations, MariaDB 10.11
- Twig, Bootstrap 5.3 (thème Bootstrap des formulaires), AssetMapper
- DoctrineFixturesBundle pour les données de démonstration

## Installation

```bash
git clone https://github.com/charles-andre-covin-dumez/gestmat.git
cd gestmat
composer install
```

Adapter la connexion à la base dans un fichier `.env.local` (non versionné) si besoin.
Par défaut, `.env` pointe vers un MariaDB local sur le port 3307 :

```
DATABASE_URL="mysql://root:@127.0.0.1:3307/gestmat?serverVersion=10.11.19-MariaDB&charset=utf8mb4"
```

Créer la base, appliquer les migrations et charger les fixtures :

```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate -n
php bin/console doctrine:fixtures:load -n
```

Lancer le serveur :

```bash
symfony server:start
```

L'application est alors sur http://127.0.0.1:8000.

## Comptes de test

Tous les comptes ont le mot de passe `motdepasse`.

| Adresse | Rôle                 | Ce qu'il peut faire                                      |
|---|----------------------|----------------------------------------------------------|
| `admin@gestmat.fr` | `ROLE_ADMIN`         | tout, y compris gérer les catégories                     |
| `gestion@gestmat.fr` | `ROLE_GESTIONNAIRE`  | créer, modifier, supprimer et prêter du matériel, enregistrer les retours, voir les retards |
| `eleve@gestmat.fr` | `ROLE_USER`          | consulter le catalogue et ses propres prêts              |
| `eleve2@gestmat.fr` | `ROLE_USER`          | idem                                                     |

`ROLE_ADMIN` hérite de `ROLE_GESTIONNAIRE` (`role_hierarchy` dans
`config/packages/security.yaml`).

## Données de démonstration

- 4 catégories et 12 matériels, références `MAT-0001` à `MAT-0012`, certains sans
  description ni date d'achat
- 3 prêts : un rendu (`MAT-0005`), un en cours (`MAT-0001`), un en retard (`MAT-0008`)

## Modèle de données

| Entité      | Champs principaux                                                         |
|-------------|---------------------------------------------------------------------------|
| `Categorie` | `nom` ; `getMateriels()`                                                   |
| `Materiel`  | `nom`, `reference` (unique), `description`, `dateAchat`, `categorie` ; `getPrets()`, `estDisponible()` |
| `Pret`      | `materiel`, `emprunteur` (User), `dateDebut`, `dateRetourPrevue` (postérieure à la date de début), `dateRetour` (vide tant que le matériel n'est pas rendu) |
| `User`      | `email`, `roles`, `password` (haché)                                       |

Supprimer un matériel supprime ses prêts (`onDelete: CASCADE`).

## Pages

| Chemin                          | Accès          | Rôle                                                      |
|---------------------------------|----------------|-----------------------------------------------------------|
| `/`                             | public         | accueil : nombre de matériels et de prêts en cours        |
| `/materiels`                    | public         | catalogue avec recherche et badge Disponible / Emprunté   |
| `/materiels/categorie/{id}`     | public         | matériels d'une catégorie                                 |
| `/materiels/{id}`               | public         | détail ; historique des prêts pour les gestionnaires      |
| `/materiels/nouveau`            | gestionnaire   | ajout d'un matériel                                       |
| `/materiels/{id}/modifier`      | gestionnaire   | modification                                              |
| `/materiels/{id}/supprimer`     | gestionnaire   | suppression (POST + jeton CSRF)                           |
| `/materiels/{id}/preter`        | gestionnaire   | prêt ; refusé si le matériel est déjà emprunté            |
| `/prets/{id}/retour`            | gestionnaire   | enregistre le retour au jour même (POST + jeton CSRF)     |
| `/prets`                        | connecté       | mes prêts, du plus récent au plus ancien, avec leur état  |
| `/prets/retards`                | gestionnaire   | prêts en retard et nombre de jours de retard              |
| `/categorie`                    | admin          | gestion des catégories                                    |
| `/login`, `/logout`             | public         | connexion / déconnexion                                   |

## Bonus réalisés

- **Retards** : page `/prets/retards`, et état « En retard » dans les prêts et l'historique.
- **Suppression d'une catégorie** : refusée avec un message tant qu'elle contient du
  matériel.
- **Accueil** : affiche aussi le nombre de prêts en cours.

## Points techniques

- Droits vérifiés côté serveur avec `#[IsGranted]`, et côté affichage avec
  `is_granted()` pour masquer les boutons inaccessibles.
- Catalogue chargé en une seule requête (jointures sur la catégorie et les prêts) pour
  éviter le problème N+1.
- Toutes les actions qui modifient des données passent par un formulaire POST protégé
  par un jeton CSRF.
