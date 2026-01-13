<?php
session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("Location: login.php");
    exit;
}

require_once "../../config.php";

$sql = "SELECT login_type, email, fullname, login_time 
        FROM users_login 
        WHERE user_id = :user_id 
        ORDER BY login_time DESC";

$stmt = $conn->prepare($sql);
$stmt->bindParam(":user_id", $_SESSION["id"], PDO::PARAM_INT);
$stmt->execute();
$logins = $stmt->fetchAll(PDO::FETCH_ASSOC);

unset($stmt);
unset($conn);
?>

<!DOCTYPE html>
<html lang="sk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>História prihlásení</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="./styles/style.css">
</head>
<body>
<br>
<?php include './components/navbar.php'; ?>

<div class="container mt-5">
    <h2 class="text-center">História prihlásení</h2>
    <table class="table table-bordered mt-3">
        <thead class="table-dark">
            <tr>
                <th>Typ prihlásenia</th>
                <th>E-mail</th>
                <th>Meno</th>
                <th>Čas prihlásenia</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($logins as $login): ?>
                <tr>
                    <td><?= htmlspecialchars($login["login_type"]) ?></td>
                    <td><?= htmlspecialchars($login["email"]) ?></td>
                    <td><?= htmlspecialchars($login["fullname"]) ?></td>
                    <td><?= htmlspecialchars($login["login_time"]) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

</body>
</html>
