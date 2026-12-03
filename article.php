<?php
session_start();
require_once ('./includes/php/bd.php');
require_once ('./includes/php/csrf.php');
require_once ('./includes/php/reservation.php');
require_once ('./includes/php/article_community.php');

$id = filter_var($_POST['id_art'] ?? null, FILTER_VALIDATE_INT);
if (!$id) {
    $id = filter_var($_GET['id_art'] ?? null, FILTER_VALIDATE_INT);
}
if (!$id && isset($_SESSION['last_article_id'])) {
    $id = (int) $_SESSION['last_article_id'];
}

$action = (string) ($_POST['action'] ?? '');
$article = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();
}

$bdd = getBD();
cleanupExpiredReservations($bdd);
$idClient = (int) ($_SESSION['id_client'] ?? 0);

if ($id) {
    if ($action === 'add_to_cart') {
        $requestedQuantity = filter_var($_POST['quantite'] ?? null, FILTER_VALIDATE_INT);

        if ($idClient === 0) {
            $_SESSION['last_article_id'] = $id;
            header('Location: connexion.php');
            exit;
        }

        if ($requestedQuantity && $requestedQuantity >= 1) {
            try {
                $bdd->beginTransaction();
                $reservedQuantity = reserveArticle($bdd, $idClient, $id, $requestedQuantity);
                $bdd->commit();

                $_SESSION['panier'] ??= [];
                $_SESSION['panier'][$id] = $reservedQuantity;
                header('Location: panier.php');
                exit;
            } catch (Throwable $exception) {
                if ($bdd->inTransaction()) {
                    $bdd->rollBack();
                }
                error_log($exception->getMessage());
            }
        }

        $_SESSION['last_article_id'] = $id;
        header('Location: article.php');
        exit;
    }

    $requete = $bdd->prepare(
        'SELECT id_art, nom, quantite, prix, url_photo, description
        FROM articles
        WHERE id_art = ?'
    );
    $requete->execute([$id]);
    $article = $requete->fetch();
}

$ratingStats = null;
$comments = [];
$questionsData = ['total_questions' => 0, 'answered_questions' => 0, 'filtered_count' => 0, 'questions' => []];
$hasPurchased = false;
$isLoggedIn = ($idClient > 0);
$csrfToken = '';

if ($article) {
    // Un seul jeton CSRF généré par affichage et partagé avec les formulaires et appels AJAX
    $csrfToken = csrfToken();
    $id = (int) $article['id_art'];
    $_SESSION['last_article_id'] = $id;

    $nom = htmlspecialchars($article['nom'], ENT_QUOTES, 'UTF-8');
    $description = htmlspecialchars($article['description'] ?? '', ENT_QUOTES, 'UTF-8');
    $urlPhoto = htmlspecialchars($article['url_photo'] ?? '', ENT_QUOTES, 'UTF-8');
    $quantite = (int) $article['quantite'];
    $prix = number_format((float) $article['prix'], 2, ',', ' ');

    $hasPurchased = $isLoggedIn ? hasUserPurchasedArticle($bdd, $idClient, $id) : false;
    $ratingStats = getArticleRatingStats($bdd, $id);
    $comments = getArticleComments($bdd, $id, $idClient, 'recent');
    $questionsData = getArticleQuestionsTree($bdd, $id, $idClient, '', 'all');
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Fiche détaillée produit">
    <title><?php echo $article ? $nom : 'Article introuvable'; ?> - Frames &amp; cores</title>
    <link rel="stylesheet" href="./assets/css/style.css">
</head>

<body>
    <h1 id="title">Fiche produit</h1>

    <main class="product-detail">
        <?php if ($article): ?>
            <div class="product-detail-image">
                <img src="<?php echo $urlPhoto; ?>" alt="<?php echo $nom; ?>">
            </div>
            <div class="product-detail-info">
                <p class="product-id">Référence : PC-<?php echo $id; ?></p>
                <h2><?php echo $nom; ?></h2>
                <div class="product-summary-rating" id="product-top-rating">
                    <?php if ($ratingStats['total'] > 0): ?>
                        <span class="stars-display">
                            <?php
                            $filledTop = (int) round($ratingStats['average']);
                            for ($s = 1; $s <= 5; $s++) {
                                echo $s <= $filledTop ? '★' : '☆';
                            }
                            ?>
                        </span>
                        <span><?php echo number_format($ratingStats['average'], 1, ',', ''); ?> / 5 (<?php echo $ratingStats['total']; ?> avis)</span>
                    <?php else: ?>
                        <span class="card-rating-empty">Pas encore d'avis</span>
                    <?php endif; ?>
                </div>
                <p class="description"><?php echo $description; ?></p>
                <?php $stockClass = ($quantite === 0) ? 'stock-not-ok' : 'stock-ok'; ?>
                <p class="quantity <?php echo $stockClass; ?>">Quantité disponible : <?php echo $quantite; ?></p>
                <strong class="price"><?php echo $prix; ?> €</strong>
                <?php if ($quantite > 0): ?>
                    <form class="add-to-cart-form" action="article.php" method="post">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                        <input type="hidden" name="id_art" value="<?php echo $id; ?>">
                        <input type="hidden" name="action" value="add_to_cart">
                        <label for="quantite">Quantité :</label>
                        <input type="number" id="quantite" name="quantite" min="1" max="<?php echo $quantite; ?>" value="1" required>
                        <button class="btn-add-cart" type="submit">Ajouter au panier</button>
                    </form>
                <?php endif; ?>
                <a class="back-to-products" href="./index.php">Retour aux produits</a>
            </div>
        <?php else: ?>
            <div class="product-detail-info">
                <h2>Article introuvable</h2>
                <p class="description">L'article demandé n'existe pas ou l'identifiant est invalide.</p>
                <a class="back-to-products" href="./index.php">Retour aux produits</a>
            </div>
        <?php endif; ?>
    </main>

    <?php if ($article): ?>
        <section
            id="article-community"
            class="community-wrapper"
            data-id-art="<?php echo $id; ?>"
            data-csrf-token="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>"
            data-logged-in="<?php echo $isLoggedIn ? '1' : '0'; ?>"
            data-has-purchased="<?php echo $hasPurchased ? '1' : '0'; ?>"
        >
            <!-- SECTION 1 : AVIS ET COMMENTAIRES -->
            <div class="community-card" id="reviews-section">
                <div class="community-section-header">
                    <div>
                        <h2>Avis et commentaires clients</h2>
                        <p class="community-subtitle">Seuls les clients ayant acheté ce produit peuvent déposer un avis. Aucune réponse n'est possible sur un commentaire.</p>
                    </div>
                    <div class="reviews-sort-box">
                        <label for="reviews-sort">Trier par :</label>
                        <select id="reviews-sort">
                            <option value="recent">Les plus récents</option>
                            <option value="useful">Les plus utiles</option>
                        </select>
                    </div>
                </div>

                <div class="reviews-overview-grid">
                    <!-- Moyenne générale -->
                    <div class="rating-summary-box">
                        <div class="rating-big-score" id="rating-average-value">
                            <?php echo $ratingStats['total'] > 0 ? number_format($ratingStats['average'], 1, ',', '') : '—'; ?>
                        </div>
                        <div class="rating-stars-large" id="rating-average-stars">
                            <?php
                            $filledAvg = $ratingStats['total'] > 0 ? (int) round($ratingStats['average']) : 0;
                            for ($s = 1; $s <= 5; $s++) {
                                echo $s <= $filledAvg ? '★' : '☆';
                            }
                            ?>
                        </div>
                        <p class="rating-total-count" id="rating-total-count">
                            <?php echo $ratingStats['total']; ?> <?php echo $ratingStats['total'] > 1 ? 'avis publiés' : 'avis publié'; ?>
                        </p>

                        <?php if (!$isLoggedIn): ?>
                            <a href="connexion.php" class="btn-community-primary">Connectez-vous pour donner un avis</a>
                        <?php elseif ($hasPurchased): ?>
                            <button type="button" id="toggle-review-form-btn" class="btn-community-primary">Donner mon avis</button>
                        <?php else: ?>
                            <p class="purchase-required-note">Vous devez avoir acheté ce produit pour déposer un commentaire.</p>
                        <?php endif; ?>
                    </div>

                    <!-- Répartition des étoiles -->
                    <div class="rating-distribution-box" id="rating-distribution-box">
                        <h3>Répartition des notes</h3>
                        <?php foreach ([5, 4, 3, 2, 1] as $star): ?>
                            <?php $dist = $ratingStats['distribution'][$star]; ?>
                            <div class="rating-bar-row" data-star="<?php echo $star; ?>">
                                <span class="rating-bar-label"><?php echo $star; ?> ★</span>
                                <div class="rating-bar-track">
                                    <div class="rating-bar-fill" style="width: <?php echo (int) $dist['percent']; ?>%;"></div>
                                </div>
                                <span class="rating-bar-count"><?php echo (int) $dist['count']; ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <?php if ($isLoggedIn && $hasPurchased): ?>
                    <form id="review-form" class="community-form is-hidden" novalidate>
                        <h3>Publier votre avis</h3>
                        <div class="star-picker-group">
                            <span class="star-picker-label">Votre note :</span>
                            <div class="star-picker" role="radiogroup" aria-label="Note de 1 à 5 étoiles">
                                <?php for ($s = 1; $s <= 5; $s++): ?>
                                    <button
                                        type="button"
                                        class="star-pick-btn"
                                        data-value="<?php echo $s; ?>"
                                        aria-label="<?php echo $s; ?> étoile<?php echo $s > 1 ? 's' : ''; ?>"
                                    >★</button>
                                <?php endfor; ?>
                            </div>
                            <input type="hidden" id="review-note" name="note" value="0">
                        </div>

                        <p class="form-row">
                            <label for="review-title">Titre de votre avis (optionnel) :</label>
                            <input type="text" id="review-title" name="titre" maxlength="150" placeholder="Ex : Très performant et silencieux">
                        </p>

                        <p class="form-row">
                            <label for="review-comment">Votre commentaire :</label>
                            <textarea id="review-comment" name="commentaire" rows="4" maxlength="2000" placeholder="Partagez votre expérience avec ce produit..." required></textarea>
                        </p>

                        <div class="community-form-actions">
                            <button type="submit" class="btn-community-primary">Publier mon commentaire</button>
                            <button type="button" id="cancel-review-form-btn" class="btn-community-secondary">Annuler</button>
                        </div>
                        <div id="review-feedback" class="community-feedback" aria-live="polite"></div>
                    </form>
                <?php endif; ?>

                <div id="reviews-list-feedback" class="community-feedback" aria-live="polite"></div>

                <div id="reviews-list" class="reviews-list">
                    <noscript><p class="community-empty">Activez JavaScript pour consulter les commentaires.</p></noscript>
                </div>
            </div>

            <!-- SECTION 2 : QUESTIONS & RÉPONSES -->
            <div class="community-card" id="questions-section">
                <div class="community-section-header">
                    <div>
                        <h2>Questions &amp; réponses (<span id="qa-total-count"><?php echo (int) $questionsData['total_questions']; ?></span>)</h2>
                        <p class="community-subtitle" id="qa-summary-text">
                            <?php echo (int) $questionsData['total_questions']; ?> questions posées dont <?php echo (int) $questionsData['answered_questions']; ?> ayant une réponse. Tous les utilisateurs connectés peuvent répondre.
                        </p>
                    </div>
                    <?php if ($isLoggedIn): ?>
                        <button type="button" id="toggle-question-form-btn" class="btn-community-primary">Poser une question</button>
                    <?php else: ?>
                        <a href="connexion.php" class="btn-community-primary">Connectez-vous pour poser une question</a>
                    <?php endif; ?>
                </div>

                <?php if ($isLoggedIn): ?>
                    <form id="question-form" class="community-form is-hidden" novalidate>
                        <h3>Poser une question sur ce produit</h3>
                        <p class="form-row">
                            <label for="question-content">Votre question :</label>
                            <textarea id="question-content" name="contenu" rows="3" maxlength="2000" placeholder="Vérifiez d'abord dans la barre de recherche si la question n'a pas déjà été posée..." required></textarea>
                        </p>
                        <div class="community-form-actions">
                            <button type="submit" class="btn-community-primary">Publier la question</button>
                            <button type="button" id="cancel-question-form-btn" class="btn-community-secondary">Annuler</button>
                        </div>
                        <div id="question-feedback" class="community-feedback" aria-live="polite"></div>
                    </form>
                <?php endif; ?>

                <div class="qa-layout">
                    <aside class="qa-sidebar">
                        <div class="qa-filter-group">
                            <h3>Trier / filtrer</h3>
                            <label class="qa-filter-option">
                                <input type="radio" name="qa_filter" value="all" checked>
                                <span>Les plus récentes</span>
                            </label>
                            <label class="qa-filter-option">
                                <input type="radio" name="qa_filter" value="most_replies">
                                <span>Les plus discutées</span>
                            </label>
                            <label class="qa-filter-option">
                                <input type="radio" name="qa_filter" value="answered">
                                <span>Ayant des réponses</span>
                            </label>
                            <label class="qa-filter-option">
                                <input type="radio" name="qa_filter" value="unanswered">
                                <span>N'ayant pas de réponse</span>
                            </label>
                        </div>
                    </aside>

                    <div class="qa-main">
                        <div class="qa-search-bar">
                            <input
                                type="search"
                                id="qa-search-input"
                                placeholder="Rechercher une question déjà posée..."
                                aria-label="Rechercher une question déjà posée"
                            >
                            <button type="button" id="qa-search-clear" class="qa-search-clear is-hidden" aria-label="Effacer la recherche">&times;</button>
                        </div>

                        <div id="qa-list-feedback" class="community-feedback" aria-live="polite"></div>

                        <div id="questions-list" class="questions-list">
                            <noscript><p class="community-empty">Activez JavaScript pour consulter les questions et réponses.</p></noscript>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <script id="community-initial-data" type="application/json"><?php
            echo json_encode([
                'comments' => $comments,
                'questionsData' => $questionsData,
            ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
        ?></script>
    <?php endif; ?>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <?php if ($article): ?>
        <script src="./assets/js/article_community.js"></script>
    <?php endif; ?>
    <?php include_once('./includes/php/chat_widget.php'); ?>
    <script src="./assets/js/chat.js"></script>
</body>

</html>
