
<?php
require_once "config.php";

// Solo gli amministratori possono gestire gli utenti
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    http_response_code(403);
    exit("Accesso negato. Devi essere un amministratore.");
}

$messaggio = "";
$errore = "";

function h($valore) {
    return htmlspecialchars((string)$valore, ENT_QUOTES, "UTF-8");
}

// Controllo CSRF
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals(
        $_SESSION["csrf_token"] ?? "",
        $_POST["csrf_token"] ?? ""
    )) {
        exit("Richiesta non valida.");
    }

    $azione = $_POST["azione"] ?? "";

    // CREA UTENTE
    if ($azione === "crea") {

        $username = trim($_POST["username"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";
        $role = $_POST["role"] ?? "user";

        if (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {
            $errore = "Username non valido.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $errore = "Email non valida.";
        } elseif (strlen($password) < 8) {
            $errore = "La password deve contenere almeno 8 caratteri.";
        } elseif (!in_array($role, ["user", "admin"], true)) {
            $errore = "Ruolo non valido.";
        } else {

            $check = $conn->prepare(
                "SELECT id FROM users WHERE username = ? OR email = ?"
            );
            $check->bind_param("ss", $username, $email);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {
                $errore = "Username o email già utilizzati.";
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $conn->prepare(
                    "INSERT INTO users (username, email, password, role)
                     VALUES (?, ?, ?, ?)"
                );
                $stmt->bind_param("ssss", $username, $email, $hash, $role);

                if ($stmt->execute()) {
                    $messaggio = "Utente creato correttamente.";
                } else {
                    $errore = "Errore durante la creazione dell'utente.";
                }

                $stmt->close();
            }

            $check->close();
        }
    }

    // MODIFICA UTENTE
    elseif ($azione === "modifica") {

        $id = (int)($_POST["id"] ?? 0);
        $username = trim($_POST["username"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";
        $role = $_POST["role"] ?? "user";

        if ($id <= 0) {
            $errore = "Utente non valido.";
        } elseif (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {
            $errore = "Username non valido.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $errore = "Email non valida.";
        } elseif (!in_array($role, ["user", "admin"], true)) {
            $errore = "Ruolo non valido.";
        } elseif ($password !== "" && strlen($password) < 8) {
            $errore = "La nuova password deve contenere almeno 8 caratteri.";
        } else {

            $check = $conn->prepare(
                "SELECT id FROM users
                 WHERE (username = ? OR email = ?) AND id <> ?"
            );
            $check->bind_param("ssi", $username, $email, $id);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {
                $errore = "Username o email già utilizzati da un altro account.";
            } else {

                if ($password !== "") {
                    $hash = password_hash($password, PASSWORD_DEFAULT);

                    $stmt = $conn->prepare(
                        "UPDATE users
                         SET username = ?, email = ?, password = ?, role = ?
                         WHERE id = ?"
                    );
                    $stmt->bind_param(
                        "ssssi",
                        $username,
                        $email,
                        $hash,
                        $role,
                        $id
                    );
                } else {
                    $stmt = $conn->prepare(
                        "UPDATE users
                         SET username = ?, email = ?, role = ?
                         WHERE id = ?"
                    );
                    $stmt->bind_param(
                        "sssi",
                        $username,
                        $email,
                        $role,
                        $id
                    );
                }

                if ($stmt->execute()) {
                    $messaggio = "Utente modificato correttamente.";

                    // Aggiorna i dati della sessione se modifichi il tuo account
                    if ($id === (int)$_SESSION["user_id"]) {
                        $_SESSION["username"] = $username;
                        $_SESSION["role"] = $role;
                    }
                } else {
                    $errore = "Errore durante la modifica.";
                }

                $stmt->close();
            }

            $check->close();
        }
    }

    // ELIMINA UTENTE
    elseif ($azione === "elimina") {

        $id = (int)($_POST["id"] ?? 0);

        if ($id <= 0) {
            $errore = "Utente non valido.";
        } elseif ($id === (int)$_SESSION["user_id"]) {
            $errore = "Non puoi eliminare il tuo stesso account.";
        } else {

            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->bind_param("i", $id);

            if ($stmt->execute() && $stmt->affected_rows > 0) {
                $messaggio = "Utente eliminato correttamente.";
            } else {
                $errore = "Utente non trovato o impossibile da eliminare.";
            }

            $stmt->close();
        }
    }
}

// Recupera gli utenti
$utenti = $conn->query(
    "SELECT id, username, email, role, created_at
     FROM users
     ORDER BY id ASC"
);
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestione utenti - RetroVault</title>
    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        .users-container {
            max-width: 1100px;
            margin: 50px auto;
            padding: 20px;
        }

        .users-box {
            background: #191522;
            border: 1px solid #392b4b;
            border-radius: 8px;
            padding: 25px;
            margin-bottom: 30px;
        }

        .users-box h2 {
            color: #a879ff;
            margin-bottom: 20px;
        }

        .users-box input,
        .users-box select {
            width: 100%;
            padding: 11px;
            margin: 7px 0 15px;
            background: #0c0b12;
            color: white;
            border: 1px solid #49385e;
            border-radius: 4px;
        }

        .user-row {
            background: #0c0b12;
            border: 1px solid #392b4b;
            border-radius: 6px;
            padding: 18px;
            margin-bottom: 18px;
        }

        .user-row p {
            color: #aaa5b5;
            margin-bottom: 12px;
        }

        .user-row label,
        .users-box label {
            display: block;
            color: #ccc;
            font-size: 14px;
        }

        .user-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .user-actions button {
            cursor: pointer;
            border: none;
        }

        .delete-button {
            background: #8d293d;
            color: white;
            padding: 12px 18px;
            border-radius: 4px;
        }

        .success {
            color: #8ee6a5;
            margin-bottom: 15px;
        }

        .error {
            color: #ff7777;
            margin-bottom: 15px;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 25px;
            color: #a879ff;
            text-decoration: none;
        }
    </style>
</head>

<body>

<header>
    <div class="logo">RETRO<span>VAULT</span></div>

    <nav>
        <a href="index.php">Home</a>
        <a href="index.php#catalogo">Catalogo</a>
    </nav>

    <span class="login"><?= h($_SESSION["username"]) ?></span>
</header>

<main class="users-container">

    <a href="index.php" class="back-link">← Torna al catalogo</a>

    <h1>GESTIONE UTENTI</h1>
    <p>Amministrazione degli account registrati su RetroVault.</p>

    <?php if ($messaggio !== ""): ?>
        <p class="success"><?= h($messaggio) ?></p>
    <?php endif; ?>

    <?php if ($errore !== ""): ?>
        <p class="error"><?= h($errore) ?></p>
    <?php endif; ?>

    <!-- CREAZIONE UTENTE -->
    <div class="users-box">

        <h2>CREA NUOVO UTENTE</h2>

        <form method="POST">

            <input type="hidden" name="csrf_token"
                   value="<?= h($_SESSION["csrf_token"]) ?>">

            <input type="hidden" name="azione" value="crea">

            <label>Username</label>
            <input type="text" name="username" maxlength="50"
                   minlength="3" required>

            <label>Email</label>
            <input type="email" name="email" maxlength="150" required>

            <label>Password</label>
            <input type="password" name="password" minlength="8" required>

            <label>Ruolo</label>
            <select name="role">
                <option value="user">Utente</option>
                <option value="admin">Amministratore</option>
            </select>

            <button type="submit" class="button">CREA UTENTE</button>

        </form>

    </div>

    <!-- ELENCO E MODIFICA UTENTI -->
    <div class="users-box">

        <h2>UTENTI REGISTRATI</h2>

        <?php if ($utenti && $utenti->num_rows > 0): ?>

            <?php while ($utente = $utenti->fetch_assoc()): ?>

                <div class="user-row">

                    <p>
                        ID: <?= (int)$utente["id"] ?> |
                        Registrato: <?= h($utente["created_at"]) ?>
                    </p>

                    <form method="POST">

                        <input type="hidden" name="csrf_token"
                               value="<?= h($_SESSION["csrf_token"]) ?>">

                        <input type="hidden" name="azione" value="modifica">

                        <input type="hidden" name="id"
                               value="<?= (int)$utente["id"] ?>">

                        <label>Username</label>
                        <input type="text" name="username"
                               maxlength="50" minlength="3"
                               value="<?= h($utente["username"]) ?>" required>

                        <label>Email</label>
                        <input type="email" name="email"
                               maxlength="150"
                               value="<?= h($utente["email"]) ?>" required>

                        <label>Nuova password (lascia vuoto per non cambiarla)</label>
                        <input type="password" name="password"
                               minlength="8"
                               placeholder="Nuova password">

                        <label>Ruolo</label>
                        <select name="role">
                            <option value="user"
                                <?= $utente["role"] === "user" ? "selected" : "" ?>>
                                Utente
                            </option>

                            <option value="admin"
                                <?= $utente["role"] === "admin" ? "selected" : "" ?>>
                                Amministratore
                            </option>
                        </select>

                        <div class="user-actions">

                            <button type="submit" class="button">
                                SALVA MODIFICHE
                            </button>

                        </div>

                    </form>

                    <?php if ((int)$utente["id"] !== (int)$_SESSION["user_id"]): ?>

                        <form method="POST"
                              onsubmit="return confirm('Vuoi eliminare questo account?');"
                              style="margin-top:12px;">

                            <input type="hidden" name="csrf_token"
                                   value="<?= h($_SESSION["csrf_token"]) ?>">

                            <input type="hidden" name="azione" value="elimina">

                            <input type="hidden" name="id"
                                   value="<?= (int)$utente["id"] ?>">

                            <button type="submit" class="delete-button">
                                ELIMINA UTENTE
                            </button>

                        </form>

                    <?php else: ?>

                        <p style="color:#a879ff;margin-top:12px;">
                            Questo è il tuo account amministratore.
                        </p>

                    <?php endif; ?>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <p>Nessun utente registrato.</p>

        <?php endif; ?>

    </div>

</main>

</body>
</html>
