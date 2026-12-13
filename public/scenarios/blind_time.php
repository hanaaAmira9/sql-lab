<?php
function render_blind_time(PDO $pdo): string {
    $mode = ScenarioRunner::mode();
    $raw = (string) ($_GET['id'] ?? '1');
    $query = '';
    $elapsed = 0.0;
    $message = 'Preparez une mesure';
    if ($raw !== '') {
        $start = microtime(true);
        if ($mode === 'vulnerable') {
            $query = "SELECT * FROM products WHERE id = $raw";
            try { $pdo->query($query)->fetchAll(); $message = 'Reponse generique'; } catch (Throwable $exception) { $message = 'Reponse generique'; }
        } else {
            $id = filter_var($raw, FILTER_VALIDATE_INT);
            if ($id === false) { $message = 'Identifiant invalide'; }
            else { $query = 'SELECT * FROM products WHERE id = :id'; $stmt = $pdo->prepare($query); $stmt->execute([':id' => $id]); $stmt->fetchAll(); $message = 'Reponse generique'; }
        }
        $elapsed = (microtime(true) - $start) * 1000;
        ScenarioRunner::log($pdo, 'blind_time', $mode, 'measured');
    }
    ob_start(); ?>
    <section class="scenario-layout"><article class="panel work-panel"><p class="panel-kicker">Chronometre</p><form method="get" class="test-form"><input type="hidden" name="scenario" value="blind_time"><input type="hidden" name="mode" value="<?= $mode ?>"><label>Identifiant produit</label><div class="input-row"><input name="id" value="<?= ScenarioRunner::escape($raw) ?>"><button class="primary-button">Mesurer</button></div><p class="hint">Essaie: <code>1 AND SLEEP(1)</code> ou <code>1 AND 1=1</code></p></form><div class="blind-result"><span>Duree</span><strong><?= number_format($elapsed, 1, ',', ' ') ?> ms</strong></div><div class="notice neutral"><?= ScenarioRunner::escape($message) ?></div></article><aside class="panel explain-panel"><p class="panel-kicker">Trace SQL</p><pre class="sql-trace"><code><?= $query ? ScenarioRunner::renderQuery($query) : 'Aucune requete executee' ?></code></pre><?= render_explanation($mode, 'SLEEP() peut convertir une condition booléenne en canal temporel observables.', 'Le correctif interdit les expressions SQL; seul un entier peut atteindre le parametre prepare.'); ?></aside></section>
<?php return (string) ob_get_clean(); }
