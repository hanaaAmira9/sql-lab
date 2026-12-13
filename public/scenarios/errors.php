<?php
function render_errors(PDO $pdo): string {
    $mode = ScenarioRunner::mode();
    $raw = (string) ($_GET['name'] ?? 'Laptop Demo');
    $query = '';
    $rows = [];
    $publicMessage = '';
    if ($raw !== '') {
        if ($mode === 'vulnerable') {
            $query = "SELECT id, name, price FROM products WHERE name = '$raw'";

            try {
                 $rows = $pdo->query($query)->fetchAll();
                } catch (Throwable $exception) {
                    $publicMessage = $exception->getMessage();
                    error_log('sqli-lab: ' . $exception->getMessage());
                }
        } else {
            $query = 'SELECT id, name, price FROM products WHERE name = :name';
            $stmt = $pdo->prepare($query); $stmt->execute([':name' => $raw]); $rows = $stmt->fetchAll();
        }
        ScenarioRunner::log($pdo, 'errors', $mode, $publicMessage ? 'sql_error' : 'success');
    }
    ob_start(); ?>
    <section class="scenario-layout"><article class="panel work-panel"><p class="panel-kicker">Recherche textuelle</p><form method="get" class="test-form"><input type="hidden" name="scenario" value="errors"><input type="hidden" name="mode" value="<?= $mode ?>"><label>Nom du produit</label><div class="input-row"><input name="name" value="<?= ScenarioRunner::escape($raw) ?>"><button class="primary-button">Rechercher</button></div><p class="hint">Teste une apostrophe: <code>'</code></p></form>
        <?php if ($publicMessage): ?><div class="notice danger">Message public brut: <?= ScenarioRunner::escape($publicMessage) ?></div><?php elseif ($mode === 'corrected'): ?><div class="notice success">Message public generique: aucun detail SQL expose.</div><?php endif; ?><?= render_rows($rows) ?></article><aside class="panel explain-panel"><p class="panel-kicker">Trace SQL</p><pre class="sql-trace"><code><?= $query ? ScenarioRunner::renderQuery($query) : 'Aucune requete executee' ?></code></pre><?= render_explanation($mode, 'Les exceptions peuvent divulguer syntaxe, chemin ou objets internes.', 'Le client reçoit un message generique; les details restent en journal serveur, mais surtout la concatenation SQL est supprimée.'); ?></aside></section>
<?php return (string) ob_get_clean(); }
