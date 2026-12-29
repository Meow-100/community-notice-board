<?php
/** PDO connection and small prepared-statement helpers. All SQL in the project goes through these. */

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . (DB_PORT !== '' ? ';port=' . DB_PORT : '') . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,   // real prepared statements: values are never spliced into SQL
        ]);
    }
    return $pdo;
}

/** Runs a prepared statement. $params keys are named placeholders without the colon. */
function db_query(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    foreach ($params as $name => $value) {
        if ($value === null) {
            $type = PDO::PARAM_NULL;
        } elseif (is_int($value) || is_bool($value)) {
            $type = PDO::PARAM_INT;
            $value = (int)$value;
        } else {
            $type = PDO::PARAM_STR;
        }
        $stmt->bindValue(':' . $name, $value, $type);
    }
    $stmt->execute();
    return $stmt;
}

function db_all(string $sql, array $params = []): array
{
    return db_query($sql, $params)->fetchAll();
}

function db_one(string $sql, array $params = []): ?array
{
    $row = db_query($sql, $params)->fetch();
    return $row === false ? null : $row;
}

function db_val(string $sql, array $params = [])
{
    $v = db_query($sql, $params)->fetchColumn();
    return $v === false ? null : $v;
}

/** Executes INSERT/UPDATE/DELETE and returns the number of affected rows. */
function db_exec(string $sql, array $params = []): int
{
    return db_query($sql, $params)->rowCount();
}

function db_insert(string $sql, array $params = []): int
{
    db_query($sql, $params);
    return (int)db()->lastInsertId();
}

/** Current database time as 'Y-m-d H:i:s'. All timestamps come from the database so PHP and MySQL time zones never disagree. */
function db_now(): string
{
    return (string)db_val('SELECT NOW()');
}

/** Escapes % _ and ! so user text can be used inside LIKE ... ESCAPE '!'. */
function like_escape(string $s): string
{
    return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $s);
}
