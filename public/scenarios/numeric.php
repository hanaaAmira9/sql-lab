<?php
function render_numeric(PDO $pdo): string {
    $mode = ScenarioRunner::mode();
    $raw = (string) ($_GET['id'] ?? '1');
    $query = '';
    $rows = [];
    $message = '';

    if ($raw !== '') {
        if ($mode === 'vulnerable') {
            $query = "SELECT * FROM students WHERE id = $raw";
            try {
                $rows = $pdo->query($query)->fetchAll();
            } catch (Throwable $exception) {
                $message = 'Erreur SQL possible: ' . $exception->getMessage();
            }
        } else {
            $id = filter_var($raw, FILTER_VALIDATE_INT);
            if ($id === false || $id < 1) {
                $message = 'Identifiant invalide';
            } else {
                $query = 'SELECT * FROM students WHERE id = :id';
                $stmt = $pdo->prepare($query);
                $stmt->execute([':id' => $id]);
                $rows = $stmt->fetchAll();
            }
        }
        ScenarioRunner::log($pdo, 'numeric', $mode, $message ?: 'success');
    }

    ob_start(); ?>
    <section class="scenario-layout">
        <article class="panel work-panel">
            <p class="panel-kicker">Point d'entree / URL</p>
            <form method="get" class="test-form">
                <input type="hidden" name="scenario" value="numeric"><input type="hidden" name="mode" value="<?= $mode ?>">
                <label for="id">Identifiant etudiant</label>
                <div class="input-row"><input id="id" name="id" value="<?= ScenarioRunner::escape($raw) ?>" autocomplete="off"><button class="primary-button" type="submit">Executer</button></div>
                <p class="hint">Essaie: <code>1</code>, <code>1 OR 1=1</code>, <code>abc</code></p>
            </form>
            <?php if ($message): ?><div class="notice <?= str_contains($message, 'Erreur') ? 'danger' : 'warning' ?>"><?= ScenarioRunner::escape($message) ?></div><?php endif; ?>
            <?= render_rows($rows) ?>
        </article>
        <aside class="panel explain-panel">
            <p class="panel-kicker">Trace SQL</p><pre class="sql-trace"><code><?= $query ? ScenarioRunner::renderQuery($query) : 'Aucune requete executee' ?></code></pre>
            <?= render_explanation($mode, 'La valeur entre dans une instruction numerique. En mode corrige, un entier est valide puis transmis avec PDO comme valeur parametree.', 'La validation rejette toute chaine hors type entier. Une requete preparee empeche ensuite toute interpretation supplementaire.'); ?>
        </aside>
    </section>
<?php return (string) ob_get_clean(); }
