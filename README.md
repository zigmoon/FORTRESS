<p align="center">
  <img src="assets/logo-3d.svg" alt="Fortress CMS" width="150">
</p>

<h1 align="center">Fortress CMS</h1>

<p align="center">
  <strong>Le CMS français qui prend la sécurité au sérieux.</strong><br>
  Système de gestion de contenu en PHP, sans dépendance tierce, installé sur votre propre serveur.<br>
  Conçu et publié par <strong>2.13 · zigmoon</strong>.
</p>

<p align="center">
  <a href="https://github.com/zigmoon/FORTRESS/releases/latest"><img src="https://img.shields.io/badge/T%C3%A9l%C3%A9charger-archive_.zip-0a66c2?style=for-the-badge&logo=github&logoColor=white" alt="Télécharger l’archive"></a>
  <a href="https://app.zigmoon.com/Fortress/demo-admin/index.html"><img src="https://img.shields.io/badge/d%C3%A9mo-panneau-0b0d10?style=for-the-badge" alt="Démo de l’administration"></a>
</p>

<p align="center">
  <a href="https://github.com/zigmoon/FORTRESS/releases/latest"><img src="https://img.shields.io/github/v/release/zigmoon/FORTRESS?style=flat-square&label=version&color=0a66c2&sort=semver" alt="Dernière version"></a>
  <a href="LICENSE"><img src="https://img.shields.io/badge/licence-propri%C3%A9taire_2.13-0b0d10?style=flat-square" alt="Licence propriétaire 2.13"></a>
  <a href="docs/DEPLOYMENT.md"><img src="https://img.shields.io/badge/php-8.2_%E2%86%92_8.4-777bb4?style=flat-square&logo=php&logoColor=white" alt="PHP 8.2 à 8.4"></a>
  <a href="#bases-de-données"><img src="https://img.shields.io/badge/bases-SQLite_%C2%B7_MySQL_%C2%B7_PostgreSQL-336791?style=flat-square&logo=postgresql&logoColor=white" alt="SQLite, MySQL ou PostgreSQL"></a>
  <a href="docs/SECURITY.md"><img src="https://img.shields.io/badge/d%C3%A9pendances-0-2ea44f?style=flat-square" alt="Zéro dépendance"></a>
  <a href="app/lang/"><img src="https://img.shields.io/badge/langues-FR_EN_ES_DE-4b5563?style=flat-square" alt="Quatre langues"></a>
  <a href="docs/"><img src="https://img.shields.io/badge/documentation-8_chapitres-4b5563?style=flat-square" alt="Documentation"></a>
  <a href="https://github.com/zigmoon/FORTRESS/commits/main"><img src="https://img.shields.io/github/last-commit/zigmoon/FORTRESS?style=flat-square&label=dernier%20commit" alt="Dernier commit"></a>
  <a href="https://github.com/zigmoon/FORTRESS/stargazers"><img src="https://img.shields.io/github/stars/zigmoon/FORTRESS?style=flat-square&label=%C3%A9toiles" alt="Étoiles"></a>
</p>

---

Un système de gestion de contenu écrit en PHP, la sécurité d’abord, sans aucune
dépendance tierce, avec un contenu natif en anglais, français, espagnol et
allemand, une API d’extensions de premier ordre et une page d’accueil livrable
telle quelle.

## Nouveautés par version

Depuis **1.1**, il est aussi **natif pour l’IA** : vous apportez votre propre clé
(OpenAI, Anthropic, DeepSeek, OpenRouter), le CMS reste en mode manuel par
défaut, et `llms.txt` est publié pour chaque article — automatiquement.

**1.3** reconstruit l’interface de fond en comble : un design suisse blanc, des
filets d’un pixel, une marque isométrique en 3D, une archive de version
téléchargeable dès le héros et une page d’accueil qui compare Fortress à
WordPress point par point.

**1.4** ajoute les deux fonctions sur lesquelles les éditeurs sont réellement
audités : une bannière de **consentement RGPD** signée et servie par le site,
avec preuve archivée de chaque décision, et une couche de **transparence IA**
native — une marque ✦ par article, une page de divulgation `/ai` générée, et le
même indicateur repris dans `llms.txt`, le Markdown par article, le JSON-LD et le
pied de page.

**1.5** ouvre le design : un écran **Thèmes** dédié avec six thèmes de
front-office (Aurora, Editorial, Studio, Fortress, Photo, Slate) — deux d’entre
eux pensés pour le sombre — quatre teintes d’accent, un vrai **cube 3D** dans le
héros rendu en canvas, un rotateur de titres, une comparaison
WordPress/Joomla/Drupal, des barres de défilement dessinées partout et un
fournisseur **Mistral** pour le moteur d’IA.

**1.5.1** termine l’expérience d’écriture : le corps de l’article est désormais un
**éditeur visuel** — vous tapez du texte mis en forme, gras et titres compris, et
la source Markdown est à un onglet. Les extensions peuvent être **installées
depuis le panneau** (ZIP, installé désactivé), le **studio live** annonce des
limites conformes à son débit réel (30 min / 320 Mo), et les cases à cocher, les
états d’extension et les mises en page mobiles du panneau ont été repris. Le CMS
est publié par **2.13 · zigmoon**.

**1.6.0** ouvre le choix de la base : **PostgreSQL** rejoint SQLite et
MySQL/MariaDB comme troisième moteur proposé à l’installation. Le schéma n’est pas
traduit à la volée — `SERIAL`, `INSERT … RETURNING id`, `ILIKE`, index
`IF NOT EXISTS` : l’installeur écrit du PostgreSQL natif, teste la connexion avant
le moindre fichier et verrouille ensuite. Les schémas SQLite et MySQL restent
**identiques à la 1.5.1** : aucun site existant n’a de migration à faire. Voir
[Bases de données](#bases-de-données).

Ce dossier est une **application PHP autonome**. Rien ici ne demande Composer,
Node.js, une étape de compilation ou un CDN tiers — et aucune requête ne quitte
votre serveur, sauf si vous configurez un fournisseur d’IA.

## Points clés

- **Tourne sur un hébergement PHP ordinaire** — PHP 8.2 à 8.4, PDO, et le moteur
  de votre choix : SQLite (par défaut), MySQL/MariaDB ou PostgreSQL.
- **Téléchargement en un clic** — la page d’accueil sert un ZIP prêt à téléverser,
  construit depuis l’installation en cours, sans état d’exécution (`/download`).
- **L’installeur se lance tout seul** au premier déploiement, il est protégé
  contre le CSRF, limité en débit et se verrouille définitivement après succès.
  Chaque option de base de données affiche sa note de sécurité avant le choix.
- **Réglages durcis par défaut** — Argon2id, 2FA TOTP en option, CSP stricte avec
  nonces, jetons CSRF, sessions durcies, requêtes préparées, téléversements sûrs,
  piste d’audit et limitation de débit.
- **Moteur d’IA, manuel par défaut** — à la manière de WordPress/Drupal : rien ne
  s’exécute sans un clic. Studio brief-vers-brouillon, assistant éditorial en
  ligne, aides au titre et au référencement, traduction, contrôle de santé des
  fournisseurs, journal des tâches avec consommation de jetons.
- **Pilote automatique avec plafonds fermes** — un jeton de cron pilote les
  brouillons programmés et la publication automatique optionnelle, avec des
  limites journalières, des limites par exécution et une file de sujets qui ne se
  répète jamais.
- **`llms.txt` de premier ordre** — `/llms.txt`, `/llms-full.txt`, des index par
  langue et un fichier Markdown par article, générés depuis le contenu publié et
  annoncés par `<link rel="alternate" type="text/markdown">`.
- **Studio live** — enregistrez une vidéo ou un podcast directement depuis
  l’éditeur d’article, envoyé au serveur par tranches de 4 secondes et relu avec
  le support des requêtes `Range`.
- **Consentement RGPD, fait correctement** — tout accepter / essentiels seulement
  / par catégorie, fonctionne sans JavaScript, cookie signé, décisions archivées
  avec IP pseudonymisée comme preuve, et une barrière `data-consent` pour les
  scripts tiers.
- **Transparence IA** — marquez n’importe quel article comme assisté par IA,
  choisissez si la pastille ✦ publique s’affiche, et laissez Fortress générer la
  page de divulgation, l’indicateur dans `llms.txt` et les métadonnées de la page
  à partir de données réelles.
- **Quatre langues** — interface complète et contenu de démonstration en EN, FR,
  ES et DE ; chaque page ou article peut avoir son propre titre, slug, extrait et
  corps traduits.
- **Vraie API d’extensions** — validation du manifeste, hooks/filtres, routes
  publiques, pages d’administration, réglages portés, stockage, i18n et limite de
  débit. Les hooks pour l’IA, les LLMs et la capture live sont inclus.
- **API REST versionnée** — clés Bearer, portées par clé, limites de débit,
  points d’entrée pour le contenu et les médias.
- **Médiathèque aux limites réelles** — JPEG, PNG, WebP, GIF, PDF, MP4 et WebM
  dans une seule bibliothèque : 10 Mo pour images et documents, 50 Mo pour la
  vidéo, édition du texte alternatif en ligne, `Range` HTTP pour la vidéo. Aucune
  vignette à régénérer, aucun service externe. Voir [docs/MEDIA.md](docs/MEDIA.md).
- **Six thèmes** — Aurora, Editorial, Studio, Fortress, Photo et Slate,
  commutables depuis Design → Thèmes. Deux d’entre eux sont sombres. Polices
  auto-hébergées, aucun CDN. Catalogue public sur `/themes`.
- **Aucune dépendance d’exécution** — pas de `vendor/`, pas de `node_modules/`,
  aucun script externe.

## Prérequis

- PHP 8.2 à 8.4 (8.3 conseillé ; `openssl` et `fileinfo` requis, `mbstring`
  recommandé). Le code n’impose aucun plafond : 8.2 est le minimum testé.
- Un des trois pilotes PDO : `pdo_sqlite` (recommandé), `pdo_mysql` ou
  `pdo_pgsql`. Un seul suffit — celui du moteur que vous choisirez.
- Apache avec `mod_rewrite`/`mod_headers`, ou Nginx + PHP-FPM.
- Un dossier `storage/` accessible en écriture.

## Bases de données

Trois moteurs, un seul code, le même durcissement. Le choix se fait au deuxième
écran de l’installeur ; la connexion est testée avant que le moindre fichier ne
soit écrit, et `storage/config.php` fige ensuite la décision.

| Moteur | Quand le choisir | Ce que Fortress fait réellement |
| --- | --- | --- |
| **SQLite** (défaut) | Site unique, hébergement mutualisé, sauvegarde par simple copie | Un fichier `storage/app.db`, WAL, clés étrangères, `busy_timeout` |
| **MySQL / MariaDB** | L’existant de l’hébergeur, plusieurs serveurs applicatifs | `InnoDB`/`utf8mb4`, mode SQL strict, index déclarés à la création |
| **PostgreSQL** | Équipe, réplication, PITR, rôles à privilèges minimaux | `SERIAL`, `RETURNING id`, `ILIKE` pour la recherche, `SMALLINT` pour les booléens, `current_schema()` pour l’introspection |

Points à connaître :

- **Un schéma par moteur, écrit à la main.** Pas de couche d’abstraction qui
  traduit à la volée : [app/Core/Migrator.php](app/Core/Migrator.php) produit du
  DDL natif pour les trois, et `Database::insert()` renvoie la clé générée sur
  chacun (y compris par `RETURNING id`, car PostgreSQL n’a pas de
  `lastInsertId()` sans nom de séquence).
- **La recherche est insensible à la casse partout** : `LIKE` sur SQLite et
  MySQL, `ILIKE` sur PostgreSQL — sans `lower()` qui casserait les index.
- **Aucune migration automatique entre moteurs.** Choisir PostgreSQL à
  l’installation, c’est partir sur une base neuve ; pour reprendre un site
  existant, exportez le contenu (API REST ou `llms-full.txt`) ou copiez les
  tables avec votre propre outil.
- **Une seule extension PDO à activer** : `pdo_sqlite`, `pdo_mysql` ou
  `pdo_pgsql`. L’installeur signale en clair lequel manque.
- **Le studio live, les médias, les sessions et les journaux restent sur le
  disque**, quel que soit le moteur : `storage/` reste la seule zone d’état, et
  donc la seule à sauvegarder avec la base.

## Installation, étape par étape

Six étapes, dans l’ordre où vous les exécutez. Rien à compiler, pas de `composer
install`, pas de `npm build` : l’archive que vous téléchargez *est* l’application.

1. **Décompressez l’archive.** Téléversez le contenu de `fortress-cms-x.y.z.zip`
   à la racine web (`public_html/`, `www/`, `htdocs/`) — ou dans un
   sous-dossier comme `public_html/cms/`. Gardez `index.php`, `install.php` et
   `storage/` au même niveau ; le sous-dossier ne demande aucune configuration
   supplémentaire.
2. **Rendez `storage/` accessible en écriture.** C’est la seule permission à
   poser :

   ```bash
   chown -R www-data:www-data storage
   chmod 750 storage storage/*/
   ```

   Sur un hébergement mutualisé, passez `storage/` à `755` dans le gestionnaire
   de fichiers (ou `775` quand l’utilisateur PHP n’est pas le propriétaire). Rien
   d’autre n’a besoin d’un accès en écriture.
3. **Ouvrez le site dans un navigateur.** `index.php` se redirige vers
   `/install.php`. Aucun fichier de configuration à créer à la main.
4. **Répondez aux quatre écrans.** Prérequis (vérifiés automatiquement), base de
   données (SQLite par défaut — aucun identifiant à inventer ; MySQL/MariaDB ou
   PostgreSQL si vous préférez), nom du site et langues, compte administrateur.
   L’installeur écrit `storage/config.php` et se verrouille avec
   `storage/install.lock`.
5. **Connectez-vous et verrouillez.** `/admin/login` avec le compte que vous
   venez de créer, puis **Compte → Double authentification** et **Réglages →
   Sécurité → Forcer HTTPS**. Le fichier de verrouillage fait refuser toute
   nouvelle exécution à `/install.php`.
6. **Écrivez, puis sauvegardez.** Remplacez les pages de démonstration, publiez.
   Puis copiez `storage/app.db` (ou exportez votre base MySQL/PostgreSQL),
   `storage/config.php` et `storage/uploads/` — c’est tout l’état du site.

```text
https://example.com/             site public + page d’accueil
https://example.com/admin        administration
https://example.com/admin/ai     studio IA
https://example.com/admin/live   studio live
https://example.com/llms.txt     index lisible par les machines
https://example.com/live         vidéos et podcasts publiés
https://example.com/install.php  installeur de premier lancement (se verrouille)
https://example.com/demo-admin   visite en lecture seule du panneau (données fictives)
https://example.com/health       contrôle de santé JSON
```

Pour un essai local sans Apache :

```bash
php -S 127.0.0.1:8099 -t . tests/router.php
```

Les notes de déploiement complètes (Apache, Nginx, TLS, cron, sauvegardes) sont
dans [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md).

## Arborescence

```text
Fortress/
├── index.php               contrôleur frontal
├── install.php             installeur à lancement automatique
├── .htaccess               règles Apache : sécurité + réécriture
├── .user.ini               durcissement PHP (FPM/CGI)
├── app/
│   ├── bootstrap.php       autoloader, helpers, gestion des erreurs
│   ├── Core/               routeur, base, auth, sécurité, contenu, extensions...
│   ├── Controllers/        public, administration, API REST
│   ├── views/              gabarits (site, administration, installeur, erreurs)
│   ├── lang/               en.php, fr.php, es.php, de.php
│   └── themes/             aurora/, editorial/, studio/, fortress/, photo/, slate/
├── assets/                 CSS/JS/SVG (aucun CDN) + demo/ médias d’exemple
├── plugins/                extensions d’exemple : seo-pro, contact-form
├── docs/                   déploiement, thèmes, médias, sécurité, extensions, REST, IA, live
├── storage/                config, base locale, téléversements, sessions, journaux (privé, hors Git)
├── tools/                  export-landing.php, build-demo-media.php
├── dist/                   sortie générée — jamais versionnée
└── tests/router.php        routeur pour le serveur PHP intégré
```

## Sécurité par défaut

- Mots de passe : Argon2id (repli bcrypt 12), 12 caractères minimum, contrôle des
  mots de passe courants, vérification factice pour les comptes inconnus.
- Sessions : `HttpOnly`, `SameSite=Lax`, `Secure` en HTTPS, mode strict, délai
  d’inactivité, liaison à l’agent utilisateur, régénération aux changements de
  privilège.
- CSRF : jeton par session sur chaque formulaire d’administration qui modifie un
  état, contrôles de même origine, clés d’API pour l’accès sans état.
- En-têtes : CSP à base de nonce sans `unsafe-inline`, refus de cadrage,
  `nosniff`, Referrer-Policy restrictive, Permissions-Policy, COOP/CORP, HSTS en
  HTTPS.
- Téléversements : validation MIME + image, noms aléatoires, stockage hors racine
  web, service par PHP avec `nosniff` ; les SVG et les types exécutables sont
  refusés.
- Installeur : protégé contre le CSRF, limité en débit, `FORTRESS_SETUP_TOKEN` en
  option, fichier de verrouillage incluant l’empreinte de la configuration.
- Audit : connexions, contenus, médias, extensions, réglages et clés d’API sont
  enregistrés.
- Clés d’IA : chiffrées au repos en AES-256-GCM, jamais renvoyées, jamais
  transmises au navigateur ; le moteur reste désactivé tant qu’un administrateur
  ne l’active pas.
- Téléversements live : hors racine web, noms aléatoires, plafonds par tranche et
  par session, en-tête de jeton CSRF sur chaque tranche, liste blanche MIME,
  diffusion `Range` 416/206.
- Exports lisibles par les machines : contenu publié uniquement, servis en texte
  brut avec `nosniff`, activables depuis les réglages.

Voir [docs/SECURITY.md](docs/SECURITY.md) pour le modèle de menace et les limites.

## Langues

L’anglais est la langue par défaut. L’interface et le contenu de démonstration
embarqué sont entièrement traduits en français, espagnol et allemand. La langue se
change depuis l’en-tête et est conservée par session/cookie. Chaque élément de
contenu stocke une traduction par langue, avec son propre slug, ses champs SEO et
son corps Markdown.

Les pages d’accueil localisées sont disponibles sur `/fr`, `/es` et `/de` ; `/`
utilise la langue par défaut (ou celle choisie par le visiteur).

## Écriture

L’écran de contenu est un éditeur de document, pas un formulaire : le titre est
l’élément le plus grand de la page, le permalien se place dessous et suit le type
de contenu (`/blog/…` pour un article, `/…` pour une page), et le corps est
**modifiable dans sa forme publiée**. Vous arrivez sur une page et vous tapez du
texte mis en forme — aucun aperçu à activer, aucune syntaxe à apprendre.

Le corps reste stocké en **Markdown** : l’éditeur le rend côté serveur (le même
`Markdown::render()` que la page publique), vous modifiez ce rendu, et le bloc mis
en forme est reconverti en Markdown à l’envoi — et 400 ms après votre dernière
frappe, pour que fermer l’onglet ne perde jamais le dernier paragraphe. Rien
d’autre ne change dans le CMS : `llms.txt`, les exports, l’API REST et le moteur
de rendu public continuent de lire du Markdown.

- Barre d’outils : **gras**, *italique*, H2, H3, liste à puces, liste numérotée,
  citation, code, lien — avec Ctrl/⌘ + B, I, K.
- Le segment **Markdown** est une seconde vue du même champ, pour les cas où la
  source compte (un tableau à ajuster à la main). Le retour réaffiche via le
  serveur, donc le bloc correspond toujours à ce qui sera publié.
- Le collage est inséré en texte brut : le vocabulaire de l’éditeur est restreint,
  et un balisage inconnu serait aplati à l’enregistrement de toute façon.
- Un compteur de caractères et de mots figure dans la barre d’outils ; chaque
  onglet de langue indique si sa traduction est `Traduit`, `Incomplet` ou `Vide`.

Au-dessus de l’éditeur, chaque langue est un onglet avec son **état** : `Traduit`
(point plein), `Incomplet` (demi-point) ou `Vide` (point creux). Une ligne de
traduction peut exister sans rien dire, donc l’état est calculé depuis le titre et
le corps, et le même marqueur sert dans la liste des contenus.

## Thèmes et teintes

Six thèmes de front-office sont livrés par défaut, sélectionnables depuis
**Design → Thèmes** (`/admin/themes`) ou **Réglages → Apparence** :

| Thème | Schéma par défaut | Structure |
| --- | --- | --- |
| Aurora | Clair | Le défaut : fond blanc, grille de filets, rythme régulier. |
| Editorial | Clair | Texte long : colonne étroite, filets plus épais, lettrine. |
| Studio | Clair | Inspiré de SuperPrint : grande typo d’affichage, grilles bento, bandeau de métadonnées teinté, chrome collant. |
| Fortress | Clair | Le style maison : héros centré, tableau numéroté à filets, bandeau de pied inversé. |
| Photo | **Sombre** | Galerie d’abord : photographies pleine page, légendes en mono, presque aucun chrome. |
| Slate | **Sombre** | Monochrome et silencieux : lignes plates, filets fins, aucune couverture. |

Chaque thème est dessiné à partir de jetons, donc il s’affiche correctement dans
les **deux** schémas. Un thème déclare son schéma dans son `theme.json`
(`"scheme": "dark"`) ; c’est ce schéma qu’utilise le site public, et les cadres de
démonstration ajoutent un sélecteur clair/sombre
(`/demo/{theme}?scheme=light|dark`) pour vérifier l’autre côté sans changer le
site. La page d’accueil reste toujours en schéma clair.

La **teinte** est la seule couleur du site : `azure` (`#0a66ff`), `ink`
(monochrome), `emerald` ou `violet`. Elle s’applique en classe sur `<body>`
(`tint-azure` …), donc rien n’est en ligne et la CSP stricte tient toujours ; la
même classe colore le panneau d’administration. Les thèmes restent en noir et
blanc — ils ne possèdent que la mise en page et le rythme.

Les thèmes vivent dans `app/themes/{name}` avec un `theme.json` et un
`theme.css`. `theme.json` peut déclarer `"scheme": "dark"` pour un thème sombre ;
omettez-le pour le clair. `theme.css` peut définir des jetons et surcharger
n’importe quel sélecteur ; les gabarits peuvent être surchargés en ajoutant
`views/{template}.php` dans le dossier du thème. Le guide complet d’écriture est
[docs/THEMES.md](docs/THEMES.md), et le catalogue public est servi sur `/themes`.

### Icônes

La marque est en noir et blanc uniquement — l’accent appartient à la page, pas à
l’onglet. `assets/` porte tous les formats qu’un navigateur ou un système
demande : `favicon.svg`, `favicon.ico` (16/32/48), `favicon-32.png`,
`apple-touch-icon.png` (180×180), `icon-192.png`, `icon-512.png` et
`site.webmanifest`. Chaque gabarit inclut `app/views/_icons.php` ; `/favicon.ico`
redirige vers `assets/favicon.ico` pour les clients qui interrogent la racine.

## Démo du panneau

`/demo-admin` est le vrai panneau d’administration, servi sur une base SQLite
jetable remplie de contenu fictif. Il existe pour que la page d’accueil puisse
dire « regardez le panneau » au lieu d’afficher une capture d’écran.

- Mêmes routes, contrôleurs et gabarits que `/admin` — seuls le préfixe de chemin
  et la base de données diffèrent.
- `GET`/`HEAD` seulement : toute autre méthode répond `405` avant le routage.
- La connexion est ouverte avec `PRAGMA query_only = ON`, donc même un défaut
  dans un chemin d’affichage ne peut pas écrire.
- La base vit dans `storage/cache/demo/`, est reconstruite quand la version du CMS
  change, et n’est jamais lue par une autre route.
- Limitée en débit par IP, indexée en `noindex`, et affiche toujours un bandeau
  disant que les données sont fictives.
- Les fichiers d’exemple de la médiathèque de démonstration sont servis depuis
  `/demo-media/{id}/{name}` (les sept fichiers de `assets/demo/`), jamais depuis
  les téléversements du site.
- L’aperçu de l’éditeur est le seul POST accepté dans la démo : il rend du
  Markdown en HTML et ne touche à rien. Toute autre écriture répond `405`, et le
  panneau le dit quand vous pressez un bouton.
- Désactivez-la avec `'admin_demo' => false` dans le bloc `security` de
  `storage/config.php` ; la page d’accueil perd alors son bouton « Ouvrir la
  démo » et `/demo-admin` répond `404`.

## Pages publiques

Le site d’accueil fait partie du CMS, ce n’est pas une compilation séparée :

| Route | Ce que c’est |
| --- | --- |
| `/` `/fr` `/en` `/es` `/de` | Page d’accueil, une par langue |
| `/download` | Page de téléchargement : version en cours, prérequis, empreinte, historique |
| `/download/{file}` | L’archive elle-même, construite depuis l’installation en cours |
| `/themes` | Catalogue des six thèmes livrés |
| `/extensions` | Catalogue des extensions livrées et liste des hooks |
| `/documentation` | Les Markdown de docs/, rendus ; une page par chapitre sur `/documentation/{slug}` |
| `/demo-admin` | Démonstration du panneau en lecture seule |
| `/demo/{theme}` | Aperçu de thème en direct, cadré par la page d’accueil |

`/extensions` et `/documentation` portent volontairement ces noms : le serveur web
refuse `/plugins/` et `/docs/` en bloc (ce sont des dossiers privés), donc une
page publique ne peut jamais y vivre.

**Fortress se télécharge uniquement.** Rien dans le site public ne propose de
publier du contenu, de s’inscrire ou de connecter un compte : vous téléchargez
l’archive, vous l’installez sur votre serveur, et cette installation est la vôtre.
Les thèmes et les extensions sont la surface commerciale — conçus et vendus par
2.13, puis installés par vous.

## Extensions

Deux exemples sont inclus et désactivés par défaut :

- `seo-pro` — métadonnées sociales, image de partage par défaut, JSON-LD
  d’organisation en option, et une page de réglages dans l’administration.
- `contact-form` — formulaire de contact protégé contre le CSRF et limité en
  débit, avec une boîte de réception en base dans le panneau.

Activez-les dans **Administration → Extensions**, où une carte indique d’un coup
d’œil si une extension est **Active** (pastille d’accent et filet) ou **Inactive**.

### Installer une extension

Même écran, carte du haut : déposez un ZIP et pressez **Installer**. L’archive
contient un dossier avec `plugin.json` et son fichier d’entrée — la disposition du
dossier qu’elle devient. L’installeur :

- n’accepte que `.zip`, 10 Mo maximum, et le lit avec le lecteur embarqué (pas
  besoin de `ext-zip`) ;
- refuse les chemins absolus, `..`, les antislashs, les extensions refusées
  (`.phtml`, `.phar`, `.htaccess`…) et les archives au nombre d’entrées trop
  élevé ou à la taille décompressée absurde ;
- exige un manifeste valide — `name`, `version`, `entry`, `class`, `title`, le
  fichier d’entrée présent dans l’archive, les contraintes PHP et CMS satisfaites ;
- **n’écrase jamais** une extension existante, et installe la nouvelle
  **désactivée** : le code est sur le disque, rien n’est chargé avant votre clic
  sur Activer ;
- écrit une entrée d’audit `plugin.installed` avec la version et le nombre de
  fichiers.

Une extension est du code PHP qui s’exécute avec tous les privilèges du CMS.
L’installeur est une barrière, pas un bac à sable : n’installez que des archives
que vous avez écrites ou lues. Désactivez la fonction avec `'plugin_upload' =>
false` dans le bloc `security` de `storage/config.php` ; le panneau explique alors
comment installer depuis le disque.

Lisez le contrat complet dans [docs/PLUGIN-API.md](docs/PLUGIN-API.md).

```php
public function register(PluginApi $api): void
{
    $api->addFilter('content.render', fn (string $html) => $html . '<footer>…</footer>');
    $api->adminMenu('Settings', 'settings', fn (Request $r) => Response::html('…'));
}
```

Les extensions sont du code PHP de confiance, pas isolé. Relisez la source avant
de les activer.

## API REST

Créez une clé à portée limitée dans **Administration → Clés d’API**, puis :

```bash
curl -H "Authorization: Bearer fortress_..." \
  https://example.com/api/v1/content?status=published
```

Points d’entrée : contenu (liste/lecture/création/mise à jour/suppression),
médias (liste/téléversement/suppression), extensions et langues, plus un contrôle
de santé public. Voir [docs/REST-API.md](docs/REST-API.md).

## Moteur d’IA

Le moteur est **éteint après l’installation**. Allumez-le dans **Réglages → IA** :

1. Collez une clé pour OpenAI, Anthropic (Claude), DeepSeek, OpenRouter ou
   Mistral.
2. Choisissez un modèle (un défaut raisonnable est prérempli) et lancez **Tester
   le fournisseur**.
3. Choisissez le mode d’automatisation — `manual` (défaut), `assist` ou `auto`.

Utilisez ensuite le **studio IA** pour transformer un brief en brouillon, ou
l’onglet **IA** de l’éditeur de contenu pour améliorer, étendre, structurer,
extraire, optimiser ou traduire l’article que vous écrivez. Chaque brouillon
généré est marqué `ai_generated` et reste un brouillon jusqu’à sa publication.

Le pilote automatique est plafonné par `ai_max_per_day` et
`ai_autopilot_per_run`, consomme chaque sujet en file une seule fois, et se
déclenche par le point d’entrée `/cron/ai` protégé par jeton.

Référence complète : [docs/AI.md](docs/AI.md).

## Transparence IA

Fortress est le premier CMS qui traite la question « ceci a-t-il été écrit par une
machine ? » comme une donnée structurée et non comme une note de bas de page :

| Où | Ce qui est publié |
| --- | --- |
| Page d’article | Pastille `✦ Assisté par IA` dans les métadonnées, plus une note de divulgation en mode `full` |
| Pied de page | *« Contenus assistés par IA sur ce site : 1 sur 6 éléments publiés »* — ou une mention franche « aucun contenu IA » |
| `/ai` | Page de divulgation générée : décomptes, part, état du moteur et registre élément par élément |
| JSON-LD | `additionalProperty: ai-assisted` + `usageInfo` pointant vers `/ai` |
| `llms.txt` | `(Assisté par IA)` à côté du lien, et une ligne de divulgation explicite |
| `/llms/{slug}.md` | `- Origine : brouillon assisté par IA…` et `- Divulgation IA :` |

Deux réglages la pilotent : **Divulgation IA** (`off` / `badge` / `full`, à
l’échelle du site) et, par élément, deux interrupteurs dans l’onglet **IA** de
l’éditeur — *Brouillon IA* et *Afficher la marque ✦ sur l’article*. Toute action
IA dans l’éditeur active les deux automatiquement. Le second interrupteur relève
de la présentation : masquer la pastille sur un article ne la retire jamais du
registre `/ai`, donc la divulgation ne peut pas être éteinte par la mise en page.

## Consentement RGPD

Le consentement est servi par le site et autonome :

- **Bannière** avec *Tout accepter*, *Essentiels seulement* et *Personnaliser*
  (interrupteurs par catégorie). Les deux boutons principaux sont de vrais envois
  de formulaire, donc le consentement fonctionne sans JavaScript ;
  `assets/consent.js` l’améliore en appel `fetch` et en `<dialog>` natif.
- **Cookie signé** (`fortress_consent`, HttpOnly, SameSite=Lax, 180 jours) — signé
  en HMAC avec la clé de l’application, illisible et non falsifiable depuis le
  navigateur, et invalidé automatiquement quand vous incrémentez la version de la
  politique.
- **Preuve de consentement** dans `consent_log` : horodatage, version de la
  politique, catégories, action, IP pseudonymisée (HMAC) et agent utilisateur. La
  carte d’administration affiche les décisions enregistrées, tout-accepter vs
  essentiels-seulement, et la dernière décision.
- **Barrière de scripts pour les extensions** — émettez
  `<script type="text/plain" data-consent="analytics">…</script>` et le script ne
  s’exécute qu’une fois la catégorie accordée. En PHP :
  `window.FortressConsent.allows('analytics')` pour les contrôles à l’exécution.

Configurez-la dans **Réglages → Confidentialité et consentement** :
activation/désactivation, version de la politique, slug de la page de
confidentialité, et les catégories proposées.

## Point de téléchargement

L’installation que vous exploitez peut se mettre en paquet elle-même :

```text
/download                        → la page de téléchargement (version, prérequis, historique)
/download/fortress-cms-1.6.0.zip → l’archive elle-même (pièce jointe) ; les autres noms → 404
```

L’archive est construite à la demande par `Core\Release` (un écrivain ZIP écrit à
la main, sans `ext-zip`), mise en cache dans `storage/cache/release/`,
reconstruite dès qu’un fichier source change, et **ne contient jamais d’état
d’exécution** : `storage/` n’apporte que son `.htaccess` et les dossiers de
travail vides. Le téléchargement est limité à 20 requêtes par heure et par IP.
`GET /download` ne sert jamais le fichier : c’est une page, donc un robot qui
l’indexe ne télécharge pas 1,2 Mo.

## Export statique de la page d’accueil

La page d’accueil peut aussi se livrer sans PHP du tout — utile quand le CMS vit
sur un hôte et la page marketing sur un autre, ou quand un hébergement mutualisé
n’a pas de PHP. Une commande rend chaque langue et écrit un dossier prêt à
téléverser :

```bash
php tools/export-landing.php --domain=https://app.zigmoon.com --base=/Fortress
```

Elle produit `dist/landing-web/` : `index.html` en français à la racine, `en/`,
`es/` et `de/`, les ressources (CSS, JS, polices auto-hébergées), le `theme.css`
actif, l’archive que visent les boutons de téléchargement, un `404.html`, un
`.htaccess` Apache et un `README-DEPLOIEMENT.md` en français avec les étapes de
téléversement. Tous les liens sont relatifs, donc le dossier fonctionne à la
racine d’un domaine comme dans un sous-dossier, et il s’ouvre directement depuis
le disque.

Les démonstrations de thème survivent au voyage : `/demo/{theme}` est pré-rendu
dans `demo/{theme}-{locale}-{scheme}.html` (6 thèmes × 4 langues × clair/sombre),
et `showcase.js` cadre ces fichiers quand la coquille porte `data-demo-static`.
Tout le reste est adapté au passage : la navigation et le pied de page renvoient
vers des sections de la page au lieu des routes du CMS, la bannière de
consentement et les liens d’administration sont retirés, et `/download` devient le
fichier d’archive à côté de la page. Le CMS lui-même est intact — `dist/` est une
sortie de compilation, ignorée par git.

## llms.txt

Fortress CMS publie une vue lisible par les machines du site, régénérée à chaque
requête depuis le contenu publié uniquement :

```text
/llms.txt                     index des pages et des articles (langue par défaut)
/llms-full.txt                corpus Markdown complet
/llms/{en|fr|es|de}.txt       index par langue
/llms/{slug}.md               un article en Markdown, dans sa langue
```

Les pages d’article annoncent leur jumeau Markdown avec
`<link rel="alternate" type="text/markdown">`, et `robots.txt` oriente les robots
vers l’index. Désactivez toute cette surface dans **Réglages → LLMs.txt** si vous
préférez ne pas la publier.

## Studio live

Activez **Réglages → Live**, puis ouvrez l’onglet **Live** d’un article (ou
`/admin/live`). L’enregistreur capture la vidéo ou l’audio dans le navigateur, la
téléverse par tranches de 4 secondes vers `storage/live/` (hors racine web) et la
diffuse en retour via PHP avec le support de `Range`.

- Fonctionne en HTTPS ou sur `localhost` — MediaRecorder exige un contexte sûr.
- Plafonds : `live_max_minutes` (30) et `live_max_mb` (320), appliqués côté
  serveur. Au débit de l’encodeur (1,2 Mbit/s + 128 kbit/s), une minute de vidéo
  pèse ~10 Mo, donc les deux valeurs par défaut se correspondent (~300 Mo pour
  30 min) ; le panneau prévient quand ce n’est pas le cas.
- Les prises en brouillon restent privées ; les prises publiées apparaissent sur
  `/live` et dans l’article lié.

Référence complète : [docs/LIVE.md](docs/LIVE.md).

## Démo locale

```bash
php -S 127.0.0.1:8099 -t . tests/router.php
```

Ouvrez <http://127.0.0.1:8099>. L’installeur s’exécute à la première requête ;
gardez `127.0.0.1` (pas une IP du réseau local) pour que le studio live puisse
accéder à la caméra.

Le dossier est **à la fois la source et l’installation locale** : `storage/`
contient `config.php`, `install.lock` et `app.db`, tous ignorés par Git. Un
`git status` reste donc propre après une session de travail.

### Revenir à une installation neuve

Supprimez l’état d’exécution et rechargez le site — l’installeur repart :

```bash
rm -f storage/config.php storage/install.lock storage/app.db
rm -rf storage/uploads/* storage/live/* storage/sessions/* storage/logs/*
```

`storage/` est le seul dossier qui porte un état ; tout le reste peut être
remplacé en téléversant à nouveau l’archive.

## Vérifications de développement

```bash
# Contrôle de syntaxe de chaque fichier PHP
find . -name '*.php' -print0 | xargs -0 -n1 php -l

# Service local avec le routeur embarqué
php -S 127.0.0.1:8099 -t . tests/router.php
```

Le routeur embarqué bloque `app/`, `storage/`, `plugins/`, `docs/`, `tests/` et
les extensions sensibles, et envoie les chemins inconnus à `index.php` — le même
comportement que les règles Apache.

Pour couvrir les trois moteurs, vérifiez ce que PHP expose avant de tester :

```bash
php -r 'echo implode(", ", PDO::getAvailableDrivers()), PHP_EOL;'
# sqlite, mysql  →  installez php-pgsql puis relancez pour tester PostgreSQL
```

Le schéma PostgreSQL doit rester vérifiable sans serveur lancé : relisez le DDL
produit par `Migrator` dans [app/Core/Migrator.php](app/Core/Migrator.php), la
branche `'pgsql'` y est explicite (`SERIAL`, `VARCHAR` pour les empreintes,
`SMALLINT` pour les booléens).

## Langage de design

L’interface est un système de style suisse, pas un thème posé sur un framework :

- **Fond** — blanc `#fff` et gris doux `#f6f7f9` (administration), encre
  `#0b0d10` pour le texte, un seul accent : le bleu technique `#0a66c2` pour les
  liens, l’état actif et l’action de téléchargement.
- **Grille** — modules carrés (`border-radius: 2px`) séparés par des filets d’un
  pixel ; les en-têtes de page portent un filet d’encre de 2 px. Aucun dégradé sur
  le contenu, aucun verre, aucun halo.
- **Typographie** — Space Grotesk pour l’affichage, Inter pour le texte, JetBrains
  Mono pour les libellés, les nombres et les identifiants. Les libellés sont en
  mono capitales très espacé ; le corps de texte reste court.
- **Du visuel plutôt que du texte** — la page d’accueil porte une marque
  isométrique en 3D, une carte de téléchargement en direct et trois maquettes CSS
  au lieu de paragraphes.
- **Mouvement** — transitions de couleur de 150 ms, un rotateur de titres dans le
  héros, et un vrai **cube 3D** (canvas, projection perspective, éclairage par
  face, rotation au pointeur et au glisser) qui remplace la marque plate dès qu’il
  peut être rendu. `prefers-reduced-motion` gèle tout.
- **Barres de défilement** — fines, arrondies et teintées au survol, sur le site
  public, dans l’installeur et dans chaque panneau, tableau et boîte de dialogue
  de l’administration.
- **Polices** — auto-hébergées dans `assets/fonts/` (Space Grotesk, Inter, JetBrains
  Mono, 199 Ko au total), déclarées dans `assets/fonts.css`. Pas de Google Fonts,
  pas de CDN.

Les jetons de design vivent en tête de `assets/site.css` (public),
`assets/admin.css` (administration), `assets/landing.css` (page d’accueil) et
`assets/setup.css` (installeur). Changez `--accent` dans les quatre fichiers pour
rebrander.

## Documentation

Les mêmes fichiers que dans l’archive ; le lecteur public est `/documentation`
(une page par chapitre sur `/documentation/{slug}`).

- [Déploiement](docs/DEPLOYMENT.md) — installation pas à pas, Apache, Nginx
- [Thèmes](docs/THEMES.md) — structure d’un thème, jetons, teintes, surcharges
- [Médiathèque](docs/MEDIA.md) — types acceptés, 10 Mo / 50 Mo, diffusion
- [Modèle de sécurité](docs/SECURITY.md)
- [API d’extensions](docs/PLUGIN-API.md)
- [API REST](docs/REST-API.md)
- [Moteur d’IA](docs/AI.md)
- [Studio live](docs/LIVE.md)

## Surfaces de conformité

| Route | Rôle |
| --- | --- |
| `POST /consent` | Point d’entrée du consentement (formulaire ou JSON), renvoie les catégories accordées |
| `GET /ai` | Page de transparence IA générée (404 quand la divulgation est éteinte) |
| `GET /security.txt` | Contact sécurité + politique de divulgation |
| `GET /llms.txt` | Index de contenu lisible par les machines |

## Notes

- Le nom du site, l’accroche, les langues, le thème, le mode de page d’accueil, la
  limite de téléversement, la limite de débit de l’API et les interrupteurs de
  sécurité se règlent depuis les réglages de l’administration.
- Les options avancées (proxys de confiance, nom du cookie de session, application
  de HTTPS au niveau de la configuration) vivent dans `storage/config.php`.
- Il n’y a pas de réinitialisation de mot de passe par courriel, par conception.
  Gardez une copie de `storage/config.php` et de la base ; le mot de passe
  administrateur peut être changé avec un script en ligne de commande si
  nécessaire.
- Licence : voir [LICENSE](LICENSE).
- Éditeur : **Fortress CMS est publié par 2.13 · zigmoon.** Le crédit apparaît dans
  le pied de page public (`footer.publisher` dans `app/lang/*.php`), dans chaque
  manifeste de thème et d’extension ; le déploiement de référence est
  `https://app.zigmoon.com/Fortress`.

## Licence

**Fortress CMS est un logiciel propriétaire, publié en source visible.** Le code
est public pour que chacun puisse l’auditer avant de l’installer, pas pour être
redistribué. Le texte complet et opposable est dans [LICENSE](LICENSE).

Ce que vous pouvez faire, sans rien demander ni payer :

- lire, auditer et compiler le code source ;
- installer et exécuter le logiciel sur autant de serveurs que vous voulez, y
  compris pour un usage commercial ;
- modifier le code pour votre usage interne ;
- écrire et publier vos propres thèmes et extensions.

Ce qui demande une autorisation écrite préalable :

- redistribuer le code, en tout ou en partie (miroir, archive, CDN, paquet) ;
- revendre, louer ou sous-licencier le logiciel ;
- l’exploiter comme service hébergé pour des tiers ;
- distribuer une version modifiée ;
- retirer les mentions de copyright et de paternité.

Thèmes et extensions commerciaux, distribution en marque blanche, support :
<https://2points13.fr/>.

Le logiciel est fourni « en l’état », sans garantie d’aucune sorte. Voir
[LICENSE](LICENSE) pour les termes exacts.

---

<p align="center">
  <sub>Fortress CMS 1.6.0 — conçu et développé en France par 2.13 · zigmoon.</sub>
</p>
