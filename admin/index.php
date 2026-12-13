<?php
require_once __DIR__ . '/../includes/auth.php';
exiger_admin();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Administration - Faune &amp; Flore de Guyane</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <header>
        <h1>Administration</h1>
        <nav>
            <a href="../index.php">Retour au site</a>
            <a href="especes.php">Gérer les espèces</a>
            <a href="habitats.php">Gérer les habitats</a>
            <a href="utilisateurs.php">Gérer les utilisateurs</a>
            <a href="../auth/deconnexion.php">Déconnexion</a>
        </nav>
    </header>

    <main>
        <p>Bienvenue, <?php echo htmlspecialchars($_SESSION['nom'], ENT_QUOTES, 'UTF-8'); ?>.</p>
        <ul>
            <li><a href="especes.php">CRUD Espèces (et liaisons habitats)</a></li>
            <li><a href="habitats.php">CRUD Habitats</a></li>
            <li><a href="utilisateurs.php">CRUD Utilisateurs</a></li>
        </ul>
    </main>
</body>
</html>
