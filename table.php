<?php
require_once('../../config.php');
$db = connectDatabase($hostname, $database, $username, $password);

// Načítanie údajov
$query = "SELECT 
            l.id AS laureate_id, 
            COALESCE(NULLIF(l.fullname, ''), l.organisation) AS laureate_name, 
            GROUP_CONCAT(DISTINCT p.year ORDER BY p.year DESC SEPARATOR ', ') AS years,
            GROUP_CONCAT(DISTINCT p.category ORDER BY p.category SEPARATOR ', ') AS categories,
            GROUP_CONCAT(DISTINCT c.country_name ORDER BY c.country_name SEPARATOR ', ') AS countries
          FROM laureates l
          JOIN laureates_prizes lp ON l.id = lp.laureate_id
          JOIN prizes p ON lp.prize_id = p.id
          JOIN laureates_countries lc ON l.id = lc.laureate_id
          JOIN countries c ON lc.country_id = c.id
          GROUP BY l.id
          ORDER BY MIN(p.year) DESC";

$stmt = $db->prepare($query);
$stmt->execute();
$laureates = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Extrahovanie unikátnych rokov a kategórií
$allYears = [];
$allCategories = [];

foreach ($laureates as $laureate) {
    $allYears = array_merge($allYears, explode(', ', $laureate['years']));
    $allCategories = array_merge($allCategories, explode(', ', $laureate['categories']));
}

// Odstránenie duplicít a zoradenie
$allYears = array_unique($allYears);
$allCategories = array_unique($allCategories);
sort($allYears);
sort($allCategories);

?>

<!DOCTYPE html>
<html lang="sk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nobeloví laureáti</title>

    <!-- Bootstrap & DataTables -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <style>
        body { padding: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 8px; border: 1px solid #ddd; text-align: left; }
        th { background-color: #f4f4f4; }
    </style>
</head>
<body>




    <div class="container mt-4">
        <p class="lead">
            Stránka poskytuje prehľad o nositeľoch Nobelových cien s možnosťou vyhľadávania a filtrovania.
        </p>

        <!-- Filtre -->
        <div class="mb-3">
            <label for="filterYear" class="form-label">Filter podľa roku:</label>
            <select id="filterYear" class="form-select">
                <option value="">Všetky roky</option>
                <?php foreach ($allYears as $year): ?>
                    <option value="<?= htmlspecialchars($year) ?>"><?= htmlspecialchars($year) ?></option>
                <?php endforeach; ?>
            </select>

            <label for="filterCategory" class="form-label mt-2">Filter podľa kategórie:</label>
            <select id="filterCategory" class="form-select">
                <option value="">Všetky kategórie</option>
                <?php foreach ($allCategories as $category): ?>
                    <option value="<?= htmlspecialchars($category) ?>"><?= htmlspecialchars($category) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Tabuľka -->
        <table id="nobelTable" class="display table table-striped">
            <thead>
                <tr>
                    <th>Laureát</th>
                    <th>Roky</th>
                    <th>Kategórie</th>
                    <th>Krajiny</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($laureates as $laureate): ?>
                    <tr>
                        <td>
                            <a href="laureate.php?id=<?= $laureate['laureate_id'] ?>">
                                <?= htmlspecialchars($laureate['laureate_name']) ?>
                            </a>
                        </td>
                        <td><?= htmlspecialchars($laureate['years']) ?></td>
                        <td><?= htmlspecialchars($laureate['categories']) ?></td>
                        <td><?= htmlspecialchars($laureate['countries']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <script>
        $(document).ready( function () {
            var table = $('#nobelTable').DataTable({
                "pageLength": 10, 
                "lengthMenu": [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Všetko"]],
                "order": [[1, "desc"]],
                "language": {
                    "search": "Hľadať:",
                    "lengthMenu": "Zobraziť _MENU_ záznamov",
                    "info": "Zobrazené _START_ až _END_ z _TOTAL_ záznamov",
                    "paginate": {
                        "first": "Prvá",
                        "last": "Posledná",
                        "next": "Ďalšia",
                        "previous": "Predošlá"
                    }
                }
            });


            // Pridanie vlastnej funkcie na filtrovanie pre roky a kategórie
            $.fn.dataTable.ext.search.push(
                function(settings, data, dataIndex) {
                    var selectedYear = $('#filterYear').val();
                    var selectedCategory = $('#filterCategory').val();
                    var rowYears = data[1].split(', ');  // Stĺpec s rokmi
                    var rowCategories = data[2].split(', '); // Stĺpec s kategóriami

                    var matchYear = selectedYear === "" || rowYears.includes(selectedYear);
                    var matchCategory = selectedCategory === "" || rowCategories.includes(selectedCategory);

                    return matchYear && matchCategory;
                }
            );

            function updateColumnVisibility() {
                var selectedYear = $('#filterYear').val();
                var selectedCategory = $('#filterCategory').val();

                table.column(1).visible(selectedYear === "");

                table.column(2).visible(selectedCategory === "");
            }

            $('#filterYear, #filterCategory').on('change', function () {
                table.draw();
                updateColumnVisibility();
            });

            updateColumnVisibility();
        });

    </script>

    <?php
    $showBanner = !isset($_COOKIE['cookieConsent']);
    ?>

    <!-- Cookies Banner -->
    <?php if ($showBanner): ?>
    <div id="cookie-banner" class="fixed-bottom bg-dark text-light text-center p-3">
        <p>Táto stránka používa cookies na vylepšenie užívateľskej skúsenosti.
            <button id="accept-cookies" class="btn btn-warning btn-sm ms-2">Súhlasím</button>
        </p>
    </div>

    <?php endif; ?>

</body>
</html>
