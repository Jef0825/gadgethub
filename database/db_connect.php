<?php

require_once __DIR__ . '/../config/config.php';

class Database {
    private $connection;
    private $error;

    public function __construct() {
        $this->connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

        if ($this->connection->connect_error) {
            $this->error = "Connection failed: " . $this->connection->connect_error;
            $this->logError($this->error);
            if (DEV_MODE) {
                die($this->error);
            } else {
                die("Database connection error. Please try again later.");
            }
        }

        $this->connection->set_charset("utf8mb4");
    }

    public function getConnection() {
        return $this->connection;
    }

    public function prepare($query) {
        return $this->connection->prepare($query);
    }

    public function execute($stmt) {
        if (!$stmt->execute()) {
            $this->error = "Execute failed: " . $stmt->error;
            $this->logError($this->error);
            return false;
        }
        return true;
    }

    public function getResult($stmt) {
        return $stmt->get_result();
    }

    public function closeStatement($stmt) {
        if ($stmt) {
            $stmt->close();
        }
    }

    public function close() {
        if ($this->connection) {
            $this->connection->close();
        }
    }

    public function logError($message) {
        $logDir = __DIR__ . '/../logs';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        $logFile = $logDir . '/error_log.txt';
        $timestamp = date('Y-m-d H:i:s');
        $logMessage = "[$timestamp] $message\n";
        file_put_contents($logFile, $logMessage, FILE_APPEND);
    }

    public function lastInsertId() {
        return $this->connection->insert_id;
    }

    public function affectedRows() {
        return $this->connection->affected_rows;
    }
}

$db = new Database();
