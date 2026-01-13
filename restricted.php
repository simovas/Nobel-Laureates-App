<?php

session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("Location: login.php");
    exit;
}

require_once('../../config.php');
require_once 'vendor/autoload.php';

use Google\Client;

$client = new Client();
// Required, call the setAuthConfig function to load authorization credentials from
// client_secret.json file. The file can be downloaded from Google Cloud Console.
$client->setAuthConfig('../../client_secret.json');


// User granted permission as an access token is in the session.
if (isset($_SESSION['access_token']) && $_SESSION['access_token']) {
    $client->setAccessToken($_SESSION['access_token']);

    // Get the user profile info from Google OAuth 2.0.
    $oauth = new Google\Service\Oauth2($client);
    $account_info = $oauth->userinfo->get();

    
    $_SESSION['fullname'] = $account_info->name;
    $_SESSION['gid'] = $account_info->id;
    $_SESSION['email'] = $account_info->email;

}

// TODO: Provide the user with the option to temporarily disable or reset 2FA.
// TODO: Provide the user with the option to reset the password.

$db = connectDatabase($hostname, $database, $username, $password);
$success = "";
$errors = "";

$sql = "SELECT login_type FROM users_login WHERE user_id = :id ORDER BY login_time DESC LIMIT 1";
$stmt = $db->prepare($sql);
$stmt->bindParam(":id", $_SESSION["id"], PDO::PARAM_INT);
$stmt->execute();
$login = $stmt->fetch(PDO::FETCH_ASSOC);
$login_type = $login["login_type"] ?? "local";  


$fullname_parts = explode(" ", $_SESSION["fullname"], 2);
$firstname = $fullname_parts[0] ?? "";
$lastname = $fullname_parts[1] ?? "";


if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["update_name"])) {
    $new_firstname = trim($_POST["new_firstname"]);
    $new_lastname = trim($_POST["new_lastname"]);

    if (empty($new_firstname) || empty($new_lastname)) {
        $errors .= "Meno ani priezvisko nemôžu byť prázdne.<br>";
    } else {
        $new_fullname = $new_firstname . " " . $new_lastname;
        $sql = "UPDATE users SET fullname = :fullname WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(":fullname", $new_fullname, PDO::PARAM_STR);
        $stmt->bindParam(":id", $_SESSION["id"], PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            $_SESSION["fullname"] = $new_fullname;
            $success .= "Meno bolo úspešne zmenené!<br>";
        } else {
            $errors .= "Chyba pri zmene mena.<br>";
        }
    }
}


if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["update_password"]) && $login_type === "local") {
    $old_password = $_POST["old_password"];
    $new_password = $_POST["new_password"];
    $confirm_password = $_POST["confirm_password"];

    $sql = "SELECT password FROM users WHERE id = :id";
    $stmt = $db->prepare($sql);
    $stmt->bindParam(":id", $_SESSION["id"], PDO::PARAM_INT);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!password_verify($old_password, $user["password"])) {
        $errors .= "Nesprávne aktuálne heslo.<br>";
    } elseif (strlen($new_password) < 6) {
        $errors .= "Nové heslo musí mať aspoň 6 znakov.<br>";
    } elseif ($new_password !== $confirm_password) {
        $errors .= "Nové heslo a potvrdenie sa nezhodujú.<br>";
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_ARGON2ID);
        $sql = "UPDATE users SET password = :password WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(":password", $hashed_password, PDO::PARAM_STR);
        $stmt->bindParam(":id", $_SESSION["id"], PDO::PARAM_INT);

        if ($stmt->execute()) {
            $success .= "Heslo bolo úspešne zmenené!<br>";
        } else {
            $errors .= "Chyba pri zmene hesla.<br>";
        }
    }
}

?>
<!doctype html>
<html lang="sk">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
        content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Moje konto</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="./styles/style.css">
</head>

<body>
    <br>
    <?php include './components/navbar.php'; ?>

    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <h2 class="mb-0 text-center">Moje konto</h2>
                <br>

                <?php if (!empty($success)): ?>
                    <div class="alert alert-success"><?= $success ?></div>
                <?php endif; ?>
                
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger"><?= $errors ?></div>
                <?php endif; ?>

                <div class="card shadow-sm">
                    <div class="card-body">
                        <p class="text-center">Tu môžete spravovať svoje konto.</p>

                        <div class="mb-3">
                            <h5><strong>Meno:</strong> <?= htmlspecialchars($_SESSION['fullname']); ?></h5>
                            <p><strong>E-mail:</strong> <?= htmlspecialchars($_SESSION['email']); ?></p>
                        </div>

                        <h3 class="mt-4">Nastavenia konta</h3>
                        <form method="post">
                            <div class="mb-3">
                                <label for="new_firstname" class="form-label">Krstné meno:</label>
                                <input type="text" name="new_firstname" id="new_firstname" class="form-control" value="<?= htmlspecialchars($firstname) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="new_lastname" class="form-label">Priezvisko:</label>
                                <input type="text" name="new_lastname" id="new_lastname" class="form-control" value="<?= htmlspecialchars($lastname) ?>" required>
                            </div>
                            <button type="submit" name="update_name" class="btn btn-name w-100">Zmeniť meno</button>
                        </form>

                        <?php if ($login_type === "local"): ?>
                        <h3 class="mt-4">Zmena hesla</h3>
                        <form method="post">
                            <div class="mb-3">
                                <label for="old_password" class="form-label">Aktuálne heslo:</label>
                                <input type="password" name="old_password" id="old_password" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label for="new_password" class="form-label">Nové heslo:</label>
                                <input type="password" name="new_password" id="new_password" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Potvrdenie nového hesla:</label>
                                <input type="password" name="confirm_password" id="confirm_password" class="form-control" required>
                            </div>

                            <button type="submit" name="update_password" class="btn btn-name w-100">Zmeniť heslo</button>

                        </form>
                        <?php else: ?>
                            <br>
                        <p class="google-text text-center">Heslo nie je možné meniť pri Google účte.</p>
                        <?php endif; ?>
                    </div>
                     
                </div>
                <div class="d-flex justify-content-center mt-4">
                            <a href="index.php" class="btn btn-secondary me-2">Úvodná stránka</a>
                            <a href="logout.php" class="btn btn-danger">Odhlásiť sa</a>
                        </div>
            </div>
        </div>
        <section class="mt-5">
            <h3 class="text-center">Zoznam Nobelových laureátov</h3>
            <?php include 'table_restricted.php'; ?>
        </section>
    </div>
</body>
</html>
