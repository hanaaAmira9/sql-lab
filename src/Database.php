<?php

declare(strict_types=1);

final class Database
{
    public static function connect(): PDO
    {
        $host = getenv('DB_HOST');
        $name = getenv('DB_NAME');
        $user = getenv('DB_USER');
        $password = getenv('DB_PASSWORD');

        $host = $host === false ? 'db' : $host;
        $name = $name === false ? 'sqli_lab' : $name;
        $user = $user === false ? 'sqli_app' : $user;
        $password = $password === false ? 'lab_password_change_me' : $password;

        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $host, $name);

        $pdo = new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        self::seedUsers($pdo);
        return $pdo;
    }

    private static function seedUsers(PDO $pdo): void
    {
        $passwordColumn = $pdo->query("SHOW COLUMNS FROM users LIKE 'password'")->fetch();
        if (!$passwordColumn) {
            $legacyPasswordColumn = $pdo->query("SHOW COLUMNS FROM users LIKE 'password_hash'")->fetch();
            if ($legacyPasswordColumn) {
                $pdo->exec('ALTER TABLE users CHANGE COLUMN password_hash password VARCHAR(255) NOT NULL');
            }
        }

        $accounts = [
            'admin' => ['password' => 'Admin123!', 'role' => 'administrator'],
            'student' => ['password' => 'Student123!', 'role' => 'student'],
        ];

        $statement = $pdo->prepare(
            'INSERT INTO users (username, password, role) VALUES (:username, :password, :role) '
            . 'ON DUPLICATE KEY UPDATE password = VALUES(password), role = VALUES(role)'
        );

        foreach ($accounts as $username => $account) {
            $statement->execute([
                ':username' => $username,
                ':password' => $account['password'],
                ':role' => $account['role'],
            ]);
        }
    }
}
