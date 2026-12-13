<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/smtp.php';

exiger_connexion();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = (int) $_SESSION['user_id'];
    $email = $_SESSION['email'];
    $nom = $_SESSION['nom'];

    $conn = db_connecter();
    $stmt = mysqli_prepare($conn, "DELETE FROM utilisateurs WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $user_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    mysqli_close($conn);

    $texte_mail = "Bonjour " . $nom . ",\n\nVotre compte sur Faune & Flore de Guyane a été supprimé.";
    smtp_envoyer($email, 'Suppression de votre compte', $texte_mail);

    $_SESSION = [];
    session_destroy();

    header('Location: ../index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Supprimer mon compte - Faune &amp; Flore de Guyane</title>
</head>
<body>
    <h1>Supprimer mon compte</h1>
    <p>Cette action est définitive.</p>
    <form method="post" action="supprimer_compte.php">
        <button type="submit">Confirmer la suppression</button>
    </form>
    <p><a href="../index.php">Annuler</a></p>
</body>
</html>
