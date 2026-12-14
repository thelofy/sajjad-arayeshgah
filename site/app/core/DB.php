<?php
declare(strict_types=1);

/** Thin PDO wrapper. Every query uses prepared statements. */
final class DB
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $c = config('db');
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], (int)($c['port'] ?? 3306), $c['name']);
            self::$pdo = new PDO($dsn, $c['user'], $c['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false,
            ]);
            self::$pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci, time_zone = '+03:30'");
            // READ COMMITTED: reads after a row lock (SELECT ... FOR UPDATE) must see rows committed by the
            // previous lock holder; the REPEATABLE READ default would reuse an older snapshot and allow
            // double bookings under concurrency. Works on MySQL and MariaDB.
            self::$pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');
            // Some shared-host MariaDB images ship ONLY_FULL_GROUP_BY; the queries are written for it, this is a safety net.
            self::$pdo->exec("SET SESSION sql_mode = REPLACE(@@SESSION.sql_mode, 'ONLY_FULL_GROUP_BY', '')");
        }
        return self::$pdo;
    }

    public static function setPdo(PDO $pdo): void
    {
        self::$pdo = $pdo;
    }

    public static function run(string $sql, array $params = []): PDOStatement
    {
        $st = self::pdo()->prepare($sql);
        $positional = array_is_list($params);
        $i = 0;
        foreach ($params as $k => $v) {
            if (is_bool($v)) $v = (int)$v;
            $type = is_int($v) ? PDO::PARAM_INT : (is_null($v) ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $st->bindValue($positional ? ++$i : ':' . ltrim((string)$k, ':'), $v, $type);
        }
        $st->execute();
        return $st;
    }

    public static function all(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    public static function one(string $sql, array $params = []): ?array
    {
        $r = self::run($sql, $params)->fetch();
        return $r === false ? null : $r;
    }

    public static function val(string $sql, array $params = [])
    {
        $r = self::run($sql, $params)->fetchColumn();
        return $r === false ? null : $r;
    }

    public static function col(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll(PDO::FETCH_COLUMN);
    }

    public static function exec(string $sql, array $params = []): int
    {
        return self::run($sql, $params)->rowCount();
    }

    private static function ident(string $name): string
    {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $name)) throw new InvalidArgumentException('Bad identifier');
        return '`' . $name . '`';
    }

    public static function insert(string $table, array $data): int
    {
        $cols = array_map([self::class, 'ident'], array_keys($data));
        $sql = 'INSERT INTO ' . self::ident($table) . ' (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($data), '?')) . ')';
        self::run($sql, array_values($data));
        return (int)self::pdo()->lastInsertId();
    }

    public static function update(string $table, array $data, string $where, array $params = []): int
    {
        $set = [];
        foreach (array_keys($data) as $k) $set[] = self::ident($k) . '=?';
        $sql = 'UPDATE ' . self::ident($table) . ' SET ' . implode(',', $set) . ' WHERE ' . $where;
        return self::exec($sql, array_merge(array_values($data), $params));
    }

    public static function find(string $table, int $id): ?array
    {
        return self::one('SELECT * FROM ' . self::ident($table) . ' WHERE id=?', [$id]);
    }

    public static function delete(string $table, int $id): int
    {
        return self::exec('DELETE FROM ' . self::ident($table) . ' WHERE id=?', [$id]);
    }

    /** Runs $fn inside a transaction (nested calls join the outer one). */
    public static function tx(callable $fn)
    {
        $pdo = self::pdo();
        if ($pdo->inTransaction()) return $fn();
        $pdo->beginTransaction();
        try {
            $r = $fn();
            $pdo->commit();
            return $r;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    /** Builds "?,?,?" for IN clauses. */
    public static function in(array $items): string
    {
        return $items ? implode(',', array_fill(0, count($items), '?')) : 'NULL';
    }
}
