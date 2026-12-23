
<?php
require_once "config.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    // Controllo username tramite regex
    if (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {
        $error = "Username non valido. Usa 3-50 caratteri, lettere, numeri o _.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Inserisci un indirizzo email valido.";
    } elseif (strlen($password) < 8) {
        $error = "La password deve contenere almeno 8 caratteri.";
    } else {

        // Controlla se username o email sono già presenti
        $stmt = $conn->prepare(
            "SELECT id FROM users WHERE username = ? OR email = ?"
        );

        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();

        $existing = $stmt->get_result();

        if ($existing->num_rows > 0) {
            $error = "Username o email già utilizzati.";
        } else {

            // Salva la password in forma hash
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare(
                "INSERT INTO users (username, email, password)
                 VALUES (?, ?, ?)"
            );

            $stmt->bind_param(
                "sss",
                $username,
                $email,
                $hashedPassword
            );

            if ($stmt->execute()) {
                header("Location: login.php?registered=1");
                exit;
            } else {
                $error = "Errore durante la registrazione.";
            }
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Registrazione - RetroVault</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        .register-section {
            min-height: calc(100vh - 85px);
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 60px 20px;
        }

        .register-card {
            width: 100%;
            max-width: 460px;
            padding: 40px;
            background: #191522;
            border: 1px solid #392b4b;
            border-radius: 10px;
        }

        .register-card h1 {
            color: #a879ff;
            font-size: 28px;
            margin-bottom: 10px;
        }

        .register-description {
            color: #aaa5b5;
            margin-bottom: 30px;
            font-size: 14px;
        }

        .register-card label {
            display: block;
            color: #ccccd5;
            font-size: 14px;
            margin-bottom: 8px;
        }

        .register-card input {
            width: 100%;
            padding: 13px;
            margin-bottom: 20px;
            background: #0c0b12;
            color: white;
            border: 1px solid #392b4b;
            border-radius: 5px;
            outline: none;
            font-size: 14px;
        }

        .register-card input:focus {
            border-color: #a879ff;
        }

        .register-card button {
            width: 100%;
            border: none;
            cursor: pointer;
            margin-top: 5px;
        }

        .register-error {
            background: #351c29;
            border: 1px solid #71364c;
            color: #ff9aaf;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .register-links {
            text-align: center;
            margin-top: 25px;
            color: #aaa5b5;
            font-size: 14px;
        }

        .register-links a {
            color: #a879ff;
            text-decoration: none;
        }

        .register-links a:hover {
            text-decoration: underline;
        }

        @media (max-width: 500px) {
            .register-card {
                padding: 25px;
            }
        }
    </style>
</head>

<body>

<header>
    <div class="logo">RETRO<span>VAULT</span></div>

    <nav>
        <a href="index.php">Home</a>
        <a href="index.php#catalogo">Catalogo</a>
        <a href="index.php#about">About</a>
    </nav>

    <a href="login.php" class="login">LOGIN</a>
</header>

<main>
    <section class="register-section">

        <div class="register-card">

            <h1>CREATE ACCOUNT</h1>

            <p class="register-description">
                Join RetroVault and explore the world of retro gaming.
            </p>

            <?php if ($error !== ""): ?>
                <div class="register-error">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="register.php">

                <label for="username">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    maxlength="50"
                    minlength="3"
                    placeholder="Inserisci username"
                    required
                >

                <label for="email">Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    maxlength="150"
                    placeholder="Inserisci email"
                    required
                >

                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    minlength="8"
                    placeholder="Almeno 8 caratteri"
                    required
                >

                <button type="submit" class="button">
                    REGISTRATI
                </button>

            </form>

            <div class="register-links">
                Hai già un account?
                <a href="login.php">Accedi</a>

                <p style="margin-top: 15px;">
                    <a href="index.php">Torna alla home</a>
                </p>
            </div>

        </div>

    </section>
</main>

</body>
</html>
