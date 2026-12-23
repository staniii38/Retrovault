
<?php
require_once "config.php";

// Svuota i dati della sessione
$_SESSION = [];

// Elimina la sessione
session_destroy();

// Torna alla pagina principale
header("Location: index.php");
exit;
