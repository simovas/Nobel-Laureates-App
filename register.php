<?php

session_start();

if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    header("location: index.php");
    exit;
}

require_once('../../config.php');
require_once 'vendor/autoload.php'; 
require_once 'utilities.php';

use RobThree\Auth\Providers\Qr\EndroidQrCodeProvider;
use RobThree\Auth\TwoFactorAuth;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $errors = "";

    // Validate email
    if (isEmpty($_POST['email']) === true) {
        $errors .= "Nevyplnený e-mail.\n";
    }
    
    if (!preg_match('/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/', $_POST['email']) || 
        !filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
        $errors .= "Nesprávny formát e-mailu.\n";
    }

    
    // Validate user existence
    if (userExist($conn, $_POST['email']) === true) {
        $errors .= "Používateľ s týmto e-mailom už existuje.\n";
        die();
    }

    // Validate name and surname
    if (isEmpty($_POST['firstname']) === true) {
        $errors .= "Nevyplnené meno.\n";
    } elseif (isEmpty($_POST['lastname']) === true) {
        $errors .= "Nevyplnené priezvisko.\n";
    }

    // Validate password
    if (isEmpty($_POST['password']) === true) {
        $errors .= "Nevyplnené heslo.\n";
    }

    // Validate password
    if (isEmpty($_POST['password']) === true) {
        $errors .= "Nevyplnené heslo.\n";
    } elseif (strlen($_POST['password']) < 8) {
        $errors .= "Heslo musí obsahovať aspoň 8 znakov.\n";
    }



    if (empty($errors)) {
        $sql = "INSERT INTO users (fullname, email, password, 2fa_code) VALUES (:fullname, :email, :password, :2fa_code)";
        $fullname = $_POST['firstname'] . ' ' . $_POST['lastname'];
        $email = $_POST['email'];
        $pw_hash = password_hash($_POST['password'], PASSWORD_ARGON2ID); // Hash password

        // Generate 2FA secret and QR code
        $tfa = new TwoFactorAuth(new EndroidQrCodeProvider());
        $user_secret = $tfa->createSecret();
        $qr_code = $tfa->getQRCodeImageAsDataUri('Nobel Prizes', $user_secret);

        // Bind parameters to SQL
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(":fullname", $fullname, PDO::PARAM_STR);
        $stmt->bindParam(":email", $email, PDO::PARAM_STR);
        $stmt->bindParam(":password", $pw_hash, PDO::PARAM_STR);
        $stmt->bindParam(":2fa_code", $user_secret, PDO::PARAM_STR);

        if ($stmt->execute()) {
            $reg_status = "Registracia prebehla uspesne.";
        } else {
            $reg_status = "Ups. Nieco sa pokazilo...";
        }

        unset($stmt);
    }
    unset($conn);
}

?>

<!doctype html>
<html lang="sk">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
        content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Registrácia</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="./styles/style.css">
</head>

<body>
    <!-- Navigation Menu -->
    <?php include './components/navbar.php'; ?>

    <!-- Registration Form -->
   <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <h2 class="text-center">Registrácia</h2>
                <p class="text-center">Vytvorenie nového používateľského konta</p>
                
                <?php if (isset($reg_status)): ?>
                    <div class="alert alert-success text-center"> <?= $reg_status ?> </div>
                <?php endif; ?>
        <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="post" class="p-4 border rounded shadow-sm bg-light"> 
            <div class="mb-3">
                        <label for="firstname" class="form-label">Meno:</label>
                        <input type="text" name="firstname" id="firstname" class="form-control" placeholder="napr. John" required>
                    </div>

                    <div class="mb-3">
                        <label for="lastname" class="form-label">Priezvisko:</label>
                        <input type="text" name="lastname" id="lastname" class="form-control" placeholder="napr. Doe" required>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">E-Mail:</label>
                        <input type="email" name="email" id="email" class="form-control" placeholder="napr. johndoe@example.com" required>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Heslo:</label>
                        <input type="password" name="password" id="password" class="form-control" required minlength="8">

                    </div>

                    <button type="submit" class="btn btn-primary w-100">Vytvoriť konto</button>
                </form>

            <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger mt-3">
                        <strong>Chyby:</strong>
                        <pre><?= nl2br(htmlspecialchars($errors)) ?></pre>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($qr_code)): ?>
                    <div class="text-center mt-4">
                        <p>Zadajte kód: <strong><?= $user_secret ?></strong> do aplikácie pre 2FA</p>
                        <p>alebo naskenujte QR kód:</p>
                        <img src="<?= $qr_code ?>" alt="QR kód pre autentifikáciu">
                        <p>Teraz sa môžete prihlásiť: <a href="login.php">Login stránka</a></p>
                    </div>
                <?php endif; ?>
                
                <p class="text-center mt-3">Už máte konto? <a href="login.php">Prihláste sa tu.</a></p>
            </div>
        </div>
    </div>
</body>
</html>
