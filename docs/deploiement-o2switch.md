# Déploiement sur o2switch (hébergement mutualisé, multisite)

Ce document décrit la configuration d'environnement et la procédure de mise en production.
Il ne modifie pas le fonctionnement du projet en développement.

## 1. Principe : variables d'environnement + `.env.local` par site

Symfony charge les fichiers dans cet ordre (le dernier gagne ; une vraie variable d'environnement du serveur gagne sur tous) :

| Fichier | Versionné ? | Rôle |
|---|---|---|
| `.env` | oui | Valeurs par défaut **non sensibles** (pour le dev) |
| `.env.local` | **non** (`.gitignore`) | Valeurs propres à une machine / un site |
| `.env.<env>` (`.env.dev`, `.env.test`) | oui | Valeurs par défaut de l'environnement (dev/test uniquement) |
| `.env.<env>.local` | **non** | Surcharges locales de l'environnement |

Règles pour ce projet :

- Aucun secret réel dans Git. `.env`, `.env.dev` et `.env.test` ne contiennent que des valeurs de dev/test.
- **Le secret présent dans `.env.dev` / `.env.test` est public (il est dans l'historique Git) : ne jamais le réutiliser en production.**
- En production, tout est défini dans un `.env.local` créé **sur le serveur**, propre à chaque site, à la racine du projet (jamais dans `public/`).
- Un `.env.local` par site ⇒ un `APP_SECRET` **unique par site** (ne pas copier le secret d'un site à l'autre).

> En production, `.env.dev` n'est **pas** lu : sans `APP_SECRET` dans `.env.local`, le secret est vide (valeur par défaut de `.env`). L'application démarre quand même, mais le secret est alors inutile (`login_throttling`, URL signées, remember-me…).

## 2. Variables à définir

| Variable | Valeur par défaut (`.env`) | En production |
|---|---|---|
| `APP_ENV` | `dev` | **`prod`** (obligatoire) |
| `APP_SECRET` | *(vide)* | Chaîne aléatoire unique par site (voir §3) |
| `DATABASE_URL` | *(définie localement)* | Base MySQL/MariaDB créée dans cPanel (voir §4) |
| `MAILER_DSN` | `null://null` | **Obligatoire** : sinon aucun e-mail n'est envoyé (le formulaire de contact semble marcher mais les messages sont jetés) |
| `CONTACT_RECIPIENT_EMAIL` | `coordo.equi@aed-asso.fr` | Adresse qui reçoit les messages du formulaire de contact |
| `CONTACT_SENDER_EMAIL` | `noreply@example.com` | **À changer** : adresse d'expédition du domaine du site (voir §5) |
| `CONTACT_SENDER_NAME` | `AED - Centre équestre` | Nom d'expéditeur affiché |
| `DEFAULT_URI` | `http://localhost` | URL publique du site, ex. `https://www.exemple.fr` (utilisée hors requête HTTP : commandes, e-mails) |
| `MESSENGER_TRANSPORT_DSN` | `doctrine://default?auto_setup=0` | Laisser tel quel (voir §6) |
| `APP_SHARE_DIR` | `var/share` | Laisser tel quel |

`VAR_DUMPER_SERVER` (`config/packages/debug.yaml`) ne concerne que le dev : ne pas le définir en production.

## 3. Générer un `APP_SECRET` unique

À exécuter pour **chaque** site (en local ou sur le serveur), puis coller le résultat dans le `.env.local` du site concerné :

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Conserver le secret dans un gestionnaire de mots de passe : il n'est stocké nulle part ailleurs.

Conséquences d'un changement de `APP_SECRET` : les URL signées et les cookies « se souvenir de moi » déjà émis deviennent invalides. Les sessions (fichiers) et le CSRF actuel (jetons « stateless ») ne sont pas touchés.

## 4. Modèle de `.env.local` de production

À créer **sur le serveur**, à la racine du projet, avec les vraies valeurs. Ne jamais commiter ce fichier.

```dotenv
APP_ENV=prod
APP_SECRET=<64 caractères hexadécimaux générés au §3>
DEFAULT_URI=https://www.exemple.fr

# cPanel > Bases de données MySQL : le nom de base et l'utilisateur sont préfixés par l'identifiant du compte.
# Caractères spéciaux du mot de passe à encoder en URL (@ => %40, : => %3A, / => %2F, # => %23, % => %25).
# serverVersion : version affichée dans cPanel / phpMyAdmin (en local : 11.4.9-MariaDB).
DATABASE_URL="mysql://compte_utilisateur:MOT_DE_PASSE@localhost:3306/compte_base?serverVersion=11.4.9-MariaDB&charset=utf8mb4"

# cPanel > Comptes de messagerie > « Configurer le client de messagerie » donne l'hôte et le port SMTP.
MAILER_DSN="smtp://noreply%40exemple.fr:MOT_DE_PASSE@mail.exemple.fr:465"

CONTACT_RECIPIENT_EMAIL=coordo.equi@aed-asso.fr
CONTACT_SENDER_EMAIL=noreply@exemple.fr
CONTACT_SENDER_NAME="AED - Centre équestre"
```

Notes :

- Une valeur contenant des espaces ou des caractères spéciaux doit être entourée de guillemets.
- Si un mot de passe contient `$`, utiliser des guillemets simples ou échapper le caractère (`\$`), sinon Symfony tente de le résoudre comme une variable.
- Pour le DSN SMTP, le schéma `smtp://` sur le port 465 négocie le TLS ; vérifier hôte, port et chiffrement dans cPanel.
- Droits du fichier : `chmod 600 .env.local`.

## 5. E-mails (formulaire de contact)

- `MAILER_DSN=null://null` (défaut du dépôt) ignore silencieusement les e-mails : à remplacer impérativement.
- Utiliser comme expéditeur (`CONTACT_SENDER_EMAIL`) une adresse **du domaine du site**, créée dans cPanel. Un expéditeur `example.com` ou d'un autre domaine fait échouer SPF/DKIM et mène au dossier spam.
- Tester après la mise en ligne : envoyer un message depuis `/contact` et vérifier la réception.

## 6. Messenger

`MESSENGER_TRANSPORT_DSN` pointe vers la base (`doctrine://default`). Sur un mutualisé il n'y a pas de worker permanent :

- le formulaire de contact envoie directement via le transport (`src/Contact/ContactMailer.php`), il n'a pas besoin de worker ;
- tout autre message routé en `async` (voir `config/packages/messenger.yaml`) resterait en attente dans la table `messenger_messages` tant qu'aucun worker ne le consomme. Si un besoin apparaît : tâche cron `php bin/console messenger:consume async --time-limit=55 --limit=20`.

## 7. Procédure de déploiement d'un site

Hypothèses à vérifier dans cPanel : accès SSH/Terminal, version PHP **8.4 ou plus** (`composer.json` exige `>=8.4`) sélectionnée pour le domaine, extensions `ctype`, `iconv`, `pdo_mysql`, `mbstring`, `xml`, `curl` et `openssl` actives (`intl` recommandée).

1. **Un dossier par site**, hors de `public_html` si possible (ex. `~/sites/aed-ce/`), avec le domaine (ou sous-domaine / domaine additionnel) dont la **racine web pointe sur `<projet>/public`**.
2. Déposer le code (clone Git ou archive). `.env.local`, `vendor/`, `var/`, `public/assets/` et `public/bundles/` ne sont pas dans Git.
3. Créer `.env.local` (§4).
4. Installer les dépendances sans les outils de dev :
   ```bash
   composer install --no-dev --optimize-autoloader
   ```
   (exécute `cache:clear`, `assets:install` et `importmap:install`, ce dernier a besoin d'un accès réseau sortant)
5. Compiler les assets (AssetMapper) :
   ```bash
   php bin/console asset-map:compile
   ```
6. Appliquer le schéma (migrations uniquement, jamais `doctrine:schema:update`) :
   ```bash
   php bin/console doctrine:migrations:migrate --no-interaction
   ```
7. Vider/réchauffer le cache de prod :
   ```bash
   php bin/console cache:clear
   ```
8. Vérifier que `var/` est accessible en écriture par PHP et que `public/uploads/` existe et est inscriptible (images envoyées depuis EasyAdmin ; ce dossier est ignoré par Git : à sauvegarder séparément).
9. **Réécriture d'URL** : le dépôt ne contient pas de `public/.htaccess`. Sur Apache (o2switch), l'installer avec `composer require symfony/apache-pack` (recette Flex) avant le déploiement, sinon seule la page d'accueil répond.
10. Créer le premier compte administrateur (le rôle `ROLE_ADMIN` est requis pour `/admin`), puis supprimer tout compte de test.

Optionnel (performance) : `composer dump-env prod` génère un `.env.local.php` qui remplace la lecture des fichiers `.env*`. Après cette étape, **toute modification de `.env.local` n'est prise en compte qu'après un nouveau `composer dump-env prod`** (et un `cache:clear`). Sans cette étape, modifier `.env.local` suffit (puis `cache:clear`).

## 8. Vérifications après déploiement

```bash
php bin/console about                       # Environment: prod, Debug: false
php bin/console debug:container --env-vars  # variables utilisées (affiche les valeurs réelles : ne pas partager la sortie)
php bin/console lint:container
```

Contrôles manuels :

- `APP_SECRET` non vide dans `.env.local` (ou `.env.local.php`), valeur différente de celle des autres sites et de `.env.dev`.
- Connexion `/connexion` puis `/admin` ; aller-retour admin ↔ site public ; déconnexion via le lien « Déconnexion ».
- Envoi d'un message depuis `/contact`.
- Le site est servi en HTTPS : les cookies de session passent en `Secure` automatiquement (`cookie_secure: auto`).

## 9. Points d'attention

- **Journaux** : en production, Monolog écrit sur `php://stderr` (`config/packages/monolog.yaml`). Sur un mutualisé, ces messages vont dans le journal d'erreurs Apache/PHP du compte, pas dans `var/log/`. Vérifier où les consulter dans cPanel avant la mise en ligne.
- **Sessions** : PHP supprime les sessions inactives après 24 min (`session.gc_maxlifetime = 1440`). Sur un mutualisé, le dossier de sessions peut être commun aux sites du compte. Si les déconnexions sont trop fréquentes en production, augmenter la durée dans cPanel (« Sélectionner une version de PHP » > Options) ou configurer `framework.session` ; cela n'a pas été modifié ici.
- **Rotation d'un secret compromis** : générer une nouvelle valeur (§3), la remplacer dans `.env.local` du site, `composer dump-env prod` si utilisé, puis `cache:clear`.
- **Évolution possible** : Symfony Secrets (`secrets:generate-keys`) n'est volontairement pas utilisé pour l'instant. S'il est adopté plus tard, la ligne `APP_SECRET=` de `.env` / `.env.dev` devra être retirée (une variable définie, même vide, masque le coffre).
