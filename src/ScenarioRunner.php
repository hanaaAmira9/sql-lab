<?php

declare(strict_types=1);

final class ScenarioRunner
{
    public static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function mode(): string
    {
        $mode = $_GET['mode'] ?? $_POST['mode'] ?? 'vulnerable';
        return $mode === 'corrected' ? 'corrected' : 'vulnerable';
    }

    public static function log(PDO $pdo, string $scenario, string $mode, string $status): void
    {
        try {
            $stmt = $pdo->prepare('INSERT INTO test_logs (scenario, mode, status) VALUES (?, ?, ?)');
            $stmt->execute([$scenario, $mode, $status]);
        } catch (Throwable) {
            // Le laboratoire reste utilisable même si le journal est indisponible.
        }
    }

    public static function renderQuery(string $query): string
    {
        return self::escape($query);
    }
}
