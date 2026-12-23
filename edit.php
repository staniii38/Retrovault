
<?php
require_once "config.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id) {
    die("ID non valido.");
}

$stmt = $conn->prepare("SELECT * FROM games WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

$game = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$game) {
    die("Videogioco non trovato.");
}

$error = "";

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
        !preg_match('/^[0-9]{4}$/', $release_year) ||
        (int)$release_year < 1970 ||
        (int)$release_year > 2099
    ) {
        $error = "Controlla i campi obbligatori e l'anno.";
    } else {

        $image = $game["image"] ?: $game["cover_image"];
        $nuovaImmagine = "";

        if (isset($_FILES["cover"]) && $_FILES["cover"]["error"] === UPLOAD_ERR_OK) {

            $tmp = $_FILES["cover"]["tmp_name"];
            $size = $_FILES["cover"]["size"];
            $info = getimagesize($tmp);

            $allowed = [
                IMAGETYPE_JPEG => "jpg",
                IMAGETYPE_PNG => "png",
                IMAGETYPE_GIF => "gif",
                IMAGETYPE_WEBP => "webp"
            ];

            if ($size > 5 * 1024 * 1024 || $info === false) {
                $error = "Immagine non valida o troppo grande.";
            } elseif (!isset($allowed[$info[2]])) {
                $error = "Formato immagine non supportato.";
            } else {

                $nuovaImmagine = bin2hex(random_bytes(16)) . "." . $allowed[$info[2]];

                if (move_uploaded_file($tmp, "uploads/" . $nuovaImmagine)) {
                    $image = $nuovaImmagine;
                } else {
                    $error = "Impossibile salvare l'immagine.";
                }
            }

        } elseif (
            isset($_FILES["cover"]) &&
            $_FILES["cover"]["error"] !== UPLOAD_ERR_NO_FILE
        ) {
            $error = "Errore durante il caricamento dell'immagine.";
        }

        if ($error === "") {

            $stmt = $conn->prepare(
                "UPDATE games
                 SET title=?, developer=?, publisher=?, platform=?,
                     genre=?, release_year=?, description=?,
                     cover_image=?, image=?
                 WHERE id=?"
            );

            $stmt->bind_param(
                "sssssssssi",
                $title,
                $developer,
                $publisher,
                $platform,
                $genre,
                $release_year,
                $description,
                $image,
                $image,
                $id
            );

            if ($stmt->execute()) {

                if ($nuovaImmagine !== "") {
                    $vecchiaImmagine = $game["image"] ?: $game["cover_image"];

                    if (!empty($vecchiaImmagine)) {
                        $vecchioPercorso = "uploads/" . basename($vecchiaImmagine);

                        if (is_file($vecchioPercorso)) {
                            unlink($vecchioPercorso);
                        }
                    }
                }

                header("Location: index.php");
                exit;

            } else {
                $error = "Errore durante la modifica.";

                if ($nuovaImmagine !== "" && is_file("uploads/" . $nuovaImmagine)) {
                    unlink("uploads/" . $nuovaImmagine);
                }
            }

            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifica videogioco - RetroVault</title>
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

        .form-container a {
            color: #a879ff;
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
    <h1>EDIT GAME</h1>

    <?php if ($error !== ""): ?>
        <p style="color:#ff7777;"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

        <label>Titolo</label>
        <input type="text" name="title"
               value="<?= htmlspecialchars($game["title"]) ?>" required>

        <label>Sviluppatore</label>
        <input type="text" name="developer"
               value="<?= htmlspecialchars($game["developer"]) ?>" required>

        <label>Publisher</label>
        <input type="text" name="publisher"
               value="<?= htmlspecialchars($game["publisher"] ?? "") ?>">

        <label>Piattaforma</label>
        <input type="text" name="platform"
               value="<?= htmlspecialchars($game["platform"]) ?>" required>

        <label>Genere</label>
        <input type="text" name="genre"
               value="<?= htmlspecialchars($game["genre"]) ?>" required>

        <label>Anno di uscita</label>
        <input type="number" name="release_year"
               value="<?= htmlspecialchars($game["release_year"]) ?>"
               min="1970" max="2099" required>

        <label>Descrizione</label>
        <textarea name="description" rows="5"><?= htmlspecialchars($game["description"] ?? "") ?></textarea>

        <label>Nuova copertina (facoltativa)</label>
        <input type="file" name="cover"
               accept="image/jpeg,image/png,image/gif,image/webp">

        <button type="submit">SALVA MODIFICHE</button>
    </form>

    <p style="margin-top:20px;">
        <a href="index.php">Torna alla home</a>
    </p>
</div>

</body>
</html>
