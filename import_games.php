
<?php
require_once "config.php";

$ip = $_SERVER["REMOTE_ADDR"] ?? "";

if (!in_array($ip, ["127.0.0.1", "::1"], true)) {
    exit("Importazione consentita solo da localhost.");
}

if (!isset($_SESSION["user_id"])) {
    exit("Devi effettuare il login prima di importare i giochi.");
}

set_time_limit(300);
ini_set("memory_limit", "256M");

$conn->set_charset("utf8mb4");

echo "<h1>Importazione RetroVault</h1>";

// Conta i giochi presenti
$result = $conn->query("SELECT COUNT(*) AS totale FROM games");
$totalePrima = (int)$result->fetch_assoc()["totale"];

echo "<p>Giochi già presenti: $totalePrima</p>";

if ($totalePrima >= 1000) {
    exit("<p>Il catalogo contiene già almeno 1000 giochi.</p>");
}

// Download archivio
$url = "https://raw.githubusercontent.com/bocaletto-luca/Videogames-Database/main/all_platform.sql";

echo "<p>Download archivio in corso...</p>";

$sql = false;

if (function_exists("curl_init")) {
    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_CONNECTTIMEOUT => 20,
        CURLOPT_TIMEOUT => 120,
        CURLOPT_USERAGENT => "RetroVault"
    ]);

    $sql = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) {
        $sql = false;
    }
} else {
    $sql = @file_get_contents($url);
}

if ($sql === false || strlen($sql) < 1000) {
    exit("<p>Errore nel download dell'archivio. Controlla la connessione internet.</p>");
}

echo "<p>Archivio scaricato. Lettura dei videogiochi...</p>";

// Legge le tuple del database originale
$pattern = <<<'REGEX'
~\(\s*\d+\s*,\s*'((?:\\.|[^'\\])*)'\s*,\s*'((?:\\.|[^'\\])*)'\s*,\s*(\d{4})\s*,\s*'((?:\\.|[^'\\])*)'\s*,\s*'((?:\\.|[^'\\])*)'\s*\)~
REGEX;

preg_match_all($pattern, $sql, $risultati, PREG_SET_ORDER);

unset($sql);

if (count($risultati) === 0) {
    exit("<p>Non sono riuscito a leggere i giochi dall'archivio. Nessun dato è stato inserito.</p>");
}

// Conversione piattaforme
function nomePiattaforma($sigla) {
    $nomi = [
        "2600" => "Atari 2600",
        "3DO" => "3DO",
        "3DS" => "Nintendo 3DS",
        "DC" => "Dreamcast",
        "DS" => "Nintendo DS",
        "GB" => "Game Boy",
        "GBA" => "Game Boy Advance",
        "GC" => "GameCube",
        "GEN" => "Sega Genesis",
        "GG" => "Game Gear",
        "N64" => "Nintendo 64",
        "NES" => "NES",
        "NG" => "Neo Geo",
        "PC" => "PC",
        "PCFX" => "PC-FX",
        "PS" => "PlayStation",
        "PS2" => "PlayStation 2",
        "PS3" => "PlayStation 3",
        "PS4" => "PlayStation 4",
        "PSP" => "PSP",
        "PSV" => "PlayStation Vita",
        "SAT" => "Sega Saturn",
        "SCD" => "Sega CD",
        "SNES" => "Super Nintendo",
        "TG16" => "TurboGrafx-16",
        "Wii" => "Nintendo Wii",
        "WiiU" => "Nintendo Wii U",
        "WS" => "WonderSwan",
        "X360" => "Xbox 360",
        "XB" => "Xbox",
        "XOne" => "Xbox One"
    ];

    return $nomi[$sigla] ?? $sigla;
}

// Query preparate
$controllo = $conn->prepare(
    "SELECT id FROM games WHERE title = ? AND platform = ? LIMIT 1"
);

$inserimento = $conn->prepare(
    "INSERT INTO games
    (title, developer, publisher, platform, genre, release_year, description, cover_image, image)
    VALUES (?, ?, ?, ?, ?, ?, ?, NULL, NULL)"
);

if (!$controllo || !$inserimento) {
    exit("<p>Errore SQL: " . htmlspecialchars($conn->error) . "</p>");
}

$aggiunti = 0;
$obiettivo = 1000 - $totalePrima;

$sviluppatore = "Non disponibile";
$descrizione = "Importato dall'archivio Videogames-Database di Bocaletto Luca. Fonte: GitHub. Licenza GPL-3.0.";

$conn->begin_transaction();

try {
    foreach ($risultati as $gioco) {

        if ($aggiunti >= $obiettivo) {
            break;
        }

        $titolo = stripslashes($gioco[1]);
        $genere = stripslashes($gioco[2]);
        $anno = (int)$gioco[3];
        $piattaforma = nomePiattaforma(stripslashes($gioco[4]));
        $publisher = stripslashes($gioco[5]);

        if (
            $titolo === "" ||
            strlen($titolo) > 150 ||
            $genere === "" ||
            strlen($genere) > 50 ||
            $anno < 1970 ||
            $anno > 2155 ||
            strlen($piattaforma) > 50 ||
            strlen($publisher) > 100
        ) {
            continue;
        }

        // Controllo duplicati
        $controllo->bind_param("ss", $titolo, $piattaforma);
        $controllo->execute();
        $controllo->store_result();

        $duplicato = ($controllo->num_rows > 0);
        $controllo->free_result();

        if ($duplicato) {
            continue;
        }

        if ($publisher === "" || strtolower($publisher) === "unknown") {
            $publisher = null;
        }

        // Inserimento dei 7 parametri
        $inserimento->bind_param(
            "sssssis",
            $titolo,
            $sviluppatore,
            $publisher,
            $piattaforma,
            $genere,
            $anno,
            $descrizione
        );

        $inserimento->execute();
        $aggiunti++;
    }

    $conn->commit();

} catch (Throwable $e) {
    $conn->rollback();

    exit(
        "<p>Errore durante l'importazione: " .
        htmlspecialchars($e->getMessage()) .
        "</p>"
    );
}

$controllo->close();
$inserimento->close();

$result = $conn->query("SELECT COUNT(*) AS totale FROM games");
$totaleFinale = (int)$result->fetch_assoc()["totale"];

echo "<h2>Importazione completata!</h2>";
echo "<p>Nuovi giochi inseriti: $aggiunti</p>";
echo "<p>Totale giochi nel catalogo: $totaleFinale</p>";
echo "<p><a href='index.php'>Torna a RetroVault</a></p>";

?>
