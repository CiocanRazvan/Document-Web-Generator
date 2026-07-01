<?php

namespace Dog\Models;

class Template {
    private $conn;
    private $table_name = "templates";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create(string $name, string $content,int $user_id, ?string $description = null): bool {
        $this->conn->exec("SET NAMES 'UTF8'");
        $this->conn->exec("SET client_encoding TO 'UTF8'");

        
        if (mb_detect_encoding($content, 'UTF-8', true) === false || 
            str_contains($content, '├Ä') || str_contains($content, '─â')) {
            
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }

        $name = htmlspecialchars(strip_tags($name), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $query = "INSERT INTO " . $this->table_name . " (name, content, user_id, description) VALUES (:name, :content, :user_id, :description)";
        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":name", $name);
        $stmt->bindParam(":content", $content);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->bindParam(":description", $description);

        return $stmt->execute();
    }

    public function getAll(): array {
        $query = "SELECT id, name, created_at, headers, description, user_id FROM " . $this->table_name . " ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }

    public function getById(int $id): array|false {
        $query = "SELECT id, name, content, created_at, headers, user_id, description FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->execute();
        
        return $stmt->fetch();
    }

    public function patch(int $id, int $user_id,?string $newName = null,?string $newContent = null): bool {

        $query = "UPDATE " . $this->table_name . " SET name = :name, content = :content WHERE id = :id and user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":name", $newName);
        $stmt->bindParam(":content", $newContent);
        $stmt->bindParam(":id", $id);
        $stmt->bindParam(":user_id",$user_id);
        $stmt->execute();
    }
    
    public function saveHeaders(int $id, array $headers):bool{
        $uniqueHeaders = array_unique($headers);
        $headersString = !empty($uniqueHeaders) ? implode(', ',$uniqueHeaders) : '';
        $query = "UPDATE " . $this->table_name . " SET headers = :headers WHERE id = :id";
        $stmt = $this->conn->prepare($query);

        return $stmt->execute([':headers' => $headersString, ':id' =>$id,]);
    }

    public function delete(int $id, int $user_id): bool {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id AND user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->bindParam(":user_id", $user_id);
        return $stmt->execute();
    }
}
?>