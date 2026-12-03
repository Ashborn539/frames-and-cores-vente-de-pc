<?php
declare(strict_types=1);

// Duree de retention des messages en minutes
const CHAT_MESSAGE_LIFETIME_MINUTES = 10;

// Recupere la duree de retention active en minutes
function getChatMessageLifetimeMinutes(): int
{
    return max(1, CHAT_MESSAGE_LIFETIME_MINUTES);
}

// Supprime les messages plus vieux que la retention definie
function purgeExpiredChatMessages(PDO $bdd): int
{
    $minutes = getChatMessageLifetimeMinutes();
    $requete = $bdd->prepare("DELETE FROM `chat_messages` WHERE `date_envoi` < NOW() - INTERVAL :minutes MINUTE");
    $requete->bindValue(':minutes', $minutes, PDO::PARAM_INT);
    $requete->execute();
    return $requete->rowCount();
}
