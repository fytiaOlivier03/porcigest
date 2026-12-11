# PorciGest — Plateforme SaaS de gestion d'un élevage porcin (Laravel + Django)

Projet individuel — ESMIA, Licence 3 SIO (2026).

## Architecture

- **Laravel 13** gère les contrôleurs web/API, les vues, les règles métier existantes et les jetons Sanctum.
- **Django** possède le modèle d'identité du pilote API (`identity_users`) et ses opérations cryptographiques : hachage des mots de passe, chiffrement réversible des coordonnées et signature HMAC des appels internes.
- Le contrôleur Laravel délègue la vérification des identifiants à Django via HTTP. Django ne reçoit que des appels signés, horodatés et protégés contre le rejeu.

La migration est progressive : le login de l'API utilise Django, mais le login web et les modèles métier (élevages, stocks, campagnes, etc.) restent actuellement dans Laravel. Le modèle Django référence l'identifiant du compte Laravel existant (`external_id`) afin que Laravel puisse conserver ses autorisations et ses jetons Sanctum. La création des identités Django doit donc être synchronisée avec les comptes Laravel.

Les services Django et Laravel ont des bases séparées. La base Django est SQLite pour le développement local ; le support d'une base Django de production n'est pas encore configuré. Ne déployez pas ce pilote sans l'adapter à un moteur de base de données et un cache partagés.

| Paramètre du sujet | Choix |
|---|---|
| Type d'exploitation | **Élevage porcin** (lots de porcs charcutiers) |
| Module spécialisé | **Alimentation** (distribution d'aliment par lot, coût, consommation) |
| Contrainte métier | **Le stock d'aliment ne doit jamais devenir négatif** lors d'une distribution |
| Module personnel | **Suivi zootechnique** : pesées, mortalité, taux de mortalité (alerte > 5 %), indice de consommation (IC) |

## 1. Installation (Laravel 13, PHP ≥ 8.3, Python ≥ 3.10)

Installer et initialiser l'application Laravel :

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan install:api
php artisan migrate --seed
```

Installer et démarrer le service Django dans un second terminal :

```bash
cd django_service
python3 -m venv .venv
source .venv/bin/activate
pip install -r ../requirements.txt

# Créer les secrets locaux une seule fois; ne pas les régénérer aux redémarrages.
if [ ! -f .env ]; then
    umask 077
    printf 'DJANGO_SECRET_KEY=%s\nFIELD_ENCRYPTION_KEY=%s\nDJANGO_INTERNAL_API_SECRET=%s\n' \
        "$(python -c 'import secrets; print(secrets.token_urlsafe(50))')" \
        "$(python -c 'from cryptography.fernet import Fernet; print(Fernet.generate_key().decode())')" \
        "$(python -c 'import secrets; print(secrets.token_urlsafe(48))')" > .env
fi

# À chaque démarrage, charger les mêmes secrets.
set -a
. ./.env
set +a
python manage.py migrate
python manage.py test
python manage.py runserver 127.0.0.1:8001
```

Configurer les deux variables suivantes dans le `.env` Laravel. `DJANGO_INTERNAL_API_SECRET` doit avoir la même valeur dans l'environnement des deux services :

```dotenv
DJANGO_AUTH_URL=http://127.0.0.1:8001/api/internal/authenticate
DJANGO_INTERNAL_API_SECRET=<secret partagé entre Laravel et Django>
```

Le profil du compte et les changements de mot de passe utilisent le même secret et l'endpoint Django `/api/internal/profile`. Son URL est déduite de `DJANGO_AUTH_URL` ; renseigner `DJANGO_PROFILE_URL` uniquement si l'endpoint utilise une autre adresse.

`FIELD_ENCRYPTION_KEY` et `DJANGO_SECRET_KEY` doivent rester stables et être conservées hors du dépôt. En production, utiliser un gestionnaire de secrets, une URL HTTPS privée et un cache partagé pour les nonces anti-rejeu.

Pour créer dans Django une identité liée à un compte Laravel existant, relever son ID (par exemple avec `php artisan tinker`), puis lancer dans `django_service` :

```bash
python manage.py create_identity_user --external-id <ID_LARAVEL> --email <EMAIL> --name <NOM> --phone <TELEPHONE> --role <ROLE>
```

La commande demande le mot de passe sans l'afficher. Le mot de passe API est haché par Django ; le nom, l'e-mail et le téléphone sont chiffrés dans la base Django. Le compte Laravel correspondant doit exister et être actif. Le flux web Laravel reste inchangé pendant ce pilote.

## 2. Configuration de la base de données Laravel (`.env`)

SQLite est utilisé par Laravel par défaut. Pour connecter la base métier Laravel à MySQL :

1. Démarrer MySQL, puis créer une base et un utilisateur (adapter le mot de passe) :

```sql
CREATE DATABASE porcigest CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'porcigest'@'localhost' IDENTIFIED BY 'change-me';
ALTER USER 'porcigest'@'localhost' IDENTIFIED BY 'change-me';
GRANT ALL PRIVILEGES ON porcigest.* TO 'porcigest'@'localhost';
CREATE USER IF NOT EXISTS 'porcigest'@'127.0.0.1' IDENTIFIED BY 'change-me';
ALTER USER 'porcigest'@'127.0.0.1' IDENTIFIED BY 'change-me';
GRANT ALL PRIVILEGES ON porcigest.* TO 'porcigest'@'127.0.0.1';
```

Exécuter ces commandes avec un compte MySQL administrateur. Remplacer `change-me` par le même mot de passe dans les deux blocs SQL et dans `.env`. Les deux comptes hôtes couvrent la résolution locale MySQL, qui peut identifier une connexion TCP vers `127.0.0.1` comme provenant de `localhost`. Si les comptes existent déjà avec un autre mot de passe, `ALTER USER` le met à jour.

2. Vérifier que l'extension PHP `pdo_mysql` est activée (`php -m | grep pdo_mysql`).
3. Dans `.env`, renseigner les identifiants MySQL :

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=porcigest
DB_USERNAME=porcigest
DB_PASSWORD=change-me
```

4. Recharger la configuration, créer les tables et ajouter les données de démonstration :

```bash
php artisan config:clear
php artisan migrate --seed
```

Cette commande crée les tables et les données de démonstration dans la base MySQL configurée. Ne lancez pas `migrate:fresh` sur une base contenant des données à conserver : cette commande supprime toutes les tables.

Les autres valeurs utiles de `.env` :

```
DB_CONNECTION=sqlite        # remplacer par mysql pour utiliser la configuration ci-dessus
QUEUE_CONNECTION=database   # file d'attente en base (table jobs)
CACHE_STORE=database        # cache en base
MAIL_MAILER=log             # les e-mails d'alerte sont écrits dans storage/logs/laravel.log
```

## 3. Base de données, seeders, lancement

```bash
php artisan migrate --seed         # migrations + données de démonstration
php artisan serve                  # http://127.0.0.1:8000
php artisan queue:work             # worker de queue (notifications, rapports) — dans un 2e terminal
php artisan test                   # tests automatisés
```

### Comptes de démonstration (mot de passe : `password`)

| Exploitation | Rôle | E-mail |
| Ferme Soamandrakizay (Antsirabe) | admin | admin@soamandrakizay.mg |
| | responsable | hery@soamandrakizay.mg |
| | agent | faly@soamandrakizay.mg |
| Porcherie Mandrosoa (Fianarantsoa) | admin | admin@mandrosoa.mg |
| | responsable | mino@mandrosoa.mg |
| | agent | toky@mandrosoa.mg |

Pour démontrer l'isolation : se connecter avec chaque exploitation et constater que les données sont distinctes.
Les comptes du seeder Laravel ne sont pas automatiquement copiés dans Django : provisionner une identité Django associée à l'ID Laravel avant d'utiliser `/api/login`.
Depuis la page de connexion, un nouvel utilisateur peut demander l'accès en sélectionnant une exploitation. Sa demande reste en attente jusqu'à son approbation par l'administrateur de cette exploitation ; le compte créé reçoit le rôle `agent`.

## 4. Modèle de données (MCD / diagramme ER)

```mermaid
erDiagram
    EXPLOITATIONS ||--o{ USERS : emploie
    EXPLOITATIONS ||--o{ UNITES : possede
    EXPLOITATIONS ||--o{ INTRANTS : stocke
    UNITES ||--o{ CAMPAGNES : accueille
    CAMPAGNES ||--o{ ACTIVITES : comporte
    CAMPAGNES ||--o{ DISTRIBUTIONS_ALIMENT : recoit
    CAMPAGNES ||--o{ PESEES : suit
    CAMPAGNES ||--o{ MORTALITES : enregistre
    CAMPAGNES ||--o{ PRODUCTIONS : produit
    CAMPAGNES ||--o{ DEPENSES : engendre
    CAMPAGNES ||--o{ RECETTES : genere
    INTRANTS ||--o{ MOUVEMENTS_STOCK : trace
    MOUVEMENTS_STOCK ||--o{ DISTRIBUTIONS_ALIMENT : justifie
    INTRANTS ||--o{ DISTRIBUTIONS_ALIMENT : consomme
    USERS ||--o{ ACTIVITES : realise
    USERS ||--o{ MOUVEMENTS_STOCK : effectue
    USERS ||--o{ NOTIFICATIONS : recoit
```

12 tables métier (exploitations, unites, campagnes, intrants, mouvements_stock, distributions_aliment, activites, productions, depenses, recettes, pesees, mortalites) + users + notifications. Toutes les tables métier portent `exploitation_id`. Le pilote Django ajoute `identity_users` dans sa propre base, avec un `external_id` pointant vers l'identifiant `users.id` Laravel.

## 5. Correspondance avec le cahier des charges

| Exigence | Où dans le code |
|---|---|
| Exploitations / unités / campagnes | `Exploitation`, `Unite`, `Campagne`, `CampagneController`, `CampagneService` |
| Activités techniques | `ActiviteController`, vue `activites/index` |
| Intrants, stocks, mouvements traçables | `Intrant`, `MouvementStock` (stock_initial, entrée, sortie, consommation, ajustement), `StockService` |
| Productions et récoltes | `Production`, `SuiviController@production` |
| Finances, marge = recettes − dépenses | `Depense`, `Recette`, `FinanceService`, `FinanceController` |
| Tableau de bord + 2 indicateurs calculés | `DashboardService` (taux de mortalité moyen, IC moyen, effectif total) |
| Recherche / filtres / tri / pagination | `ActiviteController@index` (aussi campagnes, intrants) |
| Login API, profil et cryptographie d'identité | `Api\AuthController` et `AccountController` → `DjangoIdentityService` → Django `User`; Sanctum émet toujours le jeton API |
| Login web et accès aux comptes | Laravel `AuthController`, profil synchronisé avec Django, rôles admin / responsable / agent |
| Middleware, Policies, Gates | `EnsureRole` (`role:admin`), `app/Policies/*`, Gates `voir-finances` et `gerer-utilisateurs` |
| Isolation SaaS | trait `BelongsToExploitation` + `ExploitationScope` (scope global), règles `exists` filtrées (`TenantRequest`) |
| Service Laravel | `StockService`, `CampagneService`, `FinanceService`, `ZootechnieService`, `DashboardService` |
| Transaction | `StockService::distribuerAliment` (mouvement + stock + distribution + dépense) |
| Concurrence | `Intrant::lockForUpdate()` dans `StockService::appliquer` |
| Events / Listeners | `StockCritical` → `NotifierStockCritique` ; `CampagneCompleted` → `LancerRapportCampagne` |
| Notification | `StockCritiqueNotification` (canaux `database` + `mail`) |
| Jobs / Queues | `GenererRapportCampagne`, listener `NotifierStockCritique` (ShouldQueue) |
| Cache | `DashboardService::stats()` (10 min, clé par exploitation) |
| API REST | `routes/api.php`, `Api/*Controller`, `*Resource`, Sanctum |
| Validation et sécurité | `app/Http/Requests/*`, CSRF (`@csrf`), XSS (`{{ }}`), `$fillable`, throttle login, signature HMAC interservices |
| Journalisation | `App\Support\Audit` → `storage/logs/audit.log` |
| Tests | `tests/Feature/*` |
| Factories / Seeders | `database/factories/*`, `DatabaseSeeder` |

## 6. Explications clés (pour la soutenance)

**Stock jamais négatif.** Toute modification du stock passe par `StockService::appliquer()` : après le verrouillage, le nouveau stock est calculé ; s'il est < 0, `StockInsuffisantException` est levée, la transaction est annulée et rien n'est enregistré. `quantite_disponible` n'est pas dans `$fillable` : impossible de la modifier ailleurs.

**Transaction.** `distribuerAliment` exécute dans un seul `DB::transaction` : contrôle campagne/intrant → mouvement de stock → baisse du stock → distribution rattachée à la campagne → dépense. Une erreur à n'importe quelle étape annule tout (rollback).

**Concurrence.** Deux utilisateurs prennent en même temps les derniers sacs : `lockForUpdate()` (`SELECT … FOR UPDATE`) force la 2ᵉ transaction à attendre la fin de la 1ʳᵉ, puis elle relit le stock à jour et est refusée si insuffisant. (Verrou pessimiste ; sous SQLite le verrou est sans effet car les écritures y sont déjà sérialisées — utiliser MySQL pour démontrer le verrou en conditions réelles.)

**Isolation.** Le scope global ajoute `WHERE exploitation_id = <celle de l'utilisateur>` à toute requête ; une ressource d'une autre exploitation renvoie 404. À la création, `exploitation_id` est affecté par le serveur. Le modèle `User` n'a pas de scope : l'isolation est vérifiée explicitement dans `UserController@toggle`.

**Identités et cryptographie Django (pilote API).** Django utilise le hachage de mots de passe intégré (`PBKDF2` par défaut), Fernet pour les champs réversibles `email`, `name` et `phone`, et un HMAC-SHA256 horodaté avec nonce pour authentifier les appels Laravel → Django. Un index HMAC distinct permet de retrouver un utilisateur sans stocker son e-mail en clair dans la base Django. Les clés sont injectées par variables d'environnement et ne doivent jamais être commitées. Le stockage de coordonnées dans la base Laravel utilisée par le login web n'est pas encore migré/chiffré.

**Notification.** Canal `database` (page « Notifications », toujours disponible, historisée) + `mail` (en développement `MAIL_MAILER=log`). Elle est envoyée par un listener en queue : la distribution n'est pas ralentie.

**Cache.** `DashboardService` met les statistiques en cache par exploitation ; le trait `BelongsToExploitation` appelle `invalider()` à chaque `saved`/`deleted` de n'importe quel modèle métier : le tableau de bord n'est jamais obsolète.

**Limite connue.** Les écritures de masse (`Model::where()->update()`) ne déclenchent pas les événements de modèle, donc n'invalident pas le cache : le code utilise `$model->update()` partout.

## 7. API REST

| Méthode | Route | Description |
|---|---|---|
| POST | `/api/login` | délègue la vérification du mot de passe à Django puis retourne un token Sanctum |
| GET | `/api/intrants`, `/api/intrants/{id}` | consultation (authentifié) |
| GET | `/api/campagnes`, `/api/campagnes/{id}` | consultation + indicateurs |
| POST | `/api/distributions` | crée une distribution (201) ; 422 si stock insuffisant ou validation |

```bash
TOKEN=$(curl -s -X POST localhost:8000/api/login -H "Accept: application/json" \
  -d email=faly@soamandrakizay.mg -d password=password | jq -r .token)
curl -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" localhost:8000/api/intrants
```

L'endpoint Django `/api/internal/authenticate` est réservé aux appels internes signés de Laravel ; ne l'exposez pas directement sur Internet.
