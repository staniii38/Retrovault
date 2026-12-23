
<?php
require_once "config.php";

$error = "";
$success = "";

if (isset($_GET["registered"])) {
    $success = "Registrazione completata! Ora puoi accedere.";
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();

    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($user && password_verify($password, $user["password"])) {

        session_regenerate_id(true);

        $_SESSION["user_id"] = $user["id"];
        $_SESSION["username"] = $user["username"];
        $_SESSION["role"] = $user["role"];

        // Genera un nuovo token dopo il login
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

        header("Location: index.php");
        exit;

    } else {
        $error = "Username o password errati.";
    }
}
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - RetroVault</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<header>
    <div class="logo">RETRO<span>VAULT</span></div>

    <nav>
        <a href="index.php">Home</a>
        <a href="index.php#catalogo">Catalogo</a>
    </nav>
</header>

<main>
    <section class="catalog">
        <h2>LOGIN</h2>

        <?php if ($success): ?>
            <p><?= htmlspecialchars($success) ?></p>
        <?php endif; ?>

        <?php if ($error): ?>
            <p style="color:#ff7777;">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endif; ?>

        <form method="POST">
            <p>
                <input type="text" name="username"
                       placeholder="Username" required>
            </p>

            <p>
                <input type="password" name="password"
                       placeholder="Password" required>
            </p>

            <button type="submit" class="button">ACCEDI</button>
        </form>

        <p style="margin-top:20px;">
            Non hai un account?
            <a href="register.php">Registrati</a>
        </p>
    </section>
</main>

</body>
</html>
