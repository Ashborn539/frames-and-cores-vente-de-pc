<?php
declare(strict_types=1);

require_once __DIR__ . '/chat_filter.php';

/**
 * Formate le nom d'affichage d'un auteur ("Prénom N.").
 */
function formatAuthorDisplayName(?string $prenom, ?string $nom): string
{
    $p = trim((string) $prenom);
    $n = trim((string) $nom);

    if ($p === '' && $n === '') {
        return 'Utilisateur';
    }

    $pFormatted = $p !== '' ? mb_convert_case($p, MB_CASE_TITLE, 'UTF-8') : '';
    if ($n !== '') {
        $initial = mb_strtoupper(mb_substr($n, 0, 1, 'UTF-8'), 'UTF-8') . '.';
        return trim($pFormatted . ' ' . $initial);
    }

    return $pFormatted;
}

/**
 * Convertit une date UTC SQL en format lisible Europe/Paris ("26/11/2026 à 14:30").
 */
function formatUtcDateTimeFr(string $utcDateTime): string
{
    try {
        $dt = new DateTimeImmutable($utcDateTime, new DateTimeZone('UTC'));
        $dtLocal = $dt->setTimezone(new DateTimeZone('Europe/Paris'));
        return $dtLocal->format('d/m/Y à H:i');
    } catch (Throwable) {
        return date('d/m/Y à H:i', strtotime($utcDateTime));
    }
}

/**
 * Envoie une réponse JSON avec code HTTP et interrompt le script.
 */
function sendJsonResponse(int $statusCode, array $payload): void
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Valide la méthode POST, la session connectée et le jeton CSRF pour les API AJAX.
 */
function requireAuthenticatedPostClient(string $unauthMessage): int
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendJsonResponse(405, ['success' => false, 'message' => 'Méthode non autorisée.']);
    }

    $idClient = (int) ($_SESSION['id_client'] ?? 0);
    if ($idClient === 0) {
        sendJsonResponse(401, ['success' => false, 'message' => $unauthMessage]);
    }

    if (!isValidCsrfToken((string) ($_POST['csrf_token'] ?? ''))) {
        sendJsonResponse(403, ['success' => false, 'message' => 'Jeton de sécurité invalide ou expiré. Rechargez la page.']);
    }

    return $idClient;
}

/**
 * Détecte les vecteurs d'injection JS/HTML dangereux (balises actives, javascript:, gestionnaires d'événements).
 */
function containsUnsafeMarkupOrJs(string $text): bool
{
    return (bool) preg_match(
        '/<\s*\/?\s*(script|iframe|object|embed|svg)\b|javascript\s*:|data\s*:\s*text\/html|\bon(load|error|click|mouse\w+|focus|blur|submit|change|key\w+)\s*=/i',
        $text
    );
}

/**
 * Valide la longueur, bloque les injections JS/HTML et passe le texte au filtre IA.
 */
function validateAndModerateText(string $rawText, int $maxLength = 2000, bool $allowEmpty = false): array
{
    $text = trim($rawText);
    $length = mb_strlen($text, 'UTF-8');

    if ($length === 0) {
        if ($allowEmpty) {
            return ['ok' => true, 'text' => ''];
        }
        return ['ok' => false, 'message' => 'Le message ne peut pas être vide.'];
    }

    if ($length > $maxLength) {
        return [
            'ok' => false,
            'message' => sprintf('Le texte ne doit pas dépasser %d caractères.', $maxLength)
        ];
    }

    if (containsUnsafeMarkupOrJs($text)) {
        return [
            'ok' => false,
            'xss_detected' => true,
            'message' => 'Les balises HTML et le code JavaScript ne sont pas autorisés.'
        ];
    }

    $evaluation = evaluateMessageSafety($text);
    if (!$evaluation['safe']) {
        return [
            'ok' => false,
            'hate_detected' => true,
            'score' => $evaluation['score'],
            'message' => 'Votre message a été refusé par le filtre de modération automatique.'
        ];
    }

    return ['ok' => true, 'text' => $text];
}

/**
 * Vérifie si un utilisateur a déjà acheté un article donné (table Commandes).
 */
function hasUserPurchasedArticle(PDO $bdd, int $idUser, int $idArt): bool
{
    if ($idUser <= 0 || $idArt <= 0) {
        return false;
    }

    $stmt = $bdd->prepare('SELECT COUNT(*) FROM Commandes WHERE id_client = :id_user AND id_art = :id_art');
    $stmt->execute([
        'id_user' => $idUser,
        'id_art' => $idArt,
    ]);

    return ((int) $stmt->fetchColumn()) > 0;
}

/**
 * Vérifie qu'un article existe.
 */
function articleExists(PDO $bdd, int $idArt): bool
{
    if ($idArt <= 0) {
        return false;
    }
    $stmt = $bdd->prepare('SELECT 1 FROM articles WHERE id_art = :id_art LIMIT 1');
    $stmt->execute(['id_art' => $idArt]);
    return (bool) $stmt->fetchColumn();
}

/**
 * Calcule la note moyenne, le nombre d'avis et la répartition de 5 à 1 étoiles.
 */
function getArticleRatingStats(PDO $bdd, int $idArt): array
{
    $stmt = $bdd->prepare('SELECT note, COUNT(*) AS nb FROM commentaires WHERE id_art = :id_art GROUP BY note');
    $stmt->execute(['id_art' => $idArt]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $counts = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
    $total = 0;
    $sum = 0;

    foreach ($rows as $row) {
        $note = (int) $row['note'];
        $nb = (int) $row['nb'];
        if ($note >= 1 && $note <= 5) {
            $counts[$note] = $nb;
            $total += $nb;
            $sum += ($note * $nb);
        }
    }

    $distribution = [];
    foreach ([5, 4, 3, 2, 1] as $star) {
        $count = $counts[$star];
        $percent = $total > 0 ? (int) round(($count / $total) * 100) : 0;
        $distribution[$star] = [
            'count' => $count,
            'percent' => $percent,
        ];
    }

    return [
        'average' => $total > 0 ? round($sum / $total, 1) : 0.0,
        'total' => $total,
        'distribution' => $distribution,
    ];
}

/**
 * Récupère les commentaires d'un article avec leurs likes.
 */
function getArticleComments(PDO $bdd, int $idArt, int $currentUserId, string $sort = 'recent'): array
{
    $orderBy = ($sort === 'useful')
        ? 'likes_count DESC, c.date_soumission DESC'
        : 'c.date_soumission DESC, likes_count DESC';

    $sql = "
        SELECT
            c.id_commentaire,
            c.id_art,
            c.id_user,
            c.note,
            c.titre,
            c.commentaire,
            c.date_soumission,
            u.prenom,
            u.nom,
            COUNT(l.id_like) AS likes_count,
            MAX(CASE WHEN l.id_user = :current_user_id THEN 1 ELSE 0 END) AS liked_by_me
        FROM commentaires c
        INNER JOIN user u ON u.id_user = c.id_user
        LEFT JOIN commentaire_likes l ON l.id_commentaire = c.id_commentaire
        WHERE c.id_art = :id_art
        GROUP BY c.id_commentaire, c.id_art, c.id_user, c.note, c.titre, c.commentaire, c.date_soumission, u.prenom, u.nom
        ORDER BY {$orderBy}
    ";

    $stmt = $bdd->prepare($sql);
    $stmt->execute([
        'current_user_id' => $currentUserId,
        'id_art' => $idArt,
    ]);

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $comments = [];

    foreach ($rows as $row) {
        $comments[] = [
            'id_commentaire' => (int) $row['id_commentaire'],
            'id_art' => (int) $row['id_art'],
            'id_user' => (int) $row['id_user'],
            'author' => formatAuthorDisplayName($row['prenom'] ?? '', $row['nom'] ?? ''),
            'note' => (int) $row['note'],
            'titre' => (string) ($row['titre'] ?? ''),
            'commentaire' => (string) $row['commentaire'],
            'date_soumission' => formatUtcDateTimeFr((string) $row['date_soumission']),
            'likes_count' => (int) $row['likes_count'],
            'liked_by_me' => ((int) $row['liked_by_me']) === 1,
            'is_mine' => $currentUserId > 0 && ((int) $row['id_user'] === $currentUserId),
            'verified_purchase' => true,
        ];
    }

    return $comments;
}

/**
 * Compte récursivement les réponses descendantes d'un nœud question.
 */
function countQuestionDescendants(array $node): int
{
    $count = 0;
    foreach ($node['replies'] as $reply) {
        $count += 1 + countQuestionDescendants($reply);
    }
    return $count;
}

/**
 * Vérifie si une question ou l'une de ses réponses imbriquées contient le terme recherché.
 */
function questionThreadMatchesSearch(array $node, string $searchLower): bool
{
    if ($searchLower === '') {
        return true;
    }

    if (mb_stripos($node['contenu'], $searchLower, 0, 'UTF-8') !== false) {
        return true;
    }

    foreach ($node['replies'] as $reply) {
        if (questionThreadMatchesSearch($reply, $searchLower)) {
            return true;
        }
    }

    return false;
}

/**
 * Récupère les questions et réponses imbriquées d'un article sous forme d'arbre.
 */
function getArticleQuestionsTree(PDO $bdd, int $idArt, int $currentUserId, string $search = '', string $filter = 'all'): array
{
    // shortcut: charge toutes les questions de l'article en mémoire ; passer au filtrage SQL si >1000 questions/article
    $stmt = $bdd->prepare(
        "SELECT q.id_question, q.id_art, q.id_user, q.id_parent, q.contenu, q.date_soumission, u.prenom, u.nom
         FROM questions q
         INNER JOIN user u ON u.id_user = q.id_user
         WHERE q.id_art = :id_art
         ORDER BY q.date_soumission ASC, q.id_question ASC"
    );
    $stmt->execute(['id_art' => $idArt]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $nodes = [];
    foreach ($rows as $row) {
        $id = (int) $row['id_question'];
        $nodes[$id] = [
            'id_question' => $id,
            'id_art' => (int) $row['id_art'],
            'id_user' => (int) $row['id_user'],
            'id_parent' => $row['id_parent'] !== null ? (int) $row['id_parent'] : null,
            'author' => formatAuthorDisplayName($row['prenom'] ?? '', $row['nom'] ?? ''),
            'contenu' => (string) $row['contenu'],
            'date_soumission' => formatUtcDateTimeFr((string) $row['date_soumission']),
            'timestamp' => strtotime((string) $row['date_soumission']) ?: 0,
            'is_mine' => $currentUserId > 0 && ((int) $row['id_user'] === $currentUserId),
            'replies' => [],
        ];
    }

    // Construction récursive de l'arbre par références
    $rootIds = [];
    foreach ($nodes as $id => &$node) {
        $parentId = $node['id_parent'];
        if ($parentId !== null && isset($nodes[$parentId])) {
            $nodes[$parentId]['replies'][] = &$node;
        } else {
            $rootIds[] = $id;
        }
    }
    unset($node);

    $allRoots = [];
    $answeredCount = 0;
    foreach ($rootIds as $rootId) {
        $root = $nodes[$rootId];
        $replyCount = countQuestionDescendants($root);
        $root['reply_count'] = $replyCount;
        if ($replyCount > 0) {
            $answeredCount++;
        }
        $allRoots[] = $root;
    }

    $totalQuestions = count($allRoots);

    // Tri des questions racines : plus récentes en premier par défaut (départage par id décroissant)
    usort($allRoots, static function (array $a, array $b) use ($filter): int {
        if ($filter === 'most_replies') {
            $cmp = $b['reply_count'] <=> $a['reply_count'];
            if ($cmp !== 0) {
                return $cmp;
            }
        }
        return ($b['timestamp'] <=> $a['timestamp']) ?: ($b['id_question'] <=> $a['id_question']);
    });

    $searchClean = trim($search);
    $searchLower = mb_strtolower($searchClean, 'UTF-8');

    $filteredRoots = array_values(array_filter($allRoots, static function (array $root) use ($filter, $searchLower): bool {
        if ($filter === 'answered' && $root['reply_count'] === 0) {
            return false;
        }
        if ($filter === 'unanswered' && $root['reply_count'] > 0) {
            return false;
        }
        return questionThreadMatchesSearch($root, $searchLower);
    }));

    return [
        'total_questions' => $totalQuestions,
        'answered_questions' => $answeredCount,
        'filtered_count' => count($filteredRoots),
        'questions' => $filteredRoots,
    ];
}
