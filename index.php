<!doctype html>
<html lang="sk">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
        content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="./styles/style.css">
    <title>Login/register s 2FA</title>
</head>

<body>
     <?php session_start(); ?>
    <?php include './components/navbar.php'; ?>

        <div class="container mt-4">
        <main class="mt-4">
            <div class="text-center">
                <?php
                if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
                    echo '<p>Pre úpravu záznamov sa prosím <a href="login.php">prihláste</a> alebo sa <a href="register.php">zaregistrujte</a>.</p>';
                } else {
                    echo '<h3>Vitaj, ' . htmlspecialchars($_SESSION['fullname']) . '!</h3>';
                }
                ?>
            </div>
        </main>
        <section class="mt-5">
            <h3 class="text-center">Zoznam Nobelových laureátov</h3>
            <?php include 'table.php'; ?>
        </section>
    </div>    
    
    <script>
        document.getElementById("accept-cookies").addEventListener("click", function() {
            document.getElementById("cookie-banner").style.display = "none";
            document.cookie = "cookieConsent=true; path=/; max-age=" + (60 * 60 * 24 * 365);
        });
    </script>
    

</body>

</html>