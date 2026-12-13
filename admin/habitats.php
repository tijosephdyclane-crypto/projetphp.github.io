<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
exiger_admin();

$conn = db_connecter();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = '';
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
    }

    if ($action === 'ajouter') {
        $nom = trim($_POST['nom']);
        if ($nom !== '') {
            $stmt = mysqli_prepare($conn, "INSERT IGNORE INTO habitats (nom) VALUES (?)");
            mysqli_stmt_bind_param($stmt, 's', $nom);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $message = 'Habitat ajouté.';
        }
    } elseif ($action === 'modifier') {
        $id = (int) $_POST['id'];
        $nom = trim($_POST['nom']);
        if ($id > 0 && $nom !== '') {
            $stmt = mysqli_prepare($conn, "UPDATE habitats SET nom = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'si', $nom, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $message = 'Habitat modifié.';
        }
    } elseif ($action === 'supprimer') {
        $id = (int) $_POST['id'];
        if ($id > 0) {
            $stmt = mysqli_prepare($conn, "DELETE FROM habitats WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $message = 'Habitat supprimé.';
        }
    }
}

$habitats = [];
$res = mysqli_query($conn, "SELECT id, nom FROM habitats ORDER BY nom ASC");
while ($ligne = mysqli_fetch_assoc($res)) {
    $habitats[] = $ligne;
}
mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gérer les habitats</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <header>
        <h1>Gérer les habitats</h1>
        <nav>
            <a href="index.php">Tableau de bord</a>
            <a href="especes.php">Espèces</a>
            <a href="habitats.php">Habitats</a>
            <a href="utilisateurs.php">Utilisateurs</a>
            <a href="../index.php">Site public</a>
        </nav>
    </header>

    <main>
        <?php if ($message !== ''): ?>
            <p class="message"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <section class="carte">
            <h2>Ajouter un habitat</h2>
            <form method="post" action="habitats.php">
                <input type="hidden" name="action" value="ajouter">
                <input type="text" name="nom" placeholder="Nom de l'habitat" required>
                <button type="submit">Ajouter</button>
            </form>
        </section>

        <section class="carte">
            <h2>Liste des habitats</h2>
            <?php foreach ($habitats as $hab): ?>
                <form method="post" action="habitats.php" class="ligne-admin">
                    <input type="hidden" name="id" value="<?php echo (int) $hab['id']; ?>">
                    <input type="text" name="nom" value="<?php echo htmlspecialchars($hab['nom'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    <button type="submit" name="action" value="modifier">Modifier</button>
                    <button type="submit" name="action" value="supprimer">Supprimer</button>
                </form>
            <?php endforeach; ?>
        </section>
    </main>
</body>
</html>
