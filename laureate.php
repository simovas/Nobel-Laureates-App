<?php
session_start();

require_once('../../config.php');

$db = connectDatabase($hostname, $database, $username, $password);


if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Neplatné ID laureáta.");
}
$laureate_id = $_GET['id'];

$query = "SELECT 
            l.fullname, 
            COALESCE(l.organisation, '') AS organisation, 
            l.sex, l.birth_year, l.death_year,
            GROUP_CONCAT(DISTINCT p.year ORDER BY p.year DESC SEPARATOR ', ') AS years,
            GROUP_CONCAT(DISTINCT p.category ORDER BY p.category SEPARATOR ', ') AS categories,
            GROUP_CONCAT(DISTINCT c.country_name ORDER BY c.country_name SEPARATOR ', ') AS countries
          FROM laureates l
          JOIN laureates_prizes lp ON l.id = lp.laureate_id
          JOIN prizes p ON lp.prize_id = p.id
          JOIN laureates_countries lc ON l.id = lc.laureate_id
          JOIN countries c ON lc.country_id = c.id
          WHERE l.id = ?
          GROUP BY l.id";

$stmt = $db->prepare($query);
$stmt->execute([$laureate_id]);
$laureate = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$laureate) {
    die("Laureát neexistuje.");
}

$laureateName = !empty($laureate['fullname']) ? $laureate['fullname'] : $laureate['organisation'];

$birthYear = $laureate['birth_year'] ? htmlspecialchars($laureate['birth_year']) : 'Neznáme';
$deathYear = $laureate['death_year'] ? htmlspecialchars($laureate['death_year']) : 'žijúci';
$yearsLived = ($laureate['death_year']) ? "$birthYear – $deathYear" : "$birthYear (žijúci)";


$query = "SELECT 
            p.year, 
            p.category, 
            COALESCE(p.contrib_sk, '') AS contrib_sk, 
            COALESCE(p.contrib_en, '') AS contrib_en, 
            COALESCE(d.language_sk, '') AS language_sk, 
            COALESCE(d.language_en, '') AS language_en, 
            COALESCE(d.genre_sk, '') AS genre_sk, 
            COALESCE(d.genre_en, '') AS genre_en
          FROM prizes p
          JOIN laureates_prizes lp ON p.id = lp.prize_id
          LEFT JOIN prize_details d ON p.details_id = d.id  
          WHERE lp.laureate_id = ?
          ORDER BY p.year DESC";

$stmt = $db->prepare($query);
$stmt->execute([$laureate_id]);
$prizes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="sk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($laureateName) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="./styles/style.css">
</head>
<body>

    <?php include './components/navbar.php'; ?>
    <div class="container mt-4">
        <h2><?= htmlspecialchars($laureateName) ?></h2>
        
        <?php if (!empty($laureate['sex'])): ?>
            <p><strong>Pohlavie:</strong> <?= htmlspecialchars($laureate['sex']) ?></p>
        <?php endif; ?>

        <p><strong>Dátum narodenia a úmrtia:</strong> <?= $yearsLived ?></p>
        <p><strong>Krajiny:</strong> <?= htmlspecialchars($laureate['countries']) ?></p>

        <h3 class="mt-4"> Udelené ceny</h3>

        <?php if (empty($prizes)): ?>
            <p>Tento laureát zatiaľ nemá evidované žiadne ceny.</p>
        <?php else: ?>
            <div class="row">
                <?php foreach ($prizes as $prize): ?>
                    <div class="col-md-6">
                        <div class="card mb-3">
                            <div class="card-body">
                                <h5 class="card-title"><?= htmlspecialchars($prize['category']) ?> (<?= htmlspecialchars($prize['year']) ?>)</h5>
                                
                                <?php if (!empty($prize['contrib_sk']) || !empty($prize['contrib_en'])): ?>
                                <p class="card-text"><strong>Prínos:</strong></p>
                                <?php if (!empty($prize['contrib_sk'])): ?>
                                    <p><?= htmlspecialchars($prize['contrib_sk']) ?></p>
                                <?php endif; ?>
                                <?php if (!empty($prize['contrib_en'])): ?>
                                    <p><em>(EN) <?= htmlspecialchars($prize['contrib_en']) ?></em></p>
                                <?php endif; ?>
                            <?php endif; ?>

                            <?php if (!empty($prize['genre_sk']) || !empty($prize['genre_en'])): ?>
                                <p class="card-text"><strong>Žáner:</strong></p>
                                <?php if (!empty($prize['genre_sk'])): ?>
                                    <p><?= htmlspecialchars($prize['genre_sk']) ?></p>
                                <?php endif; ?>
                                <?php if (!empty($prize['genre_en'])): ?>
                                    <p><em>(EN) <?= htmlspecialchars($prize['genre_en']) ?></em></p>
                                <?php endif; ?>
                            <?php endif; ?>

                            <?php if (!empty($prize['language_sk']) || !empty($prize['language_en'])): ?>
                                <p class="card-text"><strong>Jazyk:</strong></p>
                                <?php if (!empty($prize['language_sk'])): ?>
                                    <p><?= htmlspecialchars($prize['language_sk']) ?></p>
                                <?php endif; ?>
                                <?php if (!empty($prize['language_en'])): ?>
                                    <p><em>(EN) <?= htmlspecialchars($prize['language_en']) ?></em></p>
                                <?php endif; ?>
                            <?php endif; ?>

                                
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <a href="index.php" class="btn btn-primary mt-4">Späť na úvodnú stránku</a>
    </div>

</body>
</html>
