<?php
// Shared database connection and query helpers. We pass SQL errors >= 50000 straight to the user and hide system errors.

function db(): PDO
{
    static $conn = null;

    if ($conn === null) {
        $dsn = sprintf(
            'sqlsrv:Server=%s,%s;Database=%s;TrustServerCertificate=1;LoginTimeout=30',
            getenv('DB_HOST'),
            getenv('DB_PORT') ?: '1433',
            getenv('DB_NAME')
        );

        // The hosted database pauses when idle and takes up to a minute to wake,
        // so try a few times before giving up
        for ($try = 1; $conn === null; $try++) {
            try {
                $conn = new PDO($dsn, getenv('DB_USER'), getenv('DB_PASS'), [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);
            } catch (PDOException $e) {
                error_log('Database connection failed (try ' . $try . '): ' . $e->getMessage());
                if ($try === 3) {
                    http_response_code(503);
                    exit('The database is starting up. Please refresh the page in a minute.');
                }
                sleep(5);
            }
        }
    }

    return $conn;
}

function query(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function fetch_all(string $sql, array $params = []): array
{
    return query($sql, $params)->fetchAll();
}

function fetch_one(string $sql, array $params = []): ?array
{
    $row = query($sql, $params)->fetch();
    return $row ?: null;
}

function fetch_value(string $sql, array $params = []): mixed
{
    return query($sql, $params)->fetchColumn();
}

function db_error_message(PDOException $e): string
{
    $info = $e->errorInfo ?? [];
    $code = (int) ($info[1] ?? 0);

    if ($code >= 50000) {
        return preg_replace('/^.*\]/', '', $info[2]);
    }
    if ($code === 2601 || $code === 2627) {
        return 'That record already exists.';
    }
    if ($code === 547) {
        return 'That change breaks a rule in the database.';
    }

    error_log($e->getMessage());
    return 'Something went wrong. Please try again.';
}
