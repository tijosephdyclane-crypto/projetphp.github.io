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

    if ($action === 'modifier') {
        $id = (int) $_POST['id'];
        $nom = trim($_POST['nom']);
        $role = 'membre';
        if (isset($_POST['role']) && $_POST['role'] === 'admin') {
            $role = 'admin';
        }
        if ($id > 0 && $nom !== '') {
            $stmt = mysqli_prepare($conn, "UPDATE utilisateurs SET nom = ?, role = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'ssi', $nom, $role, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $message = 'Utilisateur mis à jour.';
        }
    } elseif ($action === 'supprimer') {
        $id = (int) $_POST['id'];
        if ($id > 0 && $id !== (int) $_SESSION['user_id']) {
            $stmt = mysqli_prepare($conn, "DELETE FROM utilisateurs WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $message = 'Utilisateur supprimé.';
        } else {
            $message = 'Impossible de supprimer votre propre compte admin actif.';
        }
    }
}

$utilisateurs = [];
$res = mysqli_query($conn, "SELECT id, nom, email, role FROM utilisateurs ORDER BY id ASC");
while ($ligne = mysqli_fetch_assoc($res)) {
    $utilisateurs[] = $ligne;
}
mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gérer les utilisateurs</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <header>
        <h1>Gérer les utilisateurs</h1>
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
            <?php foreach ($utilisateurs as $u): ?>
                <form method="post" action="utilisateurs.php" class="ligne-admin">
                    <input type="hidden" name="id" value="<?php echo (int) $u['id']; ?>">
                    <input type="text" name="nom" value="<?php echo htmlspecialchars($u['nom'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    <span><?php echo htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <select name="role">
                        <option value="membre" <?php if ($u['role'] === 'membre') { echo 'selected'; } ?>>membre</option>
                        <option value="admin" <?php if ($u['role'] === 'admin') { echo 'selected'; } ?>>admin</option>
                    </select>
                    <button type="submit" name="action" value="modifier">Modifier</button>
                    <button type="submit" name="action" value="supprimer">Supprimer</button>
                </form>
            <?php endforeach; ?>
        </section>
    </main>
</body>
</html>
