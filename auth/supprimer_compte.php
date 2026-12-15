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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supprimer mon compte - Faune &amp; Flore de Guyane</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <header>
        <h1>Supprimer mon compte</h1>
        <nav>
            <a href="../index.php">Espèces</a>
            <a href="../carnet.php">Mon carnet</a>
            <a href="connexion.php">Mon compte</a>
        </nav>
    </header>

    <main>
        <div class="carte">
            <h2>Confirmation requise</h2>
            <p>La suppression du compte <strong><?php echo htmlspecialchars($_SESSION['email'], ENT_QUOTES, 'UTF-8'); ?></strong> est définitive.</p>
            <form method="post" action="supprimer_compte.php">
                <button type="submit" name="action" value="supprimer">Confirmer la suppression</button>
            </form>
            <p><a href="../index.php">Annuler et revenir aux espèces</a></p>
        </div>
    </main>
</body>
</html>
