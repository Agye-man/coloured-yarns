<?php
/**
 * Database base class. Every Model in classes/ extends this.
 * It only opens the connection and offers small helpers for prepared statements.
 */
class Database
{
    /** @var mysqli */
    protected $conn;

    public function __construct()
    {
        require_once __DIR__ . '/db_cred.php';
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        try {
            $this->conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            $this->conn->set_charset('utf8mb4');
        } catch (mysqli_sql_exception $e) {
            error_log('DB connection failed: ' . $e->getMessage());
            die('Connection failed.');
        }
    }

    /**
     * Run a prepared statement and return all rows as associative arrays.
     * $types uses mysqli letters: i = int, d = decimal, s = string.
     */
    protected function fetchAll(string $sql, string $types = '', array $params = []): array
    {
        $stmt = $this->conn->prepare($sql);
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $rows;
    }

    /** Run a prepared statement and return the first row, or null. */
    protected function fetchOne(string $sql, string $types = '', array $params = []): ?array
    {
        $rows = $this->fetchAll($sql, $types, $params);
        return $rows[0] ?? null;
    }

    /** Run an INSERT / UPDATE / DELETE. Returns the number of affected rows. */
    protected function execute(string $sql, string $types = '', array $params = []): int
    {
        $stmt = $this->conn->prepare($sql);
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();
        return $affected;
    }

    protected function lastId(): int
    {
        return (int) $this->conn->insert_id;
    }
}
