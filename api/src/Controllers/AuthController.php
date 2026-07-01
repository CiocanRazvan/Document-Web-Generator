<?php

namespace Dog\Controllers;

use PDO;
use PDOException;
use Firebase\JWT\JWT;

class AuthController {
    private $conn;
    private $secret_key; 
    private $token_expiration;

    public function __construct($db) {
        $this->conn = $db;
        $this->secret_key = $_ENV['JWT_SECRET'] ?? getenv('JWT_SECRET');
        $this->token_expiration = (int) ($_ENV['JWT_EXPIRATION'] ?? getenv('JWT_EXPIRATION') ?? 3600);
    }

    public function handleRequest($method, $action) {
        if ($method !== 'POST') {
            http_response_code(405);
            echo json_encode(["message" => "Metoda nepermisa. Foloseste POST."]);
            return;
        }

        $data = json_decode(file_get_contents("php://input"));

        if ($action === 'register') {
            $this->register($data);
        } elseif ($action === 'login') {
            $this->login($data);
        } else {
            http_response_code(404);
            echo json_encode(["message" => "Actiunea de auth nu exista."]);
        }
    }

    private function register($data) {
        if (empty($data->username) || empty($data->email) || empty($data->password)) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Completeaza toate campurile."]);
            return;
        }

        if (strlen($data->password) < 8) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Parola trebuie să aibă cel puțin 8 caractere."]);
            return;
        }

        if (!filter_var($data->email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Email invalid."]);
            return;
        }

        $username = htmlspecialchars(strip_tags($data->username), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $email = filter_var($data->email, FILTER_SANITIZE_EMAIL);

        $password_hash = password_hash($data->password, PASSWORD_BCRYPT);

        $query = "INSERT INTO users (username, email, password_hash) VALUES (:username, :email, :password_hash)";
        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':password_hash', $password_hash);

        try {
            if ($stmt->execute()) {
                http_response_code(201);
                echo json_encode(["status" => "success", "message" => "Utilizator inregistrat cu succes!"]);
            }
        } catch (PDOException $e) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Email-ul sau username-ul este deja folosit."]);
        }
    }

    private function login($data) {
        $query = "SELECT id, username, password_hash, role FROM users WHERE email = :email AND is_active = true";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $data->email);
        $stmt->execute();

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($data->password, $user['password_hash'])) {
            
            $issuedAt = time();
            $expirationTime = $issuedAt + $this->token_expiration; 

            $payload = array(
                "iat" => $issuedAt,
                "exp" => $expirationTime,
                "iss" => "dog_project", 
                "data" => array(
                    "id" => $user['id'],
                    "username" => $user['username'],
                    "role" => $user['role']
                )
            );

            $jwt = JWT::encode($payload, $this->secret_key, 'HS256');
            $role = $user['role'];

            http_response_code(200);
            echo json_encode([
                "status" => "success",
                "message" => "Logare reusita.",
                "token" => $jwt,
                "role" => $role
            ]);
        } else {
            http_response_code(401);
            echo json_encode(["status" => "error", "message" => "Email sau parola incorecta."]);
        }
    }
}
?>