# WorkHive — module « Gestion forum »

Application Symfony **6.4** (PHP **≥ 8.1**) : fil d’actualité avec publications, commentaires et réactions **j’aime / je n’aime pas** (un seul vote par utilisateur et par publication, avec bascule et exclusion mutuelle).

## Décisions fonctionnelles (pour le rapport / la fusion)

| Sujet | Choix |
|--------|--------|
| **Titre de publication** | **Facultatif** (le corps est obligatoire). Les chaînes vides sont normalisées en `null`. |
| **Ordre des commentaires** | **Plus récents en premier** (`createdAt` décroissant), y compris sur la fiche détail. |
| **Réactions** | Une ligne `publication_vote` par couple (publication, utilisateur). Type `like` ou `dislike`. Cliquer à nouveau sur la même réaction **retire** le vote ; cliquer sur l’autre **remplace** la réaction. |

## Prérequis

- PHP **8.1+** avec extensions habituelles (`pdo_sqlite` ou `pdo_pgsql` / `pdo_mysql`, etc.)
- [Composer](https://getcomposer.org/)

## Installation et exécution

```bash
cd "chemin/vers/forum symfony"
composer install
```

### Base de données

1. Copier l’environnement si besoin : `copy .env .env.local` (Windows) ou `cp .env .env.local` (Unix).
2. Définir **`DATABASE_URL`** dans `.env` ou `.env.local`.

Par défaut, le dépôt utilise **SQLite** (aucun serveur SQL requis) :

```env
DATABASE_URL="sqlite:///%kernel.project_dir%/var/data.db"
```

Pour **PostgreSQL** ou **MySQL**, remplacez par une URL Doctrine valide (voir commentaires dans `.env`).

3. Créer le schéma :

```bash
php bin/console doctrine:migrations:migrate --no-interaction
```

4. Charger les **données de démo** :

```bash
php bin/console doctrine:fixtures:load --no-interaction
```

Comptes de démonstration :

| E-mail | Mot de passe |
|--------|----------------|
| `alice@workhive.demo` | `demo123` |
| `bob@workhive.demo` | `demo123` |

### Serveur HTTP intégré

```bash
php -S 127.0.0.1:8000 -t public
```

Ouvrir `http://127.0.0.1:8000` : redirection vers le fil (`/forum`) après connexion.

## Structure utile pour la fusion dans le projet WorkHive

- **Entités** : `src/Entity/User.php`, `Publication.php`, `Commentaire.php`, `PublicationVote.php`
- **Enum** : `src/Enum/VoteType.php`
- **Contrôleurs** : `src/Controller/ForumController.php`, `SecurityController.php`, `HomeController.php`
- **Sécurité** : `config/packages/security.yaml` (à fusionner avec le firewall global du projet)
- **Templates** : `templates/base_forum.html.twig`, `templates/forum/`, `templates/security/login.html.twig`
- **Styles** : `public/css/forum-shell.css`
- **Migration initiale** : `migrations/Version20260405094000.php`

Prévoir l’alignement des **routes** (`/forum`, `/login`) et du **provider** utilisateur si le projet principal possède déjà une entité `User` : adapter les namespaces, la table (`app_user`), ou remplacer le provider `entity` par le vôtre.

## Pile technique

Symfony 6.4, Doctrine ORM + migrations, Twig, Forms, Validator, Security (connexion formulaire), Bootstrap **5.3** et **Bootstrap Icons** (CDN).

## Sécurité (niveau démo)

Authentification par formulaire sur une entité `User` en base ; mots de passe hashés. **Non adapté à la production** (pas de durcissement avancé, pas de vérification e-mail, etc.).
