<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/bd.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/article_community.php';

$bdd = getBD();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $idClient = (int) ($_SESSION['id_client'] ?? 0);
    $idArt = filter_input(INPUT_GET, 'id_art', FILTER_VALIDATE_INT) ?: 0;
    $sort = (string) ($_GET['sort'] ?? 'recent');

    if (!articleExists($bdd, $idArt)) {
        sendJsonResponse(404, ['success' => false, 'message' => 'Article introuvable.']);
    }

    sendJsonResponse(200, [
        'success' => true,
        'stats' => getArticleRatingStats($bdd, $idArt),
        'comments' => getArticleComments($bdd, $idArt, $idClient, $sort),
    ]);
}

$idClient = requireAuthenticatedPostClient('Vous devez être connecté pour effectuer cette action.');
$action = (string) ($_POST['action'] ?? '');
$idArt = filter_input(INPUT_POST, 'id_art', FILTER_VALIDATE_INT) ?: 0;
$sort = (string) ($_POST['sort'] ?? 'recent');

try {
    if ($action === 'add') {
        if (!articleExists($bdd, $idArt)) {
            sendJsonResponse(404, ['success' => false, 'message' => 'Article introuvable.']);
        }

        if (!hasUserPurchasedArticle($bdd, $idClient, $idArt)) {
            sendJsonResponse(403, [
                'success' => false,
                'message' => 'Seuls les utilisateurs ayant acheté ce produit peuvent publier un commentaire.'
            ]);
        }

        $note = filter_input(INPUT_POST, 'note', FILTER_VALIDATE_INT);
        if ($note === false || $note === null || $note < 1 || $note > 5) {
            sendJsonResponse(400, ['success' => false, 'message' => 'Veuillez sélectionner une note entre 1 et 5 étoiles.']);
        }

        $titreCheck = validateAndModerateText((string) ($_POST['titre'] ?? ''), 150, true);
        if (!$titreCheck['ok']) {
            sendJsonResponse(400, array_merge(['success' => false], $titreCheck));
        }

        $commentCheck = validateAndModerateText((string) ($_POST['commentaire'] ?? ''), 2000, false);
        if (!$commentCheck['ok']) {
            sendJsonResponse(400, array_merge(['success' => false], $commentCheck));
        }

        $stmt = $bdd->prepare(
            'INSERT INTO commentaires (id_art, id_user, note, titre, commentaire, date_soumission)
             VALUES (:id_art, :id_user, :note, :titre, :commentaire, NOW())'
        );
        $stmt->execute([
            'id_art' => $idArt,
            'id_user' => $idClient,
            'note' => $note,
            'titre' => $titreCheck['text'] !== '' ? $titreCheck['text'] : null,
            'commentaire' => $commentCheck['text'],
        ]);

        sendJsonResponse(201, [
            'success' => true,
            'message' => 'Votre commentaire a bien été publié.',
            'stats' => getArticleRatingStats($bdd, $idArt),
            'comments' => getArticleComments($bdd, $idArt, $idClient, $sort),
        ]);
    }

    if ($action === 'delete') {
        $idCommentaire = filter_input(INPUT_POST, 'id_commentaire', FILTER_VALIDATE_INT) ?: 0;
        if ($idCommentaire <= 0) {
            sendJsonResponse(400, ['success' => false, 'message' => 'Identifiant de commentaire invalide.']);
        }

        $stmtFind = $bdd->prepare('SELECT id_art, id_user FROM commentaires WHERE id_commentaire = :id LIMIT 1');
        $stmtFind->execute(['id' => $idCommentaire]);
        $row = $stmtFind->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            sendJsonResponse(404, ['success' => false, 'message' => 'Commentaire introuvable.']);
        }

        if ((int) $row['id_user'] !== $idClient) {
            sendJsonResponse(403, ['success' => false, 'message' => 'Vous ne pouvez supprimer que vos propres commentaires.']);
        }

        $stmtDel = $bdd->prepare('DELETE FROM commentaires WHERE id_commentaire = :id AND id_user = :id_user');
        $stmtDel->execute(['id' => $idCommentaire, 'id_user' => $idClient]);

        $targetArt = (int) $row['id_art'];
        sendJsonResponse(200, [
            'success' => true,
            'message' => 'Commentaire supprimé.',
            'stats' => getArticleRatingStats($bdd, $targetArt),
            'comments' => getArticleComments($bdd, $targetArt, $idClient, $sort),
        ]);
    }

    if ($action === 'toggle_like') {
        $idCommentaire = filter_input(INPUT_POST, 'id_commentaire', FILTER_VALIDATE_INT) ?: 0;
        if ($idCommentaire <= 0) {
            sendJsonResponse(400, ['success' => false, 'message' => 'Identifiant de commentaire invalide.']);
        }

        $stmtCheck = $bdd->prepare('SELECT id_art FROM commentaires WHERE id_commentaire = :id LIMIT 1');
        $stmtCheck->execute(['id' => $idCommentaire]);
        if (!$stmtCheck->fetchColumn()) {
            sendJsonResponse(404, ['success' => false, 'message' => 'Commentaire introuvable.']);
        }

        $stmtDel = $bdd->prepare('DELETE FROM commentaire_likes WHERE id_commentaire = :id_com AND id_user = :id_user');
        $stmtDel->execute(['id_com' => $idCommentaire, 'id_user' => $idClient]);

        if ($stmtDel->rowCount() > 0) {
            $liked = false;
        } else {
            $bdd->prepare(
                'INSERT IGNORE INTO commentaire_likes (id_commentaire, id_user, date_like) VALUES (:id_com, :id_user, NOW())'
            )->execute(['id_com' => $idCommentaire, 'id_user' => $idClient]);
            $liked = true;
        }

        $stmtCount = $bdd->prepare('SELECT COUNT(*) FROM commentaire_likes WHERE id_commentaire = :id_com');
        $stmtCount->execute(['id_com' => $idCommentaire]);

        sendJsonResponse(200, [
            'success' => true,
            'liked' => $liked,
            'likes_count' => (int) $stmtCount->fetchColumn(),
        ]);
    }

    sendJsonResponse(400, ['success' => false, 'message' => 'Action non reconnue.']);
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    sendJsonResponse(500, ['success' => false, 'message' => 'Erreur lors du traitement du commentaire.']);
}
