<?php
session_start();
require_once ('./includes/php/bd.php');
require_once ('./includes/php/reservation.php');
require_once ('./includes/php/stripe.php');

$idClient = (int) ($_SESSION['id_client'] ?? 0);
if ($idClient === 0) {
    header('Location: connexion.php');
    exit;
}

$sessionId = trim((string) ($_GET['session_id'] ?? ''));
if ($sessionId === '') {
    header('Location: panier.php');
    exit;
}

$bdd = getBD();
$erreur = '';
$commandeEnregistree = false;

try {
    if (!empty($_SESSION['processed_stripe_sessions'][$sessionId])) {
        $commandeEnregistree = true;
    } else {
        $checkoutSession = $stripe->checkout->sessions->retrieve($sessionId);

        if (
            $checkoutSession->payment_status !== 'paid'
            || (string) $checkoutSession->client_reference_id !== (string) $idClient
        ) {
            throw new RuntimeException('Le paiement Stripe n’a pas pu être vérifié.');
        }

        $bdd->beginTransaction();
        cleanupExpiredReservations($bdd);
        $reservations = lockActiveReservations($bdd, $idClient);

        if ($reservations === []) {
            throw new RuntimeException('Les réservations du panier ont expiré.');
        }

        $commandeRequete = $bdd->prepare(
            'INSERT INTO Commandes (id_art, id_client, quantite, envoi)
            VALUES (:id_art, :id_client, :quantite, FALSE)'
        );
        $confirmationRequete = $bdd->prepare(
            "UPDATE reservations
            SET statut = 'confirmee'
            WHERE id_reservation = :id_reservation AND statut = 'active'"
        );

        foreach ($reservations as $reservation) {
            $commandeRequete->execute([
                'id_art' => (int) $reservation['id_art'],
                'id_client' => $idClient,
                'quantite' => (int) $reservation['quantite'],
            ]);
            $confirmationRequete->execute([
                'id_reservation' => (int) $reservation['id_reservation'],
            ]);
        }

        $bdd->commit();
        unset($_SESSION['panier']);
        $_SESSION['processed_stripe_sessions'][$sessionId] = true;
        $commandeEnregistree = true;
    }
} catch (Throwable $exception) {
    if ($bdd->inTransaction()) {
        $bdd->rollBack();
    }
    error_log($exception->getMessage());
    $erreur = 'La validation du paiement ou l’enregistrement de la commande a échoué.';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Confirmation du paiement">
    <title>Paiement - Frames &amp; cores</title>
    <link rel="stylesheet" href="./assets/css/style.css">
</head>
<body class="formulaire">
    <h1>Paiement</h1>
    <?php if ($commandeEnregistree): ?>
        <p class="form-success">Votre paiement est validé et votre commande a bien été enregistrée.</p>
        <p class="formulaire-link"><a href="./index.php">Retour à l'accueil</a></p>
        <p class="formulaire-link"><a href="./historique.php">Voir mes commandes</a></p>
    <?php else: ?>
        <p class="form-error"><?php echo htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8'); ?></p>
        <p class="formulaire-link"><a href="./panier.php">Retour au panier</a></p>
    <?php endif; ?>
</body>
</html>
