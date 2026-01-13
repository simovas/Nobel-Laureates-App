<?php
session_start();

if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    header("location: restricted.php");
    exit;
}

require_once "../../config.php";
require_once 'vendor/autoload.php';
require_once 'utilities.php';

use RobThree\Auth\Providers\Qr\EndroidQrCodeProvider;
use RobThree\Auth\TwoFactorAuth;

$redirect_uri = "https://node106.webte.fei.stuba.sk/cv2/oauthcallback.php";



if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $sql = "SELECT id, fullname, email, password, 2fa_code, created_at FROM users WHERE email = :email";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(":email", $_POST["email"], PDO::PARAM_STR);
    $errors = "";

    if ($stmt->execute()) {
        if ($stmt->rowCount() == 1) {
            $row = $stmt->fetch();
            $hashed_password = $row["password"];

            if ($row["password"] === "google_user") {
                $errors = "Tento účet bol vytvorený cez Google. Prihláste sa cez Google.";
            } elseif (password_verify($_POST['password'], $hashed_password)) {
                $tfa = new TwoFactorAuth(new EndroidQrCodeProvider());
                if ($tfa->verifyCode($row["2fa_code"], $_POST['2fa'], 2)) {
                    $_SESSION["loggedin"] = true;
                    $_SESSION["id"] = $row['id']; 
                    $_SESSION["fullname"] = $row['fullname'];
                    $_SESSION["email"] = $row['email'];
                    $_SESSION["created_at"] = $row['created_at'];

                
                    $login_type = isset($_SESSION['gid']) ? 'google' : 'local';

                    $sql = "INSERT INTO users_login (user_id, login_type, email, fullname, login_time) 
                            VALUES (:user_id, :login_type, :email, :fullname, NOW())";

                    $stmt = $conn->prepare($sql);
                    $stmt->bindParam(":user_id", $_SESSION["id"], PDO::PARAM_INT);
                    $stmt->bindParam(":login_type", $login_type, PDO::PARAM_STR);
                    $stmt->bindParam(":email", $_SESSION["email"], PDO::PARAM_STR);
                    $stmt->bindParam(":fullname", $_SESSION["fullname"], PDO::PARAM_STR);
                    $stmt->execute();

                    header("location: restricted.php");
                    exit;

                }
                else {
                    $errors = "Neplatný kód 2FA.";
                }
            } else {
                $errors = "Nesprávne meno alebo heslo.";
            }
        } else {
            $errors = "Nesprávne meno alebo heslo.";
        }
    } else {
        $errors = "Ups. Niečo sa pokazilo...";
    }

    unset($stmt);
    unset($conn);
}
?>

<!DOCTYPE html>
<html lang="sk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prihlásenie</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="./styles/style.css">

    <style>
        body {
            background-color: #f8f9fa;
        }
        .login-container {
            max-width: 450px;
            margin: 50px auto;
        }
        .card {
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        .btn-google {
            background-color: #dc3545;
            color: white;
        }
    </style>
</head>


<body>
    <br>
    <?php include './components/navbar.php'; ?>


    <div class="container login-container">
    <div class="card">
        <h2 class="text-center mb-4">Prihlásenie</h2>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($errors) ?></div>
        <?php endif; ?>

        <form action="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>" method="post">
            <div class="mb-3">
                <label for="email" class="form-label">E-Mail:</label>
                <input type="email" name="email" id="email" class="form-control" required>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">Heslo:</label>
                <input type="password" name="password" id="password" class="form-control" required>
            </div>

            <div class="mb-3">
                <label for="2fa" class="form-label">2FA kód:</label>
                <input type="number" name="2fa" id="2fa" class="form-control" required>
            </div>

            <button type="submit" class="btn btn-primary w-100">Prihlásiť sa</button>
        </form>

        <hr>
        
        <p class="text-center">Alebo sa prihláste pomocou</p>
        <a href="<?= filter_var($redirect_uri, FILTER_SANITIZE_URL) ?>" class="btn btn-google w-100">
            <i class="bi bi-google"></i> Google konta
        </a>

        <p class="text-center mt-3">Nemáte účet? <a href="register.php">Zaregistrujte sa tu.</a></p>
    </div>
</div>

</body>
</html>
