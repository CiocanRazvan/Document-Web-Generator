<?php
class Database {
    private $host;
    private $port;
    private $db_name;
    private $username;
    private $password;
    public $conn;

    public function __construct() {
        $this->host     = $_ENV['DB_HOST']     ?? getenv('DB_HOST')     ?: 'localhost';
        $this->port     = $_ENV['DB_PORT']     ?? getenv('DB_PORT')     ?: '5050';
        $this->db_name  = $_ENV['DB_DATABASE'] ?? getenv('DB_DATABASE') ?: '';
        $this->username = $_ENV['DB_USERNAME'] ?? getenv('DB_USERNAME') ?: '';
        $this->password = $_ENV['DB_PASSWORD'] ?? getenv('DB_PASSWORD') ?: '';
    }

    public function getConnection() {
        $this->conn = null;

        try {
            $dsn = "pgsql:host=" . $this->host . ";port=" . $this->port . ";dbname=" . $this->db_name . ";options='--client_encoding=UTF8'";
            
            $this->conn = new PDO($dsn, $this->username, $this->password);
            $this->conn->exec("SET client_encoding TO 'UTF8'");
            
            // setam PDO sa arunce excepții la orice eroare SQL
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
            
            // setam returnarea standard ca array asociativ (pentru conversia in JSON)
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            
        } catch(PDOException $exception) {
            http_response_code(500);
            echo json_encode([
                "status" => "error",
                "message" => "Eroare de conexiune la baza de date.",
                "debug" => $exception->getMessage()
            ]);
            exit();
        }

        return $this->conn;
    }
}
?>