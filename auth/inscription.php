<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/smtp.php';

$erreur = '';
$succes = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = '';
    if (isset($_POST['nom'])) {
        $nom = trim($_POST['nom']);
    }
    $email = '';
    if (isset($_POST['email'])) {
        $email = trim($_POST['email']);
    }
    $mot_de_passe = '';
    if (isset($_POST['mot_de_passe'])) {
        $mot_de_passe = $_POST['mot_de_passe'];
    }

    if ($nom === '' || $email === '' || strlen($mot_de_passe) < 6) {
        $erreur = 'Remplissez tous les champs (mot de passe de 6 caractères minimum).';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreur = 'Adresse e-mail invalide.';
    } else {
        $conn = db_connecter();

        $stmt_verif = mysqli_prepare($conn, "SELECT id FROM utilisateurs WHERE email = ?");
        mysqli_stmt_bind_param($stmt_verif, 's', $email);
        mysqli_stmt_execute($stmt_verif);
        $res_verif = mysqli_stmt_get_result($stmt_verif);

        if (mysqli_fetch_assoc($res_verif)) {
            $erreur = 'Cette adresse e-mail est déjà utilisée.';
        } else {
            $hash = password_hash($mot_de_passe, PASSWORD_DEFAULT);
            $stmt_ins = mysqli_prepare(
                $conn,
                "INSERT INTO utilisateurs (nom, email, mot_de_passe, role) VALUES (?, ?, ?, 'membre')"
            );
            mysqli_stmt_bind_param($stmt_ins, 'sss', $nom, $email, $hash);
            mysqli_stmt_execute($stmt_ins);
            mysqli_stmt_close($stmt_ins);

            $texte_mail = "Bonjour " . $nom . ",\n\nVotre compte sur Faune & Flore de Guyane a bien été créé.";
            smtp_envoyer($email, 'Bienvenue sur Faune et Flore de Guyane', $texte_mail);

            $succes = 'Compte créé. Vous pouvez maintenant vous connecter.';
        }

        mysqli_stmt_close($stmt_verif);
        mysqli_close($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - Faune &amp; Flore de Guyane</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <header>
        <h1>Inscription</h1>
        <nav>
            <a href="../index.php">Espèces</a>
            <a href="../carnet.php">Mon carnet</a>
            <a href="connexion.php">Connexion</a>
            <a href="../admin/index.php">Administration</a>
        </nav>
    </header>

    <main>
        <?php if ($erreur !== ''): ?>
            <p class="message"><?php echo htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <?php if ($succes !== ''): ?>
            <p class="message"><?php echo htmlspecialchars($succes, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <div class="carte">
            <h2>Créer un compte membre</h2>
            <form method="post" action="inscription.php">
                <label for="nom">Nom :</label>
                <input type="text" id="nom" name="nom" required>

                <label for="email">E-mail :</label>
                <input type="email" id="email" name="email" required>

                <label for="mot_de_passe">Mot de passe (6 caractères minimum) :</label>
                <input type="password" id="mot_de_passe" name="mot_de_passe" minlength="6" required>

                <button type="submit">Créer mon compte</button>
            </form>
        </div>
    </main>
</body>
</html>
