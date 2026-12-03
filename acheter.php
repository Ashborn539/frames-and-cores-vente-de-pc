<?php
session_start();
require_once ('./includes/php/bd.php');
require_once ('./includes/php/csrf.php');
require_once ('./includes/php/reservation.php');
require_once ('./includes/php/stripe.php');

$idClient = (int) ($_SESSION['id_client'] ?? 0);
if ($idClient === 0) {
    header('Location: connexion.php');
    exit;
}

/**
 * Récupère ou crée l'identifiant client Stripe de l'utilisateur connecté.
 */
function resolveClientStripeId(PDO $bdd, \Stripe\StripeClient $stripe, int $idClient): string
{
    $idStripe = trim((string) ($_SESSION['id_stripe'] ?? ''));
    if ($idStripe !== '') {
        return $idStripe;
    }

    $userStmt = $bdd->prepare(
        'SELECT nom, prenom, adr, num, mail, ID_STRIPE
        FROM `user`
        WHERE id_user = :id_user
        LIMIT 1'
    );
    $userStmt->execute(['id_user' => $idClient]);
    $user = $userStmt->fetch();

    if (!$user) {
        throw new RuntimeException('Utilisateur introuvable.');
    }

    $idStripe = trim((string) ($user['ID_STRIPE'] ?? ''));
    if ($idStripe === '') {
        $customer = $stripe->customers->create([
            'name' => trim((string) $user['prenom'] . ' ' . (string) $user['nom']),
            'email' => (string) $user['mail'],
            'phone' => (string) $user['num'],
            'address' => ['line1' => (string) $user['adr']],
        ]);
        $idStripe = $customer->id;

        $updateStmt = $bdd->prepare('UPDATE `user` SET ID_STRIPE = :id_stripe WHERE id_user = :id_user');
        $updateStmt->execute([
            'id_stripe' => $idStripe,
            'id_user' => $idClient,
        ]);
    }

    $_SESSION['id_stripe'] = $idStripe;
    return $idStripe;
}

/**
 * Construit l'URL de base de l'application pour les redirections Stripe.
 */
function buildBaseUrl(): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');

    return $scheme . '://' . $host . $basePath;
}

$bdd = getBD();
$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();

    try {
        cleanupExpiredReservations($bdd);
        $reservations = fetchActiveReservations($bdd, $idClient);

        if ($reservations === []) {
            throw new RuntimeException('Les réservations du panier ont expiré.');
        }

        $idStripe = resolveClientStripeId($bdd, $stripe, $idClient);
        $lineItems = [];

        foreach ($reservations as $reservation) {
            $priceId = trim((string) ($reservation['ID_STRIPE'] ?? ''));
            if ($priceId === '') {
                throw new RuntimeException('Un article du panier ne possède pas d’identifiant Stripe.');
            }

            $lineItems[] = [
                'price' => $priceId,
                'quantity' => (int) $reservation['quantite'],
            ];
        }

        $baseUrl = buildBaseUrl();
        $checkoutSession = $stripe->checkout->sessions->create([
            'customer' => $idStripe,
            'success_url' => $baseUrl . '/paiement_succes.php?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => $baseUrl . '/panier.php',
            'mode' => 'payment',
            'automatic_tax' => ['enabled' => false],
            'client_reference_id' => (string) $idClient,
            'line_items' => $lineItems,
        ]);

        header('HTTP/1.1 303 See Other');
        header('Location: ' . $checkoutSession->url);
        exit;
    } catch (Throwable $exception) {
        error_log($exception->getMessage());
        $erreur = 'Impossible d’ouvrir la page de paiement. Veuillez réessayer.';
    }
} else {
    cleanupExpiredReservations($bdd);
    $reservations = fetchActiveReservations($bdd, $idClient);
    if ($reservations === []) {
        header('Location: panier.php');
        exit;
    }
}

$csrfToken = csrfToken();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Validation de la commande">
    <title>Commande - Frames &amp; cores</title>
    <link rel="stylesheet" href="./assets/css/style.css">
</head>
<body class="formulaire">
    <h1>Commande</h1>
    <?php if ($_SERVER['REQUEST_METHOD'] !== 'POST'): ?>
        <?php
        $totalCommande = 0.0;
        foreach ($reservations as $resItem) {
            $totalCommande += ((int) $resItem['quantite']) * ((float) $resItem['prix']);
        }
        ?>
        <form class="checkout-card" action="acheter.php" method="post">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
            <p class="checkout-lead">Confirmez votre commande pour accéder au paiement sécurisé Stripe.</p>

            <ul class="checkout-summary">
                <?php foreach ($reservations as $resItem): ?>
                    <?php $sousTotal = ((int) $resItem['quantite']) * ((float) $resItem['prix']); ?>
                    <li>
                        <span class="checkout-item-row">
                            <span><?php echo htmlspecialchars($resItem['nom'], ENT_QUOTES, 'UTF-8'); ?> &times; <?php echo (int) $resItem['quantite']; ?></span>
                            <strong><?php echo number_format($sousTotal, 2, ',', ' '); ?> €</strong>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="checkout-total">
                <span>Total à payer</span>
                <strong><?php echo number_format($totalCommande, 2, ',', ' '); ?> €</strong>
            </div>

            <button type="submit" class="btn checkout-btn">Procéder au paiement</button>
        </form>
        <p class="formulaire-link"><a href="./panier.php">Retour au panier</a></p>
    <?php else: ?>
        <p class="form-error"><?php echo htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8'); ?></p>
        <p class="formulaire-link"><a href="./panier.php">Retour au panier</a></p>
    <?php endif; ?>
</body>
</html>
