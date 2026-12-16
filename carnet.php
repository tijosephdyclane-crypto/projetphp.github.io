<?php
require_once __DIR__ . '/config/db.php';

$nom_cookie = 'carnet_observations';
$duree_cookie = time() + (30 * 24 * 60 * 60);

$carnet = [];
if (isset($_COOKIE[$nom_cookie])) {
    $donnees_decodees = json_decode($_COOKIE[$nom_cookie], true);
    if (is_array($donnees_decodees)) {
        $carnet = $donnees_decodees;
    }
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = '';
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
    }

    if ($action === 'ajouter') {
        $espece_id = 0;
        if (isset($_POST['espece_id'])) {
            $espece_id = (int) $_POST['espece_id'];
        }
        $lieu = '';
        if (isset($_POST['lieu'])) {
            $lieu = trim($_POST['lieu']);
        }
        $note = '';
        if (isset($_POST['note'])) {
            $note = trim($_POST['note']);
        }

        if ($espece_id > 0 && $lieu !== '') {
            $cle = (string) $espece_id;
            $carnet[$cle] = [
                'espece_id' => $espece_id,
                'lieu' => $lieu,
                'note' => $note
            ];
            setcookie($nom_cookie, json_encode($carnet), $duree_cookie, '/');
            $message = 'Observation ajoutée au carnet.';
        }
    } elseif ($action === 'modifier') {
        $espece_id = 0;
        if (isset($_POST['espece_id'])) {
            $espece_id = (int) $_POST['espece_id'];
        }
        $lieu = '';
        if (isset($_POST['lieu'])) {
            $lieu = trim($_POST['lieu']);
        }
        $note = '';
        if (isset($_POST['note'])) {
            $note = trim($_POST['note']);
        }

        $cle = (string) $espece_id;
        if (isset($carnet[$cle]) && $lieu !== '') {
            $carnet[$cle]['lieu'] = $lieu;
            $carnet[$cle]['note'] = $note;
            setcookie($nom_cookie, json_encode($carnet), $duree_cookie, '/');
            $message = 'Observation modifiée.';
        }
    } elseif ($action === 'supprimer') {
        $espece_id = 0;
        if (isset($_POST['espece_id'])) {
            $espece_id = (int) $_POST['espece_id'];
        }

        $cle = (string) $espece_id;
        if (isset($carnet[$cle])) {
            unset($carnet[$cle]);
            if (count($carnet) === 0) {
                setcookie($nom_cookie, '', time() - 3600, '/');
            } else {
                setcookie($nom_cookie, json_encode($carnet), $duree_cookie, '/');
            }
            $message = 'Observation supprimée du carnet.';
        }
    }
}

$conn = db_connecter();
$especes = [];
$noms_especes = [];

$res = mysqli_query($conn, "SELECT id, nom_commun FROM especes ORDER BY nom_commun ASC");
if ($res) {
    while ($ligne = mysqli_fetch_assoc($res)) {
        $especes[] = $ligne;
        $noms_especes[(int) $ligne['id']] = $ligne['nom_commun'];
    }
}
mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon carnet d'observation - Faune &amp; Flore de Guyane</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <header>
        <h1>Mon carnet d'observation</h1>
        <nav>
            <a href="index.php">Espèces</a>
            <a href="carnet.php">Mon carnet</a>
            <a href="auth/connexion.php">Connexion</a>
            <a href="admin/index.php">Administration</a>
        </nav>
    </header>

    <main>
        <?php if ($message !== ''): ?>
            <p class="message"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <div class="carte">
            <h2>Ajouter une observation</h2>
            <form method="post" action="carnet.php">
                <input type="hidden" name="action" value="ajouter">

                <label for="espece_id">Espèce :</label>
                <select id="espece_id" name="espece_id" required>
                    <?php foreach ($especes as $esp): ?>
                        <option value="<?php echo (int) $esp['id']; ?>">
                            <?php echo htmlspecialchars($esp['nom_commun'], ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="lieu">Lieu (ex. Montabo, Kaw) :</label>
                <input type="text" id="lieu" name="lieu" required>

                <label for="note">Note :</label>
                <input type="text" id="note" name="note">

                <button type="submit">Ajouter</button>
            </form>
        </div>

        <section>
            <?php if (count($carnet) === 0): ?>
                <div class="carte">
                    <h2>Mes observations enregistrées</h2>
                    <p>Votre carnet est vide.</p>
                </div>
            <?php else: ?>
                <?php foreach ($carnet as $entree): ?>
                    <?php
                    $id_esp = (int) $entree['espece_id'];
                    $nom_esp = 'Espèce #' . $id_esp;
                    if (isset($noms_especes[$id_esp])) {
                        $nom_esp = $noms_especes[$id_esp];
                    }
                    ?>
                    <div class="carte">
                        <h2><?php echo htmlspecialchars($nom_esp, ENT_QUOTES, 'UTF-8'); ?></h2>

                        <form method="post" action="carnet.php">
                            <input type="hidden" name="espece_id" value="<?php echo $id_esp; ?>">

                            <label>Lieu :</label>
                            <input type="text" name="lieu" value="<?php echo htmlspecialchars($entree['lieu'], ENT_QUOTES, 'UTF-8'); ?>" required>

                            <label>Note :</label>
                            <input type="text" name="note" value="<?php echo htmlspecialchars($entree['note'], ENT_QUOTES, 'UTF-8'); ?>">

                            <button type="submit" name="action" value="modifier">Modifier</button>
                            <button type="submit" name="action" value="supprimer">Supprimer</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
