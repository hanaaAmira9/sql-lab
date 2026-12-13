<?php
function render_order_by(PDO $pdo): string {
    $mode = ScenarioRunner::mode();
    $sort = (string) ($_GET['sort'] ?? 'name');
    $direction = strtoupper((string) ($_GET['direction'] ?? 'ASC'));
    $rows = [];
    $query = '';
    if ($mode === 'vulnerable') {
        $query = "SELECT id, name, price FROM products ORDER BY $sort $direction";
        try { $rows = $pdo->query($query)->fetchAll(); } catch (Throwable $exception) { $rows = [['error' => $exception->getMessage()]]; }
    } else {
        $allowed = ['name' => 'name', 'price' => 'price'];
        $column = $allowed[$sort] ?? 'name';
        $direction = $direction === 'DESC' ? 'DESC' : 'ASC';
        $query = "SELECT id, name, price FROM products ORDER BY $column $direction";
        $stmt = $pdo->prepare($query);
        $stmt->execute();
        $rows = $stmt->fetchAll();
    }
    ScenarioRunner::log($pdo, 'order_by', $mode, 'success');
    ob_start(); ?>
    <section class="scenario-layout"><article class="panel work-panel"><p class="panel-kicker">Tri des produits</p><form method="get" class="test-form"><input type="hidden" name="scenario" value="order_by"><input type="hidden" name="mode" value="<?= $mode ?>"><div class="form-grid"><div><label>Colonne</label><select name="sort"><option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Nom</option><option value="price" <?= $sort === 'price' ? 'selected' : '' ?>>Prix</option><option value="id" <?= $sort === 'id' ? 'selected' : '' ?>>id</option></select></div><div><label>Direction</label><select name="direction"><option value="ASC" <?= $direction === 'ASC' ? 'selected' : '' ?>>ASC</option><option value="DESC" <?= $direction === 'DESC' ? 'selected' : '' ?>>DESC</option></select></div></div><button class="primary-button">Appliquer</button></form><?= render_rows($rows) ?></article><aside class="panel explain-panel"><p class="panel-kicker">Trace SQL</p><pre class="sql-trace"><code><?= ScenarioRunner::renderQuery($query) ?></code></pre><?= render_explanation($mode, 'Les noms de colonnes ne sont pas des valeurs liées avec les paramètres classiques.', 'Une liste blanche associe les choix publics aux identifiants SQL autorises. ASC/DESC est egalement limite a deux constantes.'); ?></aside></section>
<?php return (string) ob_get_clean(); }
