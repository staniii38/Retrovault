
<?php
require_once "config.php";

$autenticato = isset($_SESSION["user_id"]);
$admin = $autenticato && ($_SESSION["role"] ?? "") === "admin";

$ricerca = trim($_GET["ricerca"] ?? "");
$piattaformaScelta = trim($_GET["platform"] ?? "");
$genereScelto = trim($_GET["genre"] ?? "");
$annoScelto = trim($_GET["year"] ?? "");

// PAGINAZIONE
$giochiPerPagina = 12;
$pagina = max(1, (int)($_GET["pagina"] ?? 1));

// Recupera piattaforme
$piattaforme = [];
$res = $conn->query("
    SELECT DISTINCT platform
    FROM games
    WHERE platform IS NOT NULL AND platform <> ''
    ORDER BY platform ASC
");

while ($row = $res->fetch_assoc()) {
    $piattaforme[] = $row["platform"];
}

// Recupera generi
$generi = [];
$res = $conn->query("
    SELECT DISTINCT genre
    FROM games
    WHERE genre IS NOT NULL AND genre <> ''
    ORDER BY genre ASC
");

while ($row = $res->fetch_assoc()) {
    $generi[] = $row["genre"];
}

// Recupera anni
$anni = [];
$res = $conn->query("
    SELECT DISTINCT release_year
    FROM games
    WHERE release_year IS NOT NULL
    ORDER BY release_year DESC
");

while ($row = $res->fetch_assoc()) {
    $anni[] = $row["release_year"];
}

// Costruisce i filtri SQL
$where = " WHERE 1=1";
$types = "";
$params = [];

if ($ricerca !== "") {
    $where .= " AND title LIKE ?";
    $types .= "s";
    $params[] = "%" . $ricerca . "%";
}

if ($piattaformaScelta !== "") {
    $where .= " AND platform = ?";
    $types .= "s";
    $params[] = $piattaformaScelta;
}

if ($genereScelto !== "") {
    $where .= " AND genre = ?";
    $types .= "s";
    $params[] = $genereScelto;
}

if ($annoScelto !== "") {
    $where .= " AND release_year = ?";
    $types .= "s";
    $params[] = $annoScelto;
}

// Conta i risultati filtrati
$sqlConteggio = "SELECT COUNT(*) AS totale FROM games" . $where;
$stmtConteggio = $conn->prepare($sqlConteggio);

if (!$stmtConteggio) {
    die("Errore SQL: " . htmlspecialchars($conn->error));
}

if ($params) {
    $bind = [$types];

    foreach ($params as $key => $value) {
        $bind[] = &$params[$key];
    }

    call_user_func_array([$stmtConteggio, "bind_param"], $bind);
}

$stmtConteggio->execute();
$conteggio = $stmtConteggio->get_result()->fetch_assoc();
$numeroRisultati = (int)$conteggio["totale"];
$stmtConteggio->close();

// Calcola pagine
$numeroPagine = max(1, (int)ceil($numeroRisultati / $giochiPerPagina));

if ($pagina > $numeroPagine) {
    $pagina = $numeroPagine;
}

$offset = ($pagina - 1) * $giochiPerPagina;

// Recupera solo i giochi della pagina corrente
$sql = "SELECT * FROM games" . $where . "
        ORDER BY title ASC
        LIMIT ? OFFSET ?";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Errore SQL: " . htmlspecialchars($conn->error));
}

$typesFinali = $types . "ii";
$paramsFinali = $params;
$paramsFinali[] = $giochiPerPagina;
$paramsFinali[] = $offset;

$bind = [$typesFinali];

foreach ($paramsFinali as $key => $value) {
    $bind[] = &$paramsFinali[$key];
}

call_user_func_array([$stmt, "bind_param"], $bind);

$stmt->execute();
$result = $stmt->get_result();

// Crea URL mantenendo i filtri
function linkPagina($numero) {
    $parametri = $_GET;
    $parametri["pagina"] = $numero;

    return "index.php?" . http_build_query($parametri);
}
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>RetroVault - Retro Gaming Archive</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        .filters {
            background: #191522;
            border: 1px solid #392b4b;
            border-radius: 8px;
            padding: 25px;
            margin-top: 30px;
        }

        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
        }

        .filter-form input,
        .filter-form select {
            width: 100%;
            padding: 13px;
            background: #0c0b12;
            color: white;
            border: 1px solid #49385e;
            border-radius: 4px;
            outline: none;
        }

        .filter-form input:focus,
        .filter-form select:focus {
            border-color: #a879ff;
        }

        .filter-buttons {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 18px;
        }

        .filter-buttons button {
            cursor: pointer;
            border: none;
        }

        .reset-button {
            display: inline-block;
            background: #292333;
            color: white;
            padding: 15px 25px;
            text-decoration: none;
            border-radius: 4px;
            font-size: 13px;
            font-weight: bold;
        }

        .results-count {
            color: #a879ff;
            margin-top: 25px;
            font-size: 14px;
        }

        .empty-results {
            color: #aaa5b5;
            margin-top: 35px;
        }

        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            margin: 35px 0;
        }

        .pagination a,
        .pagination span {
            display: inline-block;
            padding: 12px 16px;
            background: #191522;
            color: white;
            border: 1px solid #49385e;
            border-radius: 4px;
            text-decoration: none;
        }

        .pagination a:hover,
        .pagination .active {
            background: #8052c9;
            border-color: #a879ff;
        }

        .pagination .disabled {
            opacity: 0.4;
            pointer-events: none;
        }

        .page-info {
            text-align: center;
            color: #aaa5b5;
            margin-top: 15px;
            font-size: 14px;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .header-actions a {
            color: white;
            text-decoration: none;
        }
    </style>
</head>

<body>

<header>
    <div class="logo">RETRO<span>VAULT</span></div>

    <nav>
        <a href="index.php">Home</a>
        <a href="#catalogo">Catalogo</a>
        <a href="#about">About</a>

        <?php if ($admin): ?>
            <a href="users.php">GESTIONE UTENTI</a>
        <?php endif; ?>
    </nav>

    <div class="header-actions">
        <?php if ($autenticato): ?>

            <span class="login">
                <?= htmlspecialchars($_SESSION["username"]) ?>
            </span>

            <a href="logout.php" class="login">LOGOUT</a>

        <?php else: ?>

            <a href="login.php" class="login">LOGIN</a>

        <?php endif; ?>
    </div>
</header>

<main>

    <section class="hero">
        <p class="subtitle">THE CLASSICS NEVER DIE</p>

        <h1>ENTER THE<br><span>RETRO WORLD</span></h1>

        <p class="description">
            Explore the history of videogames.
            Discover legendary titles and forgotten classics.
        </p>

        <a href="#catalogo" class="button">EXPLORE ARCHIVE</a>
    </section>

    <section id="catalogo" class="catalog">

        <h2>GAME ARCHIVE</h2>

        <p>Discover classic videogames from every generation.</p>

        <?php if ($autenticato): ?>
            <p style="margin-top:25px;">
                <a href="create.php" class="button">ADD NEW GAME</a>
            </p>
        <?php endif; ?>

        <div class="filters">

            <form method="GET" action="index.php">

                <div class="filter-form">

                    <input
                        type="text"
                        name="ricerca"
                        placeholder="Cerca un videogioco..."
                        value="<?= htmlspecialchars($ricerca) ?>"
                    >

                    <select name="platform">
                        <option value="">Tutte le piattaforme</option>

                        <?php foreach ($piattaforme as $p): ?>
                            <option
                                value="<?= htmlspecialchars($p) ?>"
                                <?= $piattaformaScelta === $p ? "selected" : "" ?>
                            >
                                <?= htmlspecialchars($p) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <select name="genre">
                        <option value="">Tutti i generi</option>

                        <?php foreach ($generi as $g): ?>
                            <option
                                value="<?= htmlspecialchars($g) ?>"
                                <?= $genereScelto === $g ? "selected" : "" ?>
                            >
                                <?= htmlspecialchars($g) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <select name="year">
                        <option value="">Tutti gli anni</option>

                        <?php foreach ($anni as $a): ?>
                            <option
                                value="<?= htmlspecialchars((string)$a) ?>"
                                <?= (string)$annoScelto === (string)$a ? "selected" : "" ?>
                            >
                                <?= htmlspecialchars((string)$a) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                </div>

                <div class="filter-buttons">
                    <button type="submit" class="button">
                        SEARCH GAMES
                    </button>

                    <a href="index.php" class="reset-button">
                        RESET FILTERS
                    </a>
                </div>

            </form>

        </div>

        <p class="results-count">
            Risultati trovati: <?= $numeroRisultati ?>
        </p>

        <div class="games">

            <?php if ($numeroRisultati > 0): ?>

                <?php while ($game = $result->fetch_assoc()): ?>

                    <div class="game-card">

                        <?php
                        $image = !empty($game["image"])
                            ? $game["image"]
                            : $game["cover_image"];
                        ?>

                        <?php if (!empty($image)): ?>

                            <img
                                src="<?= htmlspecialchars($image) ?>"
                                alt="Copertina del gioco"
                            >

                        <?php else: ?>

                            <div class="no-image">NO IMAGE</div>

                        <?php endif; ?>

                        <div class="game-info">

                            <h3>
                                <?= htmlspecialchars($game["title"]) ?>
                            </h3>

                            <p>
                                Piattaforma:
                                <?= htmlspecialchars($game["platform"]) ?>
                            </p>

                            <p>
                                Genere:
                                <?= htmlspecialchars($game["genre"]) ?>
                            </p>

                            <p>
                                Anno:
                                <?= htmlspecialchars((string)$game["release_year"]) ?>
                            </p>

                            <span>
                                <?= htmlspecialchars($game["description"] ?? "") ?>
                            </span>

                            <?php if ($autenticato): ?>

                                <p style="margin-top:20px;">
                                    <a
                                        href="edit.php?id=<?= (int)$game["id"] ?>"
                                        class="button"
                                    >
                                        EDIT GAME
                                    </a>
                                </p>

                                <form
                                    method="POST"
                                    action="delete.php"
                                    onsubmit="return confirm('Sei sicuro di voler eliminare questo gioco?');"
                                    style="margin-top:10px;"
                                >
                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int)$game["id"] ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="button"
                                        style="border:none;cursor:pointer;"
                                    >
                                        DELETE GAME
                                    </button>
                                </form>

                            <?php endif; ?>

                        </div>
                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <p class="empty-results">
                    Nessun videogioco trovato. Prova a modificare i filtri.
                </p>

            <?php endif; ?>

        </div>

        <?php if ($numeroPagine > 1): ?>

            <div class="page-info">
                Pagina <?= $pagina ?> di <?= $numeroPagine ?>
            </div>

            <div class="pagination">

                <?php if ($pagina > 1): ?>
                    <a href="<?= htmlspecialchars(linkPagina(1)) ?>">
                        « Prima
                    </a>

                    <a href="<?= htmlspecialchars(linkPagina($pagina - 1)) ?>">
                        ‹ Precedente
                    </a>
                <?php else: ?>
                    <span class="disabled">« Prima</span>
                    <span class="disabled">‹ Precedente</span>
                <?php endif; ?>

                <?php
                $inizio = max(1, $pagina - 2);
                $fine = min($numeroPagine, $pagina + 2);

                for ($i = $inizio; $i <= $fine; $i++):
                ?>
                    <?php if ($i === $pagina): ?>
                        <span class="active"><?= $i ?></span>
                    <?php else: ?>
                        <a href="<?= htmlspecialchars(linkPagina($i)) ?>">
                            <?= $i ?>
                        </a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($pagina < $numeroPagine): ?>
                    <a href="<?= htmlspecialchars(linkPagina($pagina + 1)) ?>">
                        Successiva ›
                    </a>

                    <a href="<?= htmlspecialchars(linkPagina($numeroPagine)) ?>">
                        Ultima »
                    </a>
                <?php else: ?>
                    <span class="disabled">Successiva ›</span>
                    <span class="disabled">Ultima »</span>
                <?php endif; ?>

            </div>

        <?php endif; ?>

    </section>

    <section id="about" class="about">
        <h2>ABOUT RETROVAULT</h2>

        <p>
            A digital archive dedicated to the history of classic videogames.
        </p>
    </section>

</main>

<footer>
    RETROVAULT © 2026 - THE CLASSICS NEVER DIE
</footer>

</body>
</html>

<?php
$stmt->close();
?>
