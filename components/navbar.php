<!DOCTYPE html>
<html lang="sk">
<head>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg">
    <div class="container">
        <a class="navbar-brand" href="index.php">Nobeloví laureáti</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <?php if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) : ?>
                    <li class="nav-item">
                        <span class="navbar-text text-center">Vitaj, <?= htmlspecialchars($_SESSION['fullname']); ?>!</span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Úvodná stránka</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="restricted.php">Moje konto</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="login_history.php">História prihlásení</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="apidoc.php">API dokumentácia</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link btn btn-danger text-white px-3 ms-3" href="logout.php">Odhlásiť sa</a>
                    </li>
                <?php else : ?>
                    <li class="nav-item">
                        <a class="nav-link btn btn-primary text-white px-3 ms-3" href="login.php">Prihlásenie</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
</body>
</html>
