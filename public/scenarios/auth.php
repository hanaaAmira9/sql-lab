<?php
function render_auth(PDO $pdo): string {
    $mode = ScenarioRunner::mode();
    $username = (string) ($_POST['username'] ?? ($_GET['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? ($_GET['password'] ?? ''));
    $query = '';
    $message = '';
    $submitted = $username !== '' || $password !== '';

    if ($submitted) {
        if ($mode === 'vulnerable') {
            try {
                $query = "SELECT id, username, role FROM users WHERE username = '$username' AND password = '$password'";
                $row = $pdo->query($query)->fetch();
                $valid = (bool) $row;
                $message = $valid ? 'Connexion reussie : ' . $row['username'] : 'Identifiants invalides ou incorrects';
            } catch (Throwable $exception) {
                $message = 'Erreur SQL: ' . $exception->getMessage();
            }
        } else {
            $query = 'SELECT id, username, role FROM users WHERE username = :username AND password = :password';
            $stmt = $pdo->prepare($query);
            $stmt->execute([':username' => $username, ':password' => $password]);
            $row = $stmt->fetch();
            $valid = (bool) $row;
            $message = $valid ? 'Connexion reussie : ' . $row['username'] : 'Identifiants invalides ou incorrects';
        }
        ScenarioRunner::log($pdo, 'auth', $mode, $message);
    }

    ob_start(); ?>
    <section class="scenario-layout">
        <article class="panel work-panel"><p class="panel-kicker">Formulaire de connexion</p>
            <form method="post" class="test-form"><input type="hidden" name="mode" value="<?= $mode ?>">
                <label>Nom d'utilisateur</label><input name="username" value="<?= ScenarioRunner::escape($username) ?>" autocomplete="off">
                <label>Mot de passe</label><input name="password" type="text" value="<?= ScenarioRunner::escape($password) ?>" autocomplete="off">
                <button class="primary-button" type="submit">Se connecter</button>
                <p class="hint">Test vulnerable: <code>' OR '1'='1' -- </code>  Mode corrige: <code>admin / Admin123!</code>, <code>student / Student123!</code>.</p>
            </form>
            <?php if ($message): ?><div class="notice <?= str_starts_with($message, 'Connexion') ? 'success' : 'danger' ?>"><?= ScenarioRunner::escape($message) ?></div><?php endif; ?>
        </article>
        <aside class="panel explain-panel"><p class="panel-kicker">Trace SQL</p><pre class="sql-trace"><code><?= $query ? ScenarioRunner::renderQuery($query) : 'Aucune requete executee' ?></code></pre>
            <?= render_explanation($mode, 'Le nom et le mot de passe sont concaténés directement dans SQL. Une entrée SQL peut modifier la clause WHERE et contourner la vérification des identifiants.', 'Le nom et le mot de passe sont transmis comme paramètres liés. Ils sont comparés aux valeurs fictives stockées en clair dans la base.'); ?>
        </aside>
    </section>
<?php return (string) ob_get_clean(); }
