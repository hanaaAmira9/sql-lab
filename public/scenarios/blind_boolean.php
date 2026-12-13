<?php
function render_blind_boolean(PDO $pdo): string {
    $mode = ScenarioRunner::mode();
    $raw = (string) ($_GET['id'] ?? '1');
    $query = '';
    $state = 'inconnu';
    if ($raw !== '') {
        if ($mode === 'vulnerable') {
            $query = "SELECT * FROM products WHERE id = $raw";
            try { $found = (bool) $pdo->query($query)->fetch(); $state = $found ? 'Produit trouve' : 'Produit introuvable'; } catch (Throwable $exception) { $state = 'Produit introuvable'; }
        } else {
            $id = filter_var($raw, FILTER_VALIDATE_INT);
            if ($id === false || $id < 1) { $state = 'Produit introuvable'; }
            else { $query = 'SELECT * FROM products WHERE id = :id'; $stmt = $pdo->prepare($query); $stmt->execute([':id' => $id]); $found = (bool) $stmt->fetch(); $state = $found ? 'Produit trouve' : 'Produit introuvable'; }
        }
        ScenarioRunner::log($pdo, 'blind_boolean', $mode, $state);
    }
    ob_start(); ?>
    <section class="scenario-layout"><article class="panel work-panel"><p class="panel-kicker">Reponse booleenne</p><form method="get" class="test-form"><input type="hidden" name="scenario" value="blind_boolean"><input type="hidden" name="mode" value="<?= $mode ?>"><label>Identifiant produit</label><div class="input-row"><input name="id" value="<?= ScenarioRunner::escape($raw) ?>"><button class="primary-button">Tester</button></div><p class="hint">Vrai: <code>1 OR 1=1</code> | Faux: <code>1 AND 1=0</code></p></form><div class="blind-result"><span>Etat</span><strong><?= ScenarioRunner::escape($state) ?></strong></div></article><aside class="panel explain-panel"><p class="panel-kicker">Trace SQL</p><pre class="sql-trace"><code><?= $query ? ScenarioRunner::renderQuery($query) : 'Aucune requete executee' ?></code></pre><?= render_explanation($mode, 'Une difference oui/non peut servir de canal pour déduire des conditions vraies ou fausses.', 'Le paramètre entier est strictement valide, donc les conditions injectees ne deviennent pas du SQL.'); ?></aside></section>
<?php return (string) ob_get_clean(); }
