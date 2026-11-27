# Architecture technique de Frames & Cores

> Ce document décrit l'architecture complète du site **Frames & Cores**, le rôle et la justification de chaque fonction, les mécanismes de sécurité et de concurrence SQL, la conception de la base de données, ainsi que les réponses détaillées aux questions techniques de soutenance.

---

## 1. Vue d'ensemble et choix techniques

**Frames & Cores** est une application web e-commerce de vente de matériel informatique développée en **PHP natif sans framework** sur pile **WAMP (Apache + MySQL + PHP 8.0+)**.

| Couche | Technologie | Rôle dans le projet |
|---|---|---|
| **Serveur / Métier** | PHP 8.0–8.4 (`PDO_MySQL`, `mbstring`) | Rendu HTML côté serveur, validation métier, transactions SQL, endpoints JSON/AJAX, inférence de modération IA. |
| **Base de données** | MySQL 8.4 (`InnoDB`, `utf8mb4`) | Persistance du catalogue, comptes clients, réservations temporaires, commandes, tchat, avis/likes et questions imbriquées. |
| **Client / UI** | HTML5, CSS3, JavaScript, jQuery 3.7 | Validation instantanée des formulaires, requêtes AJAX sans rechargement, compte à rebours panier, tchat en direct, rendu dynamique des avis et questions. |
| **Modération IA (hors-ligne)** | Python 3, `scikit-learn`, `scipy`, `pandas` | Entraînement hors-ligne d'un classifieur linéaire **Perceptron** avec vectorisation **TF-IDF**, exporté vers JSON pour une exécution temps réel en PHP. |

### Pourquoi développer sans framework ?
- Maîtrise directe de chaque couche : cycle HTTP (`GET`/`POST`), gestion manuelle des sessions PHP, construction des requêtes SQL préparées avec PDO, gestion explicite des transactions et des jetons CSRF.
- Aucune dépendance lourde côté serveur : le projet se déploie en copiant les fichiers dans `www/` et en important le script SQL.

---

## 2. Arborescence complète du projet

```text
frames-and-cores-vente-de-pc/
|-- index.php                         Catalogue d'accueil (trié par meilleure note moyenne)
|-- article.php                       Fiche produit, ajout au panier, synthèse notes, avis et Q&R
|-- panier.php                        Panier basé sur MySQL + compte à rebours temps réel + annulation
|-- acheter.php                       Confirmation et validation transactionnelle de commande
|-- historique.php                    Historique des commandes du client connecté
|-- compte.php                        Espace personnel du client connecté
|-- connexion.php                     Page de connexion (validation JS + AJAX)
|-- nouveau.php                       Page d'inscription (validation JS + vérification e-mail AJAX)
|-- contact.html                      Page statique de présentation et contact
|-- ARCHITECTURE.md                   Documentation technique complète (ce document)
|-- readme.md                         Présentation et guide d'installation rapide
|
|-- assets/
|   |-- css/style.css                 Feuille de style globale (catalogue, formulaires, tchat, TP8)
|   |-- images/                       Photos des produits et avatar
|   `-- js/
|       |-- main.js                   Script commun (actuellement vide)
|       |-- panier.js                 Compte à rebours dynamique des réservations
|       |-- inscription.js            Validation temps réel, vérif e-mail AJAX, envoi formulaire
|       |-- connexion.js              Validation et connexion asynchrone AJAX
|       |-- chat.js                   Polling (2,5 s) et envoi AJAX du tchat flottant
|       `-- article_community.js      Rendu et interactions AJAX TP8 (notes, avis, likes, Q&R, recherche)
|
|-- includes/
|   |-- data/
|   |   `-- model_weights.json        Biais et poids TF-IDF/Perceptron exportés depuis Python
|   |-- filter/
|   |   |-- data/sampled_train/       Corpus annoté (hate / noHate) pour l'entraînement
|   |   `-- model/train_filter.py     Script Python d'entraînement et d'export des poids
|   `-- php/
|       |-- bd.php                    Connexion PDO singleton vers MySQL (fuseau UTC)
|       |-- csrf.php                  Génération et vérification des jetons CSRF (file FIFO de 2)
|       |-- reservation.php           Gestion transactionnelle des réservations et libération du stock
|       |-- verifier_email.php        API AJAX vérifiant l'unicité d'une adresse e-mail
|       |-- check_email.php           Alias incluant verifier_email.php
|       |-- submit_connexion.php      Traitement hybride (AJAX / POST classique) de la connexion
|       |-- submit_formulaire.php     Traitement hybride (AJAX / POST classique) de l'inscription
|       |-- disconnect.php            Déconnexion sécurisée (POST + CSRF + destruction session)
|       |-- chat_widget.php           Template HTML de la bulle flottante du tchat
|       |-- chat_config.php           Configuration de rétention (10 min) et purge SQL
|       |-- chat_filter.php           Inférence O(m) du Perceptron en PHP
|       |-- chat_send.php             Envoi AJAX tchat + filtrage IA + insertion SQL
|       |-- chat_fetch.php            Récupération AJAX des messages actifs du tchat
|       |-- article_community.php     Helpers TP8 (modération, stats notes, likes, arbre Q&R, gardes API)
|       |-- api_commentaires.php      API AJAX TP8 : lecture, ajout (acheteurs), like atomique, suppression
|       `-- api_questions.php         API AJAX TP8 : lecture/recherche/filtre, ajout question/réponse, suppression
|
`-- database/
    |-- computer_database.sql         Schéma complet de la base + données initiales des 16 PC
    `-- add_tp8_tables.sql            Script de migration incrémentale pour les 3 tables TP8
```

---

## 3. Flux applicatifs de bout en bout

### 3.1 Parcours d'achat, réservation et stock

```mermaid
flowchart TD
    Idx["index.php (Catalogue trié par note)"] -->|POST id_art + csrf_token| Art["article.php (Fiche produit)"]
    Art -->|GET/POST sans connexion| Conn["connexion.php"]
    Art -->|POST action=add_to_cart + quantite| Res["reserveArticle() dans transaction"]
    Res -->|SELECT ... FOR UPDATE + décrément stock| DB[(MySQL)]
    Res -->|Redirection| Pan["panier.php"]
    Pan -->|Compte à rebours expiré| JS["panier.js recharge la page"]
    JS --> Cleanup["cleanupExpiredReservations() rend le stock"]
    Pan -->|GET| Ach["acheter.php (Confirmation)"]
    Ach -->|POST + csrf_token| Tx["Transaction : FOR UPDATE + INSERT Commandes + statut confirmee"]
    Tx --> Hist["historique.php"]
```

### 3.2 Flux TP8 : Avis vérifiés, Notes et Questions/Réponses imbriquées

```mermaid
flowchart TD
    Page["article.php"] -->|Rendu initial| JSON["Script JSON embarqué #community-initial-data"]
    JSON -->|Parse au chargement| JS["assets/js/article_community.js"]
    JS -->|Action Commentaire / Like / Suppr| ApiC["includes/php/api_commentaires.php"]
    JS -->|Action Question / Réponse / Recherche / Suppr| ApiQ["includes/php/api_questions.php"]

    ApiC --> Guard["requireAuthenticatedPostClient() : POST + Session + CSRF"]
    ApiQ --> Guard

    ApiC -->|add| Buyer{"Achat dans Commandes ?"}
    Buyer -->|Non| Err403["HTTP 403 refusé"]
    Buyer -->|Oui| Mod["validateAndModerateText() : anti-JS + IA Perceptron"]

    ApiQ -->|add| Mod
    Mod -->|Refusé| Err400["HTTP 400 message rejeté"]
    Mod -->|Accepté| DB[(MySQL : commentaires / questions)]
```

---

## 4. Architecture de la base de données et justification des choix

### 4.1 Modèle Entité-Association

```mermaid
erDiagram
    user ||--o{ reservations : "réserve"
    articles ||--o{ reservations : "est réservé dans"
    user ||--o{ Commandes : "passe"
    articles ||--o{ Commandes : "est commandé dans"
    user ||--o{ chat_messages : "écrit"
    user ||--o{ commentaires : "publie"
    articles ||--o{ commentaires : "reçoit"
    commentaires ||--o{ commentaire_likes : "reçoit"
    user ||--o{ commentaire_likes : "like"
    user ||--o{ questions : "pose / répond"
    articles ||--o{ questions : "concerne"
    questions ||--o{ questions : "id_parent (réponses imbriquées)"
```

### 4.2 Détail de chaque table

1. **`articles`** : catalogue des produits.
   - `id_art` (`INT PK AUTO_INCREMENT`), `nom` (`VARCHAR(150)`), `quantite` (`INT`, stock disponible en temps réel), `prix` (`FLOAT`), `url_photo` (`VARCHAR(255)`), `description` (`TEXT`).
2. **`user`** : comptes clients.
   - `id_user` (`INT UNSIGNED PK AUTO_INCREMENT`), `nom`, `prenom`, `adr`, `num`, `mail` (`VARCHAR(254) UNIQUE`), `mdp` (`VARCHAR(255)` contenant le hash `bcrypt`).
3. **`reservations`** : panier persistant en base avec durée limitée.
   - `id_reservation` (`INT PK`), `id_client` (`FK -> user`), `id_art` (`FK -> articles`), `quantite`, `date_reservation` (`DATETIME` UTC), `date_expiration` (`DATETIME` UTC), `statut` (`ENUM('active','confirmee','expiree','annulee')`).
   - Index composites sur `(id_art, statut)`, `(id_client, statut)` et `(date_expiration, statut)` pour accélérer le nettoyage et les verrouillages.
4. **`Commandes`** : lignes de commandes validées.
   - `id_commande` (`INT PK`), `id_art` (`FK -> articles`), `id_client` (`FK -> user`), `quantite`, `envoi` (`BOOLEAN DEFAULT FALSE`).
5. **`chat_messages`** : messages éphémères du tchat général.
   - `id_message` (`INT UNSIGNED PK`), `id_user` (`FK -> user ON DELETE CASCADE`), `message` (`VARCHAR(256)`), `date_envoi` (`DATETIME DEFAULT CURRENT_TIMESTAMP`).
6. **`commentaires`** *(TP8)* : avis notés de 1 à 5 étoiles.
   - `id_commentaire` (`INT UNSIGNED PK`), `id_art` (`FK -> articles ON DELETE CASCADE`), `id_user` (`FK -> user ON DELETE CASCADE`), `note` (`TINYINT UNSIGNED` + `CHECK (note BETWEEN 1 AND 5)`), `titre` (`VARCHAR(150) NULL`), `commentaire` (`TEXT`), `date_soumission` (`DATETIME DEFAULT CURRENT_TIMESTAMP`).
7. **`commentaire_likes`** *(TP8)* : votes d'utilité sur les commentaires.
   - `id_like` (`INT UNSIGNED PK`), `id_commentaire` (`FK -> commentaires ON DELETE CASCADE`), `id_user` (`FK -> user ON DELETE CASCADE`), `date_like` (`DATETIME DEFAULT CURRENT_TIMESTAMP`).
   - Contrainte **`UNIQUE KEY (id_commentaire, id_user)`** : garantit au niveau SQL qu'un utilisateur ne peut liker un même commentaire qu'une seule fois.
8. **`questions`** *(TP8)* : questions et réponses imbriquées.
   - `id_question` (`INT UNSIGNED PK`), `id_art` (`FK -> articles ON DELETE CASCADE`), `id_user` (`FK -> user ON DELETE CASCADE`), `id_parent` (`INT UNSIGNED NULL`, **`FK -> questions(id_question) ON DELETE CASCADE`**), `contenu` (`TEXT`), `date_soumission` (`DATETIME DEFAULT CURRENT_TIMESTAMP`).

### 4.3 Pourquoi avoir choisi cette architecture de base de données ?

- **Pourquoi le moteur `InnoDB` (et pas MyISAM) ?**
  Seul `InnoDB` supporte les **transactions ACID** (`BEGIN`, `COMMIT`, `ROLLBACK`), les **verrous au niveau ligne** (`SELECT ... FOR UPDATE`) et les **clés étrangères** (`FOREIGN KEY ... ON DELETE CASCADE`). Sans InnoDB, le système de réservation de stock et la suppression en cascade seraient impossibles ou non atomiques.
- **Pourquoi séparer `reservations` et `Commandes` (et ne pas tout mettre en `$_SESSION`) ?**
  - Une session PHP est privée à un seul utilisateur : deux clients ne peuvent pas lire le panier l'un de l'autre. Mettre les réservations en base permet de décrémenter `articles.quantite` en temps réel pour tout le monde, puis de rendre automatiquement le stock si le client abandonne son panier au bout de 15 minutes (ou 5 minutes pour les derniers exemplaires).
  - Séparer `reservations` et `Commandes` permet de garder un historique propre des achats réellement payés/confirmés, tout en conservant l'historique des paniers annulés ou expirés.
  - Cela rend aussi la contrainte TP8 « seul un acheteur peut commenter » triviale à vérifier : une simple requête `SELECT COUNT(*) FROM Commandes WHERE id_client = ? AND id_art = ?`.
- **Pourquoi une table dédiée `commentaire_likes` avec `UNIQUE(id_commentaire, id_user)` au lieu d'une colonne `nb_likes` sur `commentaires` ?**
  Une simple colonne compteur ne permettrait ni d'empêcher un client de liker 50 fois le même avis, ni de savoir si l'utilisateur connecté a déjà liké (pour colorer le bouton et autoriser le retrait du like). La contrainte `UNIQUE` fait respecter cette règle par le moteur MySQL lui-même.
- **Pourquoi une auto-référence `id_parent` sur la table `questions` ?**
  Modéliser les questions (`id_parent IS NULL`) et les réponses (`id_parent = id_question`) dans une même table (pattern *Adjacency List*) permet une imbrication sur un nombre illimité de niveaux (répondre à une question, puis répondre à une réponse, etc.) sans créer plusieurs tables (`reponses`, `sous_reponses`...). Grâce à `ON DELETE CASCADE`, supprimer une question supprime automatiquement toute sa branche de réponses.
- **Pourquoi le fuseau UTC dans MySQL (`SET time_zone = '+00:00'`) ?**
  Si PHP et MySQL utilisent des fuseaux différents (ou subissent le changement d'heure été/hiver), la comparaison entre une date calculée en PHP (`date_expiration`) et `NOW()` en MySQL peut décaler d'une ou deux heures et faire expirer les paniers immédiatement. Stocker et comparer en **UTC** garantit la cohérence, puis l'affichage convertit proprement en `Europe/Paris`.

---

## 5. Catalogue complet des fonctions du projet (et pourquoi elles existent)

### 5.1 Connexion BDD (`includes/php/bd.php`)
- **`getBD(): PDO`** : crée et retourne une connexion PDO configurée avec `ATTR_ERRMODE = ERRMODE_EXCEPTION` et `SET time_zone = '+00:00'`.
  - *Pourquoi une fonction dédiée avec variable `static` ?* Évite de dupliquer les identifiants dans 10 fichiers et évite d'ouvrir plusieurs connexions TCP vers MySQL pendant le traitement d'une même page (pattern Singleton intra-requête).

### 5.2 Protection CSRF (`includes/php/csrf.php`)
- **`csrfToken(): string`** : génère un jeton aléatoire de 64 caractères hexadécimaux (`random_bytes(32)`), l'ajoute à `$_SESSION['csrf_tokens']` et conserve au maximum les 2 derniers jetons (file FIFO).
- **`isValidCsrfToken(?string $token): bool`** : compare le jeton reçu avec les jetons en session via `hash_equals()`.
- **`requireValidCsrfToken(): void`** : stoppe immédiatement le script avec HTTP `403` si le jeton POST est absent ou invalide.
  - *Pourquoi ces 3 fonctions ?* Centraliser la sécurité CSRF évite d'oublier une vérification sur une route POST. La séparation entre `isValidCsrfToken` (booléen) et `requireValidCsrfToken` (arrêt HTTP 403 HTML) permet aux API JSON (`api_commentaires.php`, `submit_connexion.php`) de renvoyer une erreur structurée en JSON au lieu de texte brut.
  - *Point d'attention sur `article.php` :* comme la file ne garde que 2 jetons, `article.php` n'appelle `csrfToken()` **qu'une seule fois** et partage le même jeton entre le formulaire panier et les attributs `data-csrf-token` des appels AJAX TP8.

### 5.3 Réservations et stock (`includes/php/reservation.php`)
- **`cleanupExpiredReservations(PDO $bdd): int`** : ouvre une transaction si aucune n'est active, verrouille les réservations actives expirées (`date_expiration <= NOW() FOR UPDATE`), restitue leur quantité à `articles.quantite`, et passe leur statut à `'expiree'`.
  - *Pourquoi `if (!$bdd->inTransaction())` ?* Parce que cette fonction est appelée aussi bien seule (sur `index.php`, `panier.php`) qu'à l'intérieur d'une transaction déjà ouverte (dans `acheter.php`). Cela évite l'erreur PDO « There is already an active transaction ».
- **`reserveArticle(PDO $bdd, int $idClient, int $idArticle, int $quantity): int`** : verrouille la ligne article (`FOR UPDATE`), vérifie le stock, cumule ou crée la réservation active (durée 15 min, ou 5 min si le stock tombe à 0), et décrémente le stock.
- **`cancelClientReservations(PDO $bdd, int $idClient): void`** : verrouille toutes les réservations actives du client (`FOR UPDATE`), remet les quantités en stock, passe le statut à `'annulee'`.
- **`fetchActiveReservations(PDO $bdd, int $idClient): array`** : lecture simple (sans verrou) avec `INNER JOIN articles` pour afficher `panier.php` et vérifier le panier sur `acheter.php`.
- **`lockActiveReservations(PDO $bdd, int $idClient): array`** : lecture avec `FOR UPDATE` utilisée exclusivement dans la transaction de validation de commande (`acheter.php`) pour empêcher l'expiration ou la modification concurrente pendant la confirmation.

### 5.4 Authentification et Inscription (`includes/php/submit_connexion.php`, `submit_formulaire.php`, `verifier_email.php`)
- **`handleLoginError(...)` / `sendRegistrationError(...)`** : gère le mode **hybride** (répond en JSON si la requête vient d'AJAX, ou redirige avec `?error=...` si JavaScript est désactivé).
- **Pourquoi l'inscription et la connexion ont-elles une validation côté JS ET côté PHP ?**
  La validation JS (`inscription.js`, `connexion.js`) améliore l'expérience utilisateur (retour immédiat vert/rouge, vérification d'unicité d'e-mail via `verifier_email.php`), mais **ne constitue jamais une sécurité** car tout utilisateur peut envoyer une requête `POST` directe. Le PHP revalide donc systématiquement tous les champs, le format d'e-mail, la complexité du mot de passe et le CSRF.

### 5.5 Tchat et Modération IA (`includes/php/chat_config.php`, `chat_filter.php`)
- **`getChatMessageLifetimeMinutes(): int`** : retourne la durée de rétention des messages (10 min par défaut, surchargeable via `chat_config.json`) avec mise en cache `static`.
- **`purgeExpiredChatMessages(PDO $bdd): int`** : supprime les messages plus vieux que la durée de vie (`DELETE ... WHERE date_envoi < NOW() - INTERVAL :minutes MINUTE`).
- **`evaluateMessageSafety(string $message): array`** : charge `model_weights.json` (une seule fois en `static`), extrait les mots en minuscules, additionne leurs poids au biais ($b + \sum w_i$), et renvoie `['safe' => ($score >= 0.0), 'score' => ..., 'words_matched' => ...]`.
  - *Pourquoi calculer en PHP avec une table de hachage plutôt qu'appeler Python à chaque message ?* L'inférence se réduit à une addition de dictionnaire en complexité **$O(m)$** (où $m$ est le nombre de mots distincts du message), sans démarrer un processus Python ni charger `scikit-learn` sur le serveur web.

### 5.6 Communauté TP8 : Commentaires, Likes et Questions (`includes/php/article_community.php`, `api_commentaires.php`, `api_questions.php`, `article.php`)
- **`formatAuthorDisplayName(?string $prenom, ?string $nom): string`** : formate l'auteur en `"Prénom N."` avec `mb_convert_case` / `mb_substr` pour préserver l'anonymat partiel tout en gérant les accents.
- **`formatUtcDateTimeFr(string $utcDateTime): string`** : convertit une date `DATETIME` UTC de MySQL vers `Europe/Paris` (`"26/11/2026 à 14:30"`).
- **`sendJsonResponse(int $statusCode, array $payload): void`** : factorise l'envoi du code HTTP + JSON UTF-8 + `exit` pour éviter la duplication entre `api_commentaires.php` et `api_questions.php`.
- **`requireAuthenticatedPostClient(string $unauthMessage): int`** : factorise les 3 vérifications de sécurité obligatoires des API de mutation (`POST` uniquement -> 405, utilisateur connecté -> 401, jeton CSRF valide -> 403).
- **`containsUnsafeMarkupOrJs(string $text): bool`** : bloque les vecteurs actifs JS/HTML (`<script>`, `<iframe>`, `<svg>`, `javascript:`, `onload=`, `onerror=`...) sans bloquer les textes techniques légitimes comme `A<B`.
- **`validateAndModerateText(string $rawText, int $maxLength, bool $allowEmpty): array`** : pipeline unique de validation (trim, non-vide, longueur max, anti-JS, filtre IA Perceptron via `evaluateMessageSafety()`). Réutilisé pour le titre d'avis, le commentaire, la question et la réponse.
- **`hasUserPurchasedArticle(PDO $bdd, int $idUser, int $idArt): bool`** : interroge `Commandes` pour imposer la règle TP8 : seul un client ayant commandé le produit peut le commenter.
- **`articleExists(PDO $bdd, int $idArt): bool`** : évite les erreurs de clé étrangère (`500`) si quelqu'un forge un `id_art` inexistant dans une requête API.
- **`getArticleRatingStats(PDO $bdd, int $idArt): array`** : agrège en SQL (`GROUP BY note`) la moyenne arrondie, le total d'avis et le pourcentage de chaque palier de 5★ à 1★ pour les barres de répartition.
- **`getArticleComments(PDO $bdd, int $idArt, int $currentUserId, string $sort): array`** : récupère les avis avec le décompte des likes (`COUNT(l.id_like)`) et un booléen `liked_by_me` (`MAX(CASE WHEN ...)`), triés par date ou utilité selon une liste blanche stricte (`$sort === 'useful'`).
- **`getArticleQuestionsTree(...)` + `countQuestionDescendants(...)` + `questionThreadMatchesSearch(...)`** : charge les questions/réponses d'un produit en une seule requête SQL (évitant le problème N+1), reconstruit l'arborescence illimitée par références PHP (`$nodes[$parentId]['replies'][] = &$node`), trie les racines par date + `id_question` décroissants, puis filtre par statut et recherche textuelle sur l'ensemble du fil (question et réponses imbriquées).
- **Pourquoi `article.php` embarque les données initiales dans `<script id="community-initial-data" type="application/json">` ?** Pour que `article_community.js` soit le **seul moteur de rendu HTML** (pas de duplication PHP + JS) tout en évitant deux requêtes AJAX supplémentaires au chargement de la page.

---

## 6. Mécanismes critiques et fonctions natives à maîtriser

### 6.1 Pourquoi des transactions SQL (`beginTransaction`, `commit`, `rollBack`) ?
Une **transaction** regroupe plusieurs requêtes SQL en une unité **atomique** (tout réussit ou rien n'est enregistré) :
- Dans `article.php` (`reserveArticle`) : on doit **lire le stock**, **insérer/modifier la réservation** ET **diminuer `articles.quantite`**. Si une panne survient après le `INSERT` mais avant le `UPDATE`, le client aurait une réservation sans que le stock ait baissé. Le `rollBack()` dans le bloc `catch` annule tout pour garantir la cohérence des données.
- Dans `acheter.php` : la validation de commande insère une ligne par article dans `Commandes` puis passe les réservations à `'confirmee'`. Tout est validé ensemble au `commit()`, et `unset($_SESSION['panier'])` n'est exécuté qu'après le succès du `commit()`.

### 6.2 À quoi sert `SELECT ... FOR UPDATE` ?
`FOR UPDATE` pose un **verrou exclusif pessimiste** sur les lignes sélectionnées jusqu'à la fin de la transaction (`commit` ou `rollBack`).

**Scénario concret sans `FOR UPDATE` (survente / *race condition*) :**
1. Il reste **1 seul** PC en stock.
2. Client A et Client B cliquent sur « Ajouter au panier » à la même milliseconde.
3. Sans verrou, les deux lisent `quantite = 1` en même temps -> les deux pensent qu'il y a du stock -> les deux décrémentent -> le stock passe à `-1` (ou 2 clients achètent le même PC).

**Avec `SELECT ... FOR UPDATE` :**
1. Client A acquiert le verrou sur la ligne de l'article.
2. Client B tente `SELECT ... FOR UPDATE` sur la même ligne : **MySQL met Client B en attente**.
3. Client A réserve le dernier PC (`quantite` passe à `0`) et exécute `commit()`, libérant le verrou.
4. Client B reprend la main, lit la valeur **à jour** (`quantite = 0`) et reçoit l'erreur « Le stock disponible est insuffisant ».

### 6.3 Comment est géré le double-clic concurrent sur « Like » (`toggle_like`) ?
Dans `api_commentaires.php`, au lieu de faire `SELECT` puis `INSERT` (vulnérable à une *race condition* qui provoquerait une erreur `Duplicate entry` HTTP 500 sur la contrainte `UNIQUE`), le serveur exécute directement un `DELETE` atomique. Si `rowCount() === 0`, il exécute `INSERT IGNORE` : la contrainte `UNIQUE(id_commentaire, id_user)` absorbe toute concurrence sans jamais crasher, et le bouton JS est en plus désactivé (`disabled`) pendant la requête AJAX.

### 6.4 Lexique des fonctions natives clés

| Fonction native | Langage | Rôle et justification |
|---|---|---|
| `password_hash($mdp, PASSWORD_DEFAULT)` | PHP | Hache le mot de passe avec un sel aléatoire généré automatiquement (algorithme `bcrypt` adaptatif). Ne jamais stocker ni comparer un mot de passe en clair. |
| `password_verify($mdp, $hash)` | PHP | Vérifie un mot de passe contre son hash stocké en résistant aux attaques temporelles. |
| `session_regenerate_id(true)` | PHP | Remplace l'identifiant de session après connexion/inscription (`true` supprime l'ancien fichier de session) pour contrer le vol/fixation de session. |
| `random_bytes(32)` / `bin2hex()` | PHP | Génère des octets aléatoires cryptographiquement sûrs (CSPRNG) pour les jetons CSRF (contrairement à `rand()` ou `uniqid()`). |
| `hash_equals($a, $b)` | PHP | Compare deux chaînes en temps constant afin qu'un attaquant ne puisse pas deviner le jeton CSRF caractère par caractère par mesure du temps de réponse. |
| `htmlspecialchars($s, ENT_QUOTES, 'UTF-8')` | PHP | Échappe `<`, `>`, `&`, `"` et `'` en entités HTML. Empêche toute exécution de balise `<script>` injectée (protection **XSS** côté serveur). |
| `filter_var($v, FILTER_VALIDATE_INT/EMAIL)` | PHP | Valide strictement le type entier ou le format d'e-mail en retournant `false` si la donnée est invalide. |
| `mb_strlen` / `mb_stripos` / `mb_convert_case` | PHP | Équivalents **multi-octets UTF-8** de `strlen`, `stripos`, etc. Indispensables en français pour compter ou comparer correctement les caractères accentués (`é`, `à`, `ç`). |
| `json_encode(..., JSON_HEX_TAG \| ...)` | PHP | Convertit `<` et `>` en `\u003C` / `\u003E` pour empêcher qu'un texte contenant `</script>` ne ferme prématurément une balise `<script type="application/json">`. |
| `DateTimeImmutable` / `DateTimeZone` | PHP | Manipulation de dates sans mutation accidentelle et conversion exacte entre le fuseau `UTC` (base) et `Europe/Paris` (affichage). |
| `PDO::prepare()` / `execute()` | PHP/SQL | Compile le modèle de requête séparément des paramètres utilisateur : rend l'**injection SQL** impossible par construction. |
| `COALESCE(AVG(c.note), 0)` | SQL | Remplace `NULL` (article sans avis) par `0` pour permettre le tri numérique sur `index.php`. |
| `.text(str)` (jQuery) | JS | Insère du texte brut dans le DOM sans l'interpréter comme du HTML : empêche le **DOM-XSS** côté client. |
| `setTimeout` / `clearTimeout` (*debounce*) | JS | Retarde l'appel AJAX (250–300 ms) pendant la frappe dans la recherche de questions ou la saisie d'e-mail pour éviter une requête réseau à chaque touche. |
| `$parent.on(event, selector, fn)` | JS | Délégation d'événements : attache l'écouteur sur un conteneur fixe (`#reviews-list`, `#questions-list`) pour que les boutons créés dynamiquement après AJAX restent cliquables. |

---

## 7. Foire aux questions de soutenance (Questions fréquentes)

1. **Pourquoi `article.php` lit `id_art` en `POST`, puis en `GET` et `$_SESSION['last_article_id']` ?**
   Le catalogue (`index.php`) envoie un formulaire `POST` caché pour ne pas exposer l'identifiant dans l'URL au clic initial. Les replis sur `GET` et `$_SESSION['last_article_id']` évitent d'afficher « Article introuvable » lors d'un rechargement de page ou après une redirection suite à une erreur de quantité d'ajout au panier.
2. **Comment garantissez-vous qu'un non-acheteur ne puisse pas tricher en envoyant une requête AJAX directe pour noter un produit ?**
   La vérification visuelle dans `article.php` (masquer le bouton « Donner mon avis ») ne suffit pas. `api_commentaires.php` exécute côté serveur `hasUserPurchasedArticle()` sur la table `Commandes` avant tout `INSERT` et renvoie HTTP `403` si le client n'a pas acheté le produit.
3. **Comment empêchez-vous de répondre à un commentaire tout en autorisant les réponses imbriquées aux questions ?**
   Au niveau base de données, la table `commentaires` n'a aucune colonne `id_parent` et `api_commentaires.php` n'accepte aucun parent. À l'inverse, `questions` possède une clé étrangère auto-référencée `id_parent` et `api_questions.php` vérifie que le parent appartient bien au même `id_art` avant d'insérer une réponse.
4. **Pourquoi la recherche de questions retrouve-t-elle une question même si le mot-clé est dans une réponse ?**
   `questionThreadMatchesSearch()` parcourt récursivement le nœud racine et tous ses enfants (`replies`) : si le mot apparaît dans la question ou dans n'importe quelle réponse imbriquée, tout le fil de discussion est conservé.
5. **Comment se fait-il qu'un auteur puisse supprimer sa question même si d'autres utilisateurs y ont déjà répondu ?**
   `api_questions.php` vérifie uniquement que `questions.id_user === $_SESSION['id_client']` sur le message ciblé, puis `DELETE FROM questions WHERE id_question = :id AND id_user = :id_user`. La contrainte `ON DELETE CASCADE` sur `fk_questions_parent` supprime proprement les réponses rattachées sans laisser de lignes orphelines.
6. **Comment l'IA filtre-t-elle les messages et quelles sont ses limites ?**
   Le script Python `train_filter.py` vectorise un corpus annoté avec TF-IDF, entraîne un Perceptron (`scikit-learn`), puis exporte le biais et les coefficients dans `model_weights.json`. En PHP, `evaluateMessageSafety()` somme le biais et les poids des mots trouvés. Limite connue : le modèle actuel est entraîné sur un corpus anglais avec une regex ASCII (`[a-zA-Z]{2,}`), il sert de preuve de concept de filtrage rapide côté serveur.
