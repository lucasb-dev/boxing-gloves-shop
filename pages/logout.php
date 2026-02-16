<?php
/**
 * Page de déconnexion
 * Détruit la session et redirige vers la page d'accueil
 */

session_start();

// Détruire toutes les variables de session
$_SESSION = [];

// Détruire la session
session_destroy();

// Supprimer le cookie de session
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time()-3600, '/');
}

// Redirection vers la page d'accueil
header("Location: ../index.php");
exit();
?>