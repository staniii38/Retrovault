
<?php
require_once "config.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$messaggio = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        die("Richiesta non valida.");
    }

    $title = trim($_POST["title"] ?? "");
    $developer = trim($_POST["developer"] ?? "");
    $publisher = trim($_POST["publisher"] ?? "");
    $platform = trim($_POST["platform"] ?? "");
    $genre = trim($_POST["genre"] ?? "");
    $release_year = trim($_POST["release_year"] ?? "");
    $description = trim($_POST["description"] ?? "");

    if (
        $title === "" ||
        $developer === "" ||
        $platform === "" ||
        $genre === "" ||
        $release_year === ""
    ) {
        $messaggio = "Compila tutti i campi obbligatori.";
    } elseif (
        !preg_match('/^[0-9]{4}$/', $release_year) ||
        (int)$release_year < 1970 ||
        (int)$release_year > 2099
    ) {
        $messaggio = "Inserisci un anno valido.";
    } else {

        $nomeImmagine = "";

        if (isset($_FILES["cover"]) && $_FILES["cover"]["error"] === UPLOAD_ERR_OK) {

            $dimensioneMassima = 5 * 1024 * 1024;

            if ($_FILES["cover"]["size"] > $dimensioneMassima) {
                $messaggio = "L'immagine non può superare 5 MB.";
            } else {

                $immagineInfo = getimagesize($_FILES["cover"]["tmp_name"]);

                if ($immagineInfo === false) {
                    $messaggio = "Il file selezionato non è un'immagine valida.";
                } else {

                    $tipiConsentiti = [
                        IMAGETYPE_JPEG => "jpg",
                        IMAGETYPE_PNG => "png",
                        IMAGETYPE_GIF => "gif",
                        IMAGETYPE_WEBP => "webp"
                    ];

                    $tipo = $immagineInfo[2];

                    if (!isset($tipiConsentiti[$tipo])) {
                        $messaggio = "Formato immagine non consentito.";
                    } else {

                        $estensione = $tipiConsentiti[$tipo];
                        $nomeImmagine = bin2hex(random_bytes(16)) . "." . $estensione;
                        $destinazione = "uploads/" . $nomeImmagine;

                        if (!move_uploaded_file($_FILES["cover"]["tmp_name"], $destinazione)) {
                            $messaggio = "Errore durante il caricamento.";
                        }
                    }
                }
            }

        } elseif (
            isset($_FILES["cover"]) &&
            $_FILES["cover"]["error"] !== UPLOAD_ERR_NO_FILE
        ) {
            $messaggio = "Errore nel caricamento dell'immagine.";
        }

        if ($messaggio === "") {

            $sql = "INSERT INTO games
            (title, developer, publisher, platform, genre,
            release_year, description, cover_image, image)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $conn->prepare($sql);

            if ($stmt) {

                $stmt->bind_param(
                    "sssssssss",
                    $title,
                    $developer,
                    $publisher,
                    $platform,
                    $genre,
                    $release_year,
                    $description,
                    $nomeImmagine,
                    $nomeImmagine
                );

                if ($stmt->execute()) {
                    header("Location: index.php");
                    exit;
                } else {
                    if ($nomeImmagine !== "" && is_file("uploads/" . $nomeImmagine)) {
                        unlink("uploads/" . $nomeImmagine);
                    }

                    $messaggio = "Errore durante il salvataggio del gioco.";
                }

                $stmt->close();
            } else {
                $messaggio = "Errore nella preparazione della query.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aggiungi gioco - RetroVault</title>
    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        .form-container {
            max-width: 650px;
            margin: 60px auto;
            padding: 35px;
            background: #191522;
            border: 1px solid #392b4b;
            border-radius: 10px;
        }

        .form-container h1 {
            color: #a879ff;
            margin-bottom: 25px;
        }

        .form-container label {
            display: block;
            margin-top: 18px;
            margin-bottom: 8px;
        }

        .form-container input,
        .form-container textarea {
            width: 100%;
            padding: 12px;
            background: #0c0b12;
            color: white;
            border: 1px solid #392b4b;
            border-radius: 5px;
        }

        .form-container button {
            margin-top: 25px;
            padding: 14px 25px;
            background: #9258ed;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .messaggio {
            color: #ff7777;
            margin-bottom: 15px;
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
</header>

<div class="form-container">
    <h1>ADD NEW GAME</h1>

    <?php if ($messaggio !== ""): ?>
        <p class="messaggio"><?= htmlspecialchars($messaggio) ?></p>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

        <label>Titolo *</label>
        <input type="text" name="title" maxlength="150" required>

        <label>Sviluppatore *</label>
        <input type="text" name="developer" maxlength="100" required>

        <label>Editore</label>
        <input type="text" name="publisher" maxlength="100">

        <label>Piattaforma *</label>
        <input type="text" name="platform" maxlength="50" required>

        <label>Genere *</label>
        <input type="text" name="genre" maxlength="50" required>

        <label>Anno di uscita *</label>
        <input type="number" name="release_year" min="1970" max="2099" required>

        <label>Descrizione</label>
        <textarea name="description" rows="5"></textarea>

        <label>Copertina del videogioco</label>
        <input type="file" name="cover"
               accept="image/jpeg,image/png,image/gif,image/webp">

        <button type="submit">SALVA VIDEOGIOCO</button>
    </form>
</div>

</body>
</html>
