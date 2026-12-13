<?php
require_once __DIR__ . '/config/config.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, '', DB_PORT);
    mysqli_set_charset($conn, 'utf8mb4');

    $db_name = mysqli_real_escape_string($conn, DB_NAME);
    mysqli_query(
        $conn,
        "CREATE DATABASE IF NOT EXISTS `{$db_name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
    );
    mysqli_select_db($conn, DB_NAME);

    $requetes_tables = [
        "CREATE TABLE IF NOT EXISTS utilisateurs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nom VARCHAR(100) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            mot_de_passe VARCHAR(255) NOT NULL,
            role ENUM('membre', 'admin') NOT NULL DEFAULT 'membre',
            cree_le TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS especes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nom_commun VARCHAR(120) NOT NULL,
            nom_scientifique VARCHAR(150) NOT NULL,
            groupe ENUM('mammifère', 'oiseau', 'reptile', 'insecte', 'flore') NOT NULL,
            statut_protection VARCHAR(100) NOT NULL,
            description TEXT NOT NULL,
            image_url VARCHAR(255) DEFAULT ''
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS habitats (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nom VARCHAR(100) NOT NULL UNIQUE
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS espece_habitat (
            espece_id INT NOT NULL,
            habitat_id INT NOT NULL,
            PRIMARY KEY (espece_id, habitat_id),
            CONSTRAINT fk_eh_espece FOREIGN KEY (espece_id) REFERENCES especes(id) ON DELETE CASCADE,
            CONSTRAINT fk_eh_habitat FOREIGN KEY (habitat_id) REFERENCES habitats(id) ON DELETE CASCADE
        ) ENGINE=InnoDB"
    ];

    foreach ($requetes_tables as $sql) {
        mysqli_query($conn, $sql);
    }

    $admin_nom = 'Administrateur';
    $admin_email = 'admin@faune-guyane.local';
    $admin_hash = password_hash('AdminGuyane2026!', PASSWORD_DEFAULT);

    $stmt_admin = mysqli_prepare(
        $conn,
        "INSERT IGNORE INTO utilisateurs (nom, email, mot_de_passe, role) VALUES (?, ?, ?, 'admin')"
    );
    mysqli_stmt_bind_param($stmt_admin, 'sss', $admin_nom, $admin_email, $admin_hash);
    mysqli_stmt_execute($stmt_admin);
    mysqli_stmt_close($stmt_admin);

    $habitats = ['Mangrove', 'Forêt primaire', 'Savane côtière', 'Plage de ponte', 'Crique'];
    $stmt_hab = mysqli_prepare($conn, "INSERT IGNORE INTO habitats (nom) VALUES (?)");
    foreach ($habitats as $hab) {
        mysqli_stmt_bind_param($stmt_hab, 's', $hab);
        mysqli_stmt_execute($stmt_hab);
    }
    mysqli_stmt_close($stmt_hab);

    $habitat_ids = [];
    $res_hab = mysqli_query($conn, "SELECT id, nom FROM habitats");
    while ($row = mysqli_fetch_assoc($res_hab)) {
        $habitat_ids[$row['nom']] = (int) $row['id'];
    }

    $res_count = mysqli_query($conn, "SELECT COUNT(*) AS total FROM especes");
    $count_row = mysqli_fetch_assoc($res_count);

    if ((int) $count_row['total'] === 0) {
        $especes = [
    [
        'Ibis rouge',
        'Eudocimus ruber',
        'oiseau',
        'Protégé',
        'Échassier emblématique du littoral guyanais, observable en groupes dans les vasières et mangroves.',
        'assets/images/ibis-rouge.jpg',
        ['Mangrove', 'Savane côtière']
    ],
    [
        'Tortue luth',
        'Dermochelys coriacea',
        'reptile',
        'Protégé',
        'Plus grande tortue marine au monde, venant pondre sur les plages du littoral comme à Awala-Yalimapo.',
        'assets/images/tortue-luth.jpg',
        ['Plage de ponte']
    ],
    [
        'Morpho bleu',
        'Morpho menelaus',
        'insecte',
        'Surveillé',
        'Papillon diurne aux ailes bleu métallique, fréquent le long des layons forestiers et des criques.',
        'assets/images/morpho-bleu.jpg',
        ['Forêt primaire', 'Crique']
    ],
    [
        'Fromager',
        'Ceiba pentandra',
        'flore',
        'Patrimonial',
        'Arbre géant à contreforts imposants, repère majeur de la canopée en forêt primaire.',
        'assets/images/fromager.jpg',
        ['Forêt primaire']
    ]
];

$stmt_esp = mysqli_prepare(
    $conn,
    "INSERT INTO especes (nom_commun, nom_scientifique, groupe, statut_protection, description, image_url) VALUES (?, ?, ?, ?, ?, ?)"
);
$stmt_lien = mysqli_prepare(
    $conn,
    "INSERT IGNORE INTO espece_habitat (espece_id, habitat_id) VALUES (?, ?)"
);

foreach ($especes as $esp) {
    mysqli_stmt_bind_param($stmt_esp, 'ssssss', $esp[0], $esp[1], $esp[2], $esp[3], $esp[4], $esp[5]);
    mysqli_stmt_execute($stmt_esp);
    $espece_id = (int) mysqli_insert_id($conn);

    foreach ($esp[6] as $nom_hab) {
        if (isset($habitat_ids[$nom_hab])) {
            $hab_id = $habitat_ids[$nom_hab];
            mysqli_stmt_bind_param($stmt_lien, 'ii', $espece_id, $hab_id);
            mysqli_stmt_execute($stmt_lien);
        }
    }
}

mysqli_stmt_close($stmt_esp);
mysqli_stmt_close($stmt_lien);

    }
    $images_depart = [
    'Ibis rouge' => 'assets/images/ibis-rouge.jpg',
    'Tortue luth' => 'assets/images/tortue-luth.jpg',
    'Morpho bleu' => 'assets/images/morpho-bleu.jpg',
    'Fromager' => 'assets/images/fromager.jpg'
];

$stmt_img = mysqli_prepare($conn, "UPDATE especes SET image_url = ? WHERE nom_commun = ? AND (image_url IS NULL OR image_url = '')");
foreach ($images_depart as $nom_esp => $chemin_img) {
    mysqli_stmt_bind_param($stmt_img, 'ss', $chemin_img, $nom_esp);
    mysqli_stmt_execute($stmt_img);
}
mysqli_stmt_close($stmt_img);

    mysqli_close($conn);
    echo 'Installation terminée. Compte admin : admin@faune-guyane.local / AdminGuyane2026!';
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    echo 'Erreur lors de l’installation : ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
}
