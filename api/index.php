<?php
require_once __DIR__ . '/vendor/autoload.php';
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

$envPath = __DIR__ . '/../.env';

if (file_exists($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (str_starts_with(trim($line), '#')) {
            continue;
        }

        if (str_contains($line, '=')) {
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);

            $value = trim($value, '"\'');

            putenv("$key=$value");
            $_ENV[$key] = $value;
        }
    }
} else {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Eroare de sistem: Fișierul .env lipsește din rădăcina proiectului."
    ]);
    exit;
}


require_once 'config/db.php';


use Dog\Controllers\DataController;
use Dog\Controllers\DocController;
use Dog\Controllers\AuthController;
use Dog\Controllers\AdminController;

$requestUri = $_SERVER['REQUEST_URI'];

$basePath = '/dog_project/api/';
$endpoint = str_replace($basePath, '', $requestUri);

$endpoint = explode('?', $endpoint)[0];
$endpoint = trim($endpoint, '/');

$uriParts = explode('/', $endpoint);

$resource = isset($uriParts[0]) ? trim($uriParts[0]) : '';
$subResource = isset($uriParts[1]) ? trim($uriParts[1]) : '';

$action = $subResource;


$method = $_SERVER["REQUEST_METHOD"];

$database = new Database();
$db = $database->getConnection();

switch ($resource) {
    case 'auth':
        $controller = new AuthController($db);
        $controller->handleRequest($method, $action);
        break;

    case 'documents':
        $controller = new DocController($db);
        $controller->handleRequest($method, $action);
        break;

    case 'templates':
        $controller = new DocController($db);
        $controller->handleRequest($method,$action); 
        break;

    case 'data':
        $dataController = new DataController($db);

        if($subResource === 'upload-csv'){
            if($method !== 'POST'){
                http_response_code(405);
                echo json_encode(["status" => "error", "message" => "Metoda HTTP trebuie sa fei POST pentru upload."]);
                break;
            }
            $dataController->uploadCsv();
        }
        elseif ($subResource === 'generate-mock'){
            $dataController->generateMockData();
        }
        else{
            http_response_code(404);
            echo json_encode(["status" => "error", "message" => "Sub-endpoint-ul '/$resource/$subResource' nu exista."]);
        }
        break;

    case 'admin':
        $controller = new AdminController($db);
        $controller->handleRequest($method, $action);
        break;

    default:
        http_response_code(404);
        echo json_encode([
            "status" => "error", 
            "message" => "Endpoint-ul '/$resource' nu exista."
        ]);
        break;
}
?>