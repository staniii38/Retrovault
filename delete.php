
<?php
require_once "config.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
    die("Richiesta non valida.");
}

$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

if (!$id) {
    die("ID non valido.");
}

// Recupera l'immagine del videogioco
$stmt = $conn->prepare("SELECT image, cover_image FROM games WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

$game = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$game) {
    die("Videogioco non trovato.");
}

// Elimina il videogioco
$stmt = $conn->prepare("DELETE FROM games WHERE id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {

    $image = !empty($game["image"])
        ? $game["image"]
        : $game["cover_image"];

    if (!empty($image)) {
        $path = "uploads/" . basename($image);

        if (is_file($path)) {
            unlink($path);
        }
    }

    header("Location: index.php");
    exit;

} else {
    echo "Errore durante l'eliminazione.";
}

$stmt->close();
?>
