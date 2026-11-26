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
    $search = (string) ($_GET['search'] ?? '');
    $filter = (string) ($_GET['filter'] ?? 'all');

    if (!articleExists($bdd, $idArt)) {
        sendJsonResponse(404, ['success' => false, 'message' => 'Article introuvable.']);
    }

    $data = getArticleQuestionsTree($bdd, $idArt, $idClient, $search, $filter);
    sendJsonResponse(200, array_merge(['success' => true], $data));
}

$idClient = requireAuthenticatedPostClient('Vous devez être connecté pour publier ou répondre à une question.');
$action = (string) ($_POST['action'] ?? '');
$idArt = filter_input(INPUT_POST, 'id_art', FILTER_VALIDATE_INT) ?: 0;
$search = (string) ($_POST['search'] ?? '');
$filter = (string) ($_POST['filter'] ?? 'all');

try {
    if ($action === 'add') {
        if (!articleExists($bdd, $idArt)) {
            sendJsonResponse(404, ['success' => false, 'message' => 'Article introuvable.']);
        }

        $idParentRaw = $_POST['id_parent'] ?? '';
        $idParent = null;
        if ($idParentRaw !== '' && $idParentRaw !== null) {
            $parsedParent = filter_var($idParentRaw, FILTER_VALIDATE_INT);
            if ($parsedParent === false || $parsedParent <= 0) {
                sendJsonResponse(400, ['success' => false, 'message' => 'Référence de question parente invalide.']);
            }

            $stmtParent = $bdd->prepare('SELECT id_art FROM questions WHERE id_question = :id LIMIT 1');
            $stmtParent->execute(['id' => $parsedParent]);
            $parentArt = $stmtParent->fetchColumn();

            if (!$parentArt || (int) $parentArt !== $idArt) {
                sendJsonResponse(404, ['success' => false, 'message' => 'La question ou réponse parente est introuvable pour cet article.']);
            }
            $idParent = (int) $parsedParent;
        }

        $contenuCheck = validateAndModerateText((string) ($_POST['contenu'] ?? ''), 2000, false);
        if (!$contenuCheck['ok']) {
            sendJsonResponse(400, array_merge(['success' => false], $contenuCheck));
        }

        $stmt = $bdd->prepare(
            'INSERT INTO questions (id_art, id_user, id_parent, contenu, date_soumission)
             VALUES (:id_art, :id_user, :id_parent, :contenu, NOW())'
        );
        $stmt->execute([
            'id_art' => $idArt,
            'id_user' => $idClient,
            'id_parent' => $idParent,
            'contenu' => $contenuCheck['text'],
        ]);

        $data = getArticleQuestionsTree($bdd, $idArt, $idClient, $search, $filter);
        sendJsonResponse(201, array_merge([
            'success' => true,
            'message' => $idParent === null ? 'Votre question a été publiée.' : 'Votre réponse a été publiée.',
        ], $data));
    }

    if ($action === 'delete') {
        $idQuestion = filter_input(INPUT_POST, 'id_question', FILTER_VALIDATE_INT) ?: 0;
        if ($idQuestion <= 0) {
            sendJsonResponse(400, ['success' => false, 'message' => 'Identifiant de message invalide.']);
        }

        $stmtFind = $bdd->prepare('SELECT id_art, id_user FROM questions WHERE id_question = :id LIMIT 1');
        $stmtFind->execute(['id' => $idQuestion]);
        $row = $stmtFind->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            sendJsonResponse(404, ['success' => false, 'message' => 'Message introuvable.']);
        }

        if ((int) $row['id_user'] !== $idClient) {
            sendJsonResponse(403, ['success' => false, 'message' => 'Vous ne pouvez supprimer que vos propres messages.']);
        }

        $stmtDel = $bdd->prepare('DELETE FROM questions WHERE id_question = :id AND id_user = :id_user');
        $stmtDel->execute(['id' => $idQuestion, 'id_user' => $idClient]);

        $targetArt = (int) $row['id_art'];
        $data = getArticleQuestionsTree($bdd, $targetArt, $idClient, $search, $filter);
        sendJsonResponse(200, array_merge([
            'success' => true,
            'message' => 'Message supprimé.',
        ], $data));
    }

    sendJsonResponse(400, ['success' => false, 'message' => 'Action non reconnue.']);
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    sendJsonResponse(500, ['success' => false, 'message' => 'Erreur lors du traitement de la question.']);
}
