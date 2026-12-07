<?php
/**
 * YOUTHKRA Database Query Helpers
 * -------------------------------------------------------------
 * Menyediakan wrapper helper PDO untuk query single, all, dan exec.
 */

require_once __DIR__ . '/../../config/database.php';

function db_one(string $sql, array $params = []): ?array
{
    global $pdo;
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $row = $st->fetch();
    return $row ?: null;
}

function db_all(string $sql, array $params = []): array
{
    global $pdo;
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

function db_exec(string $sql, array $params = []): bool
{
    global $pdo;
    $st = $pdo->prepare($sql);
    return $st->execute($params);
}
