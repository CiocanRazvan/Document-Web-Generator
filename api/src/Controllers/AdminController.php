<?php

namespace Dog\Controllers;
use Dog\Models\Template;
use Dog\Models\User;
use Dog\Traits\AuthHelper;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Exception;

class AdminController{
    use AuthHelper;
    private $db;
    private $secret_key;

    public function __construct($db) {
        $this->db = $db;
        $this->secret_key = $_ENV['JWT_SECRET'] ?? getenv('JWT_SECRET');
    }

    public function handleRequest($method, $action='') {
        if ($method === 'OPTIONS') {
            http_response_code(200);
            exit;
        }

        $rawInput = file_get_contents("php://input");
        $jsonData = json_decode($rawInput, true);

        if ($rawInput && $jsonData === null) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Body JSON invalid."]);
            exit;
        }

        $jwt = $this->getBearerToken();
        if (!$jwt) {
            http_response_code(401);
            echo json_encode(["message" => "Acces interzis. Token lipsa."]);
            exit;
        }

        try {
            $decodedToken = JWT::decode($jwt, new Key($this->secret_key, 'HS256'));
            $user_id = (int) $decodedToken->data->id;
        } catch (Exception $e) {
            http_response_code(401);
            echo json_encode(["message" => "Acces interzis. Token invalid."]);
            exit;
        }

        $stmt = $this->db->prepare("SELECT role FROM users WHERE id = :id LIMIT 1");
        $stmt->bindParam(':id', $user_id);
        $stmt->execute();
        
        $currentUser = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$currentUser || $currentUser['role'] !== 'admin') {
            http_response_code(403);
            echo json_encode(["status" => "error", "message" => "Acces refuzat. Nu ai drepturi de administrator!"]);
            exit;
        }

        $usersModel = new User($this->db);
        $templatesModel = new Template($this->db);

        if ($action === 'users') {
            if ($method === 'GET') {
                $usersData = $usersModel->getAll();
                http_response_code(200);
                echo json_encode(["status" => "success", "data" => $usersData]);
            }
            else if ($method === 'DELETE') {
                $uri = $_SERVER['REQUEST_URI'];
                $uriParts = explode('/', $uri);
                $userId =(int) end($uriParts);
                if ($userId <= 0) {
                    http_response_code(400);
                    echo json_encode(["status" => "error", "message" => "ID invalid."]);
                    exit;
                }

                $stmt = $this->db->prepare("SELECT id FROM users WHERE id = :id LIMIT 1");
                $stmt->bindParam(':id', $userId);
                $stmt->execute();

                if (!$stmt->fetch()) {
                    http_response_code(404);
                    echo json_encode(["status" => "error", "message" => "Utilizatorul nu a fost găsit."]);
                    return;
                }

                $stmt=$this->db->prepare("UPDATE users SET is_active=false WHERE id=:id");
                $stmt->bindParam(':id', $userId);
                if ($stmt->execute()) {
                    http_response_code(200);
                    echo json_encode(["status" => "success", "message" => "Utilizator dezactivat cu succes."]);
                } else {
                    http_response_code(500);
                    echo json_encode(["status" => "error", "message" => "Eroare la dezactivarea utilizatorului."]);
                }
            }
            return;
        }

        http_response_code(405);
        echo json_encode(["status" => "error", "message" => "Metoda HTTP invalida."]);
    }
}
?>