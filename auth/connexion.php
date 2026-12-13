<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = '';
    if (isset($_POST['email'])) {
        $email = trim($_POST['email']);
    }
    $mot_de_passe = '';
    if (isset($_POST['mot_de_passe'])) {
        $mot_de_passe = $_POST['mot_de_passe'];
    }

    if ($email === '' || $mot_de_passe === '') {
        $erreur = 'Veuillez saisir votre e-mail et votre mot de passe.';
    } else {
        $conn = db_connecter();
        $stmt = mysqli_prepare($conn, "SELECT id, nom, email, mot_de_passe, role FROM utilisateurs WHERE email = ?");
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $resultat = mysqli_stmt_get_result($stmt);
        $utilisateur = mysqli_fetch_assoc($resultat);

        if ($utilisateur && password_verify($mot_de_passe, $utilisateur['mot_de_passe'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $utilisateur['id'];
            $_SESSION['nom'] = $utilisateur['nom'];
            $_SESSION['email'] = $utilisateur['email'];
            $_SESSION['role'] = $utilisateur['role'];

            mysqli_stmt_close($stmt);
            mysqli_close($conn);
            header('Location: ../index.php');
            exit;
        } else {
            $erreur = 'Identifiants incorrects.';
        }

        mysqli_stmt_close($stmt);
        mysqli_close($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion - Faune &amp; Flore de Guyane</title>
</head>
<body>
    <h1>Connexion</h1>
    <nav>
        <a href="../index.php">Espèces</a>
        <a href="inscription.php">Inscription</a>
    </nav>

    <?php if (est_connecte()): ?>
        <p>Connecté en tant que <?php echo htmlspecialchars($_SESSION['nom'], ENT_QUOTES, 'UTF-8'); ?>.</p>
        <p>
            <a href="deconnexion.php">Se déconnecter</a> |
            <a href="supprimer_compte.php">Supprimer mon compte</a>
        </p>
    <?php endif; ?>

    <?php if ($erreur !== ''): ?>
        <p><strong><?php echo htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8'); ?></strong></p>
    <?php endif; ?>

    <form method="post" action="connexion.php">
        <label for="email">E-mail :</label>
        <input type="email" id="email" name="email" required>

        <label for="mot_de_passe">Mot de passe :</label>
        <input type="password" id="mot_de_passe" name="mot_de_passe" required>

        <button type="submit">Se connecter</button>
    </form>
</body>
</html>
