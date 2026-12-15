<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
exiger_admin();

$conn = db_connecter();
$groupes = ['mammifère', 'oiseau', 'reptile', 'insecte', 'flore'];
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = '';
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
    }

    if ($action === 'ajouter' || $action === 'modifier') {
        $nom_commun = trim($_POST['nom_commun']);
        $nom_scientifique = trim($_POST['nom_scientifique']);
        $groupe = $_POST['groupe'];
        $statut = trim($_POST['statut_protection']);
        $description = trim($_POST['description']);
        $image_url = '';
        if (isset($_POST['image_url'])) {
            $image_url = trim($_POST['image_url']);
        }
        $habitats_choisis = [];
        if (isset($_POST['habitats']) && is_array($_POST['habitats'])) {
            $habitats_choisis = $_POST['habitats'];
        }

        if ($nom_commun !== '' && in_array($groupe, $groupes)) {
            if ($action === 'ajouter') {
                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO especes (nom_commun, nom_scientifique, groupe, statut_protection, description, image_url) VALUES (?, ?, ?, ?, ?, ?)"
                );
                mysqli_stmt_bind_param($stmt, 'ssssss', $nom_commun, $nom_scientifique, $groupe, $statut, $description, $image_url);
                mysqli_stmt_execute($stmt);
                $espece_id = (int) mysqli_insert_id($conn);
                mysqli_stmt_close($stmt);
                $message = 'Espèce ajoutée.';
            } else {
                $espece_id = (int) $_POST['id'];
                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE especes SET nom_commun = ?, nom_scientifique = ?, groupe = ?, statut_protection = ?, description = ?, image_url = ? WHERE id = ?"
                );
                mysqli_stmt_bind_param($stmt, 'ssssssi', $nom_commun, $nom_scientifique, $groupe, $statut, $description, $image_url, $espece_id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                $stmt_del = mysqli_prepare($conn, "DELETE FROM espece_habitat WHERE espece_id = ?");
                mysqli_stmt_bind_param($stmt_del, 'i', $espece_id);
                mysqli_stmt_execute($stmt_del);
                mysqli_stmt_close($stmt_del);
                $message = 'Espèce modifiée.';
            }

            $stmt_lien = mysqli_prepare($conn, "INSERT IGNORE INTO espece_habitat (espece_id, habitat_id) VALUES (?, ?)");
            foreach ($habitats_choisis as $hab_id_brut) {
                $hab_id = (int) $hab_id_brut;
                if ($hab_id > 0) {
                    mysqli_stmt_bind_param($stmt_lien, 'ii', $espece_id, $hab_id);
                    mysqli_stmt_execute($stmt_lien);
                }
            }
            mysqli_stmt_close($stmt_lien);
        }
    } elseif ($action === 'supprimer') {
        $id = (int) $_POST['id'];
        if ($id > 0) {
            $stmt = mysqli_prepare($conn, "DELETE FROM especes WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $message = 'Espèce supprimée.';
        }
    }
}

$habitats = [];
$res_hab = mysqli_query($conn, "SELECT id, nom FROM habitats ORDER BY nom ASC");
while ($ligne = mysqli_fetch_assoc($res_hab)) {
    $habitats[] = $ligne;
}

$especes = [];
$res_esp = mysqli_query($conn, "SELECT * FROM especes ORDER BY nom_commun ASC");
while ($ligne = mysqli_fetch_assoc($res_esp)) {
    $ligne['habitats_ids'] = [];
    $stmt_h = mysqli_prepare($conn, "SELECT habitat_id FROM espece_habitat WHERE espece_id = ?");
    $eid = (int) $ligne['id'];
    mysqli_stmt_bind_param($stmt_h, 'i', $eid);
    mysqli_stmt_execute($stmt_h);
    $res_h = mysqli_stmt_get_result($stmt_h);
    while ($h = mysqli_fetch_assoc($res_h)) {
        $ligne['habitats_ids'][] = (int) $h['habitat_id'];
    }
    mysqli_stmt_close($stmt_h);
    $especes[] = $ligne;
}
mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gérer les espèces</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <header>
        <h1>Gérer les espèces</h1>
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
            <h2>Ajouter une espèce</h2>
            <form method="post" action="especes.php">
                <input type="hidden" name="action" value="ajouter">
                <input type="text" name="nom_commun" placeholder="Nom commun" required>
                <input type="text" name="nom_scientifique" placeholder="Nom scientifique" required>
                <select name="groupe">
                    <?php foreach ($groupes as $g): ?>
                        <option value="<?php echo htmlspecialchars($g, ENT_QUOTES, 'UTF-8'); ?>">
                            <?php echo htmlspecialchars(ucfirst($g), ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <input type="text" name="statut_protection" placeholder="Statut (ex. Protégé)" required>
                <input type="text" name="image_url" placeholder="assets/images/nom-fichier.jpg">
                <textarea name="description" rows="3" placeholder="Description" required></textarea>
                <div>
                    <?php foreach ($habitats as $hab): ?>
                        <label>
                            <input type="checkbox" name="habitats[]" value="<?php echo (int) $hab['id']; ?>">
                            <?php echo htmlspecialchars($hab['nom'], ENT_QUOTES, 'UTF-8'); ?>
                        </label>
                    <?php endforeach; ?>
                </div>
                <button type="submit">Ajouter</button>
            </form>
        </section>

        <?php foreach ($especes as $esp): ?>
            <?php
            $image_actuelle = '';
            if (isset($esp['image_url'])) {
                $image_actuelle = $esp['image_url'];
            }
            ?>
            <section class="carte">
                <form method="post" action="especes.php">
                    <input type="hidden" name="id" value="<?php echo (int) $esp['id']; ?>">
                    <input type="text" name="nom_commun" value="<?php echo htmlspecialchars($esp['nom_commun'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    <input type="text" name="nom_scientifique" value="<?php echo htmlspecialchars($esp['nom_scientifique'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    <select name="groupe">
                        <?php foreach ($groupes as $g): ?>
                            <option value="<?php echo htmlspecialchars($g, ENT_QUOTES, 'UTF-8'); ?>"
                                <?php if ($esp['groupe'] === $g) { echo 'selected'; } ?>>
                                <?php echo htmlspecialchars(ucfirst($g), ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" name="statut_protection" value="<?php echo htmlspecialchars($esp['statut_protection'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    <input type="text" name="image_url" value="<?php echo htmlspecialchars($image_actuelle, ENT_QUOTES, 'UTF-8'); ?>" placeholder="assets/images/nom-fichier.jpg">
                    <textarea name="description" rows="2" required><?php echo htmlspecialchars($esp['description'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                    <div>
                        <?php foreach ($habitats as $hab): ?>
                            <label>
                                <input type="checkbox" name="habitats[]" value="<?php echo (int) $hab['id']; ?>"
                                    <?php if (in_array((int) $hab['id'], $esp['habitats_ids'])) { echo 'checked'; } ?>>
                                <?php echo htmlspecialchars($hab['nom'], ENT_QUOTES, 'UTF-8'); ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <button type="submit" name="action" value="modifier">Modifier</button>
                    <button type="submit" name="action" value="supprimer">Supprimer</button>
                </form>
            </section>
        <?php endforeach; ?>
    </main>
</body>
</html>
