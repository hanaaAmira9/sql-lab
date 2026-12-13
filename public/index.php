<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/ScenarioRunner.php';

function render_rows(array $rows): string
{
    if (!$rows) {
        return '<div class="empty-state">Aucun resultat.</div>';
    }

    $headers = array_keys($rows[0]);
    $html = '<div class="table-wrap"><table><thead><tr>';
    foreach ($headers as $header) {
        $html .= '<th>' . ScenarioRunner::escape((string) $header) . '</th>';
    }
    $html .= '</tr></thead><tbody>';
    foreach ($rows as $row) {
        $html .= '<tr>';
        foreach ($headers as $header) {
            $value = $row[$header] ?? '';
            $html .= '<td>' . ScenarioRunner::escape((string) $value) . '</td>';
        }
        $html .= '</tr>';
    }
    return $html . '</tbody></table></div>';
}

function render_explanation(string $mode, string $vulnerable, string $corrected): string
{
    $text = $mode === 'corrected' ? $corrected : $vulnerable;
    $label = $mode === 'corrected' ? 'Protection appliquee' : 'Mecanisme vulnérable';
    return '<div class="explanation"><span>' . ScenarioRunner::escape($label) . '</span><p>'
        . ScenarioRunner::escape($text) . '</p></div>';
}

const SCENARIOS = [
    'auth' => 'Authentification',
    'numeric' => 'Injection numerique',
    'union' => 'UNION',
    'errors' => 'Injection sur erreur',
    'blind_boolean' => 'Blind booleenne',
    'blind_time' => 'Blind temporelle',
    'order_by' => 'ORDER BY',
];

$scenario = (string) ($_GET['scenario'] ?? 'numeric');
if (!array_key_exists($scenario, SCENARIOS)) {
    $scenario = 'numeric';
}

try {
    $pdo = Database::connect();
} catch (Throwable $exception) {
    http_response_code(503);
    echo '<!doctype html><html lang="fr"><meta charset="utf-8"><title>sqli-lab</title>';
    echo '<h1>Base de donnees indisponible</h1><p>Lancez Docker Compose puis reessayez.</p></html>';
    exit;
}

$scenarioFile = __DIR__ . '/scenarios/' . $scenario . '.php';
if (!is_file($scenarioFile)) {
    http_response_code(404);
    exit('Scenario introuvable');
}

require_once $scenarioFile;

$renderFunction = 'render_' . $scenario;
$content = function_exists($renderFunction) ? $renderFunction($pdo) : '';
$mode = ScenarioRunner::mode();
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="author" content="SUEgRG9uZQ==">
    <title>sqli-lab - <?= ScenarioRunner::escape(SCENARIOS[$scenario]) ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="?scenario=numeric" aria-label="Accueil sqli-lab">
            <span>sqli</span><strong>lab</strong>
        </a>
        <nav aria-label="Scenarios">
            <?php foreach (SCENARIOS as $key => $label): ?>
                <a class="nav-link <?= $key === $scenario ? 'active' : '' ?>" href="?scenario=<?= $key ?>">
                    <span class="nav-index"><?= str_pad((string) (array_search($key, array_keys(SCENARIOS), true) + 1), 2, '0', STR_PAD_LEFT) ?></span>
                    <?= ScenarioRunner::escape($label) ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="lab-note">
            <span class="status-dot"></span>
            Laboratoire local
        </div>
    </aside>

    <main class="main">
        <header class="topbar">
            <div>
                <p class="eyebrow">TP / Injection SQL</p>
                <h1><?= ScenarioRunner::escape(SCENARIOS[$scenario]) ?></h1>
            </div>
            <form class="mode-switch" method="get">
                <input type="hidden" name="scenario" value="<?= ScenarioRunner::escape($scenario) ?>">
                <button type="submit" name="mode" value="vulnerable" class="mode-button <?= $mode === 'vulnerable' ? 'active vulnerable' : '' ?>">Vulnerable</button>
                <button type="submit" name="mode" value="corrected" class="mode-button <?= $mode === 'corrected' ? 'active corrected' : '' ?>">Corrige</button>
            </form>
        </header>
        <?= $content ?>
    </main>
</div>
<script src="assets/app.js"></script>
</body>
</html>
