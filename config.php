
<?php
$host = "localhost";
$username = "retrovault";
$password = "";
$database = "my_retrovault";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    die("Errore di connessione: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

// Token di sicurezza per i moduli
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}
?>
