<?php
require_once __DIR__ . '/config/db.php';

$conn = db_connecter();

$groupe_filtre = '';
if (isset($_GET['groupe'])) {
    $groupe_filtre = trim($_GET['groupe']);
}

$habitat_filtre = 0;
if (isset($_GET['habitat'])) {
    $habitat_filtre = (int) $_GET['habitat'];
}

$groupes = ['mammifère', 'oiseau', 'reptile', 'insecte', 'flore'];
if (!in_array($groupe_filtre, $groupes)) {
    $groupe_filtre = '';
}

$habitats = [];
$res_hab = mysqli_query($conn, "SELECT id, nom FROM habitats ORDER BY nom ASC");
if ($res_hab) {
    while ($ligne = mysqli_fetch_assoc($res_hab)) {
        $habitats[] = $ligne;
    }
}

$sql = "SELECT e.id, e.nom_commun, e.nom_scientifique, e.groupe, e.statut_protection, e.description, e.image_url,
               GROUP_CONCAT(DISTINCT h2.nom ORDER BY h2.nom SEPARATOR ', ') AS liste_habitats
        FROM especes e
        LEFT JOIN espece_habitat eh1 ON eh1.espece_id = e.id
        LEFT JOIN espece_habitat eh2 ON eh2.espece_id = e.id
        LEFT JOIN habitats h2 ON h2.id = eh2.habitat_id
        WHERE 1 = 1";


if ($groupe_filtre !== '') {
    $sql .= " AND e.groupe = ?";
}
if ($habitat_filtre > 0) {
    $sql .= " AND eh1.habitat_id = ?";
}

$sql .= " GROUP BY e.id ORDER BY e.nom_commun ASC";

$stmt = mysqli_prepare($conn, $sql);

if ($groupe_filtre !== '' && $habitat_filtre > 0) {
    mysqli_stmt_bind_param($stmt, 'si', $groupe_filtre, $habitat_filtre);
} elseif ($groupe_filtre !== '') {
    mysqli_stmt_bind_param($stmt, 's', $groupe_filtre);
} elseif ($habitat_filtre > 0) {
    mysqli_stmt_bind_param($stmt, 'i', $habitat_filtre);
}

mysqli_stmt_execute($stmt);
$resultat = mysqli_stmt_get_result($stmt);

$especes = [];
while ($ligne = mysqli_fetch_assoc($resultat)) {
    $especes[] = $ligne;
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faune &amp; Flore de Guyane</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <header>
        <h1>Faune &amp; Flore de Guyane</h1>
        <nav>
            <a href="index.php">Espèces</a>
            <a href="carnet.php">Mon carnet</a>
            <a href="auth/connexion.php">Connexion</a>
            <a href="admin/index.php">Administration</a>
        </nav>
    </header>

    <main>
        <form method="get" action="index.php">
            <label for="groupe">Groupe :</label>
            <select id="groupe" name="groupe">
                <option value="">Tous</option>
                <?php foreach ($groupes as $g): ?>
                    <option value="<?php echo htmlspecialchars($g, ENT_QUOTES, 'UTF-8'); ?>"
                        <?php if ($groupe_filtre === $g) { echo 'selected'; } ?>>
                        <?php echo htmlspecialchars(ucfirst($g), ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="habitat">Habitat :</label>
            <select id="habitat" name="habitat">
                <option value="0">Tous</option>
                <?php foreach ($habitats as $hab): ?>
                    <option value="<?php echo (int) $hab['id']; ?>"
                        <?php if ($habitat_filtre === (int) $hab['id']) { echo 'selected'; } ?>>
                        <?php echo htmlspecialchars($hab['nom'], ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit">Filtrer</button>
        </form>

        <section>
            <?php if (count($especes) === 0): ?>
                <p>Aucune espèce trouvée.</p>
            <?php else: ?>
                <?php foreach ($especes as $esp): ?>
                    <article>
                        <?php
                        $chemin_photo = '';
                        if (isset($esp['image_url'])) {
                            $chemin_photo = trim($esp['image_url']);
                        }
                        if ($chemin_photo !== '' && strpos($chemin_photo, 'assets/images/') === 0 && file_exists(__DIR__ . '/' . $chemin_photo)):
                        ?>
                            <img class="photo-espece"
                                 src="<?php echo htmlspecialchars($chemin_photo, ENT_QUOTES, 'UTF-8'); ?>"
                                 alt="<?php echo htmlspecialchars($esp['nom_commun'], ENT_QUOTES, 'UTF-8'); ?>">
                        <?php endif; ?>

                        <h2><?php echo htmlspecialchars($esp['nom_commun'], ENT_QUOTES, 'UTF-8'); ?></h2>
                        <p><em><?php echo htmlspecialchars($esp['nom_scientifique'], ENT_QUOTES, 'UTF-8'); ?></em></p>
                        <p>
                            Groupe : <?php echo htmlspecialchars(ucfirst($esp['groupe']), ENT_QUOTES, 'UTF-8'); ?> |
                            Statut : <?php echo htmlspecialchars($esp['statut_protection'], ENT_QUOTES, 'UTF-8'); ?>
                        </p>
                        <p>
                            Habitats :
                            <?php
                            if ($esp['liste_habitats'] !== null) {
                                echo htmlspecialchars($esp['liste_habitats'], ENT_QUOTES, 'UTF-8');
                            } else {
                                echo 'Non renseigné';
                            }
                            ?>
                        </p>
                        <p><?php echo htmlspecialchars($esp['description'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
