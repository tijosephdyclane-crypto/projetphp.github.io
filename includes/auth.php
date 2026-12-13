<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function est_connecte()
{
    if (isset($_SESSION['user_id'])) {
        return true;
    }
    return false;
}

function est_admin()
{
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
        return true;
    }
    return false;
}

function exiger_connexion()
{
    if (!est_connecte()) {
        header('Location: ../auth/connexion.php');
        exit;
    }
}

function exiger_admin()
{
    if (!est_connecte() || !est_admin()) {
        http_response_code(403);
        echo 'Accès refusé : section réservée aux administrateurs.';
        exit;
    }
}
