<?php

class Database
{
    public static function connect(): PDO
    {
        $databasePath = __DIR__ . '/database.db';
        $pdo = new PDO('sqlite:' . $databasePath);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA foreign_keys = ON');

        $schema = file_get_contents(__DIR__ . '/schema.sql');

        if ($schema === false) {
            throw new RuntimeException('Unable to read schema.sql');
        }

        $pdo->exec($schema);

        $columns = $pdo->query('PRAGMA table_info(users)')->fetchAll(PDO::FETCH_COLUMN, 1);

        if (!in_array('role', $columns, true)) {
            $pdo->exec("
        ALTER TABLE users
        ADD COLUMN role TEXT NOT NULL DEFAULT 'user'
        CHECK (role IN ('user', 'admin'))
    ");
        };
        return $pdo;
    }
}
