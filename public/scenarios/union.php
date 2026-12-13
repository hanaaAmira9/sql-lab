<?php
function render_union(PDO $pdo): string {
    $mode = ScenarioRunner::mode();
    $raw = (string) ($_GET['category'] ?? '1');
    $rows = [];
    $query = '';
    if ($raw !== '') {
        if ($mode === 'vulnerable') {
            $query = "SELECT id, name, price FROM products WHERE category_id = $raw";
            try { $rows = $pdo->query($query)->fetchAll(); } catch (Throwable $exception) { $rows = [['error' => $exception->getMessage()]]; }
        } else {
            $category = filter_var($raw, FILTER_VALIDATE_INT);
            if ($category === false) { $rows = [['error' => 'Categorie invalide']]; }
            else { $query = 'SELECT id, name, price FROM products WHERE category_id = :category'; $stmt = $pdo->prepare($query); $stmt->execute([':category' => $category]); $rows = $stmt->fetchAll(); }
        }
        ScenarioRunner::log($pdo, 'union', $mode, empty($rows) ? 'empty' : 'success');
    }
    ob_start(); ?>
    <section class="scenario-layout"><article class="panel work-panel"><p class="panel-kicker">Produit par categorie</p>
        <form method="get" class="test-form"><input type="hidden" name="scenario" value="union"><input type="hidden" name="mode" value="<?= $mode ?>"><label>Categorie</label><div class="input-row"><input name="category" value="<?= ScenarioRunner::escape($raw) ?>"><button class="primary-button">Executer</button></div><p class="hint">Essaie: <code>-1 UNION SELECT 101,'Produit fictif',99.99</code></p></form>
        <?= render_rows($rows) ?></article><aside class="panel explain-panel"><p class="panel-kicker">Trace SQL</p><pre class="sql-trace"><code><?= $query ? ScenarioRunner::renderQuery($query) : 'Aucune requete executee' ?></code></pre><?= render_explanation($mode, 'UNION ajoute un second SELECT si le nombre et les types de colonnes sont compatibles.', 'La categorie doit etre un entier. Aucun contenu ne peut modifier la structure SELECT/UNION.'); ?></aside></section>
<?php return (string) ob_get_clean(); }
