<?php

namespace Dog\Controllers;

use Dog\Models\Template;
use Dog\Services\PdfBuilder;
use Dog\Traits\AuthHelper;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Exception;
use Dog\Services\TemplateEngine;

class DocController {
    use AuthHelper;

    private $db;
    private $pdfBuilder;
    private $user_id;
    private $user_role;

    public function __construct($db) {
        $this->db = $db;
        $this->pdfBuilder = new PdfBuilder($db);
    }


    public function handleRequest(string $method, string $action = ''): void {
        if ($method === 'OPTIONS') {
            http_response_code(200);
            exit;
        }

        try {
            $this->authenticateUser();

            $rawInput = file_get_contents("php://input");
            $jsonData = json_decode($rawInput, true) ?? [];

            if ($action === 'generate-pdf' && $method === 'POST') {
                $this->handleGeneratePdf($jsonData);
                return;
            }

            if ($action === 'export' && $method === 'GET') {
                $this->handleExport();
                return;
            }

            $templateModel = new Template($this->db);

            switch ($method) {
                case 'GET':
                    $this->handleGet($action, $templateModel);
                    break;

                case 'POST':
                    $this->handlePost($jsonData, $templateModel);
                    break;

                case 'PATCH':
                    $this->handlePatch((int) $action, $jsonData, $templateModel);
                    break;

                case 'DELETE':
                    $this->handleDelete((int) $action, $templateModel);
                    break;

                default:
                    throw new Exception("Metoda HTTP invalidă.", 405);
            }

        } catch (Exception $e) {
            $code = $e->getCode();
            $httpCode = ($code >= 400 && $code <= 599) ? $code : 500;
            http_response_code($httpCode);
            echo json_encode([
                "status"  => "error",
                "message" => $e->getMessage()
            ]);
        }
    }

    private function authenticateUser(): void {
        $jwt = $this->getBearerToken();

        if (!$jwt) {
            throw new Exception("Acces interzis. Token lipsă.", 401);
        }

        $secretKey = $_ENV['JWT_SECRET'] ?? getenv('JWT_SECRET');
        if (empty($secretKey)) {
            error_log('[DocController] JWT_SECRET nu este setat în variabilele de mediu!');
            throw new Exception("Eroare de configurare a serverului.", 500);
        }

        try {
            $decoded = JWT::decode($jwt, new Key($secretKey, 'HS256'));
            $this->user_id = (int) $decoded->data->id;
            $this->user_role = $decoded->data->role ?? 'user';
        } catch (Exception $e) {
            throw new Exception("Acces interzis. Token invalid sau expirat.", 401);
        }
    }

    private function handleGet(string $action, Template $templateModel): void {
        if (is_numeric($action)) {
            $template = $templateModel->getById((int) $action);

            if (!$template) {
                throw new Exception("Șablonul nu a fost găsit.", 404);
            }

            http_response_code(200);
            echo json_encode(["status" => "success", "data" => $template]);
        } else {
            $templates = $templateModel->getAll();

            http_response_code(200);
            echo json_encode(["status" => "success", "data" => $templates]);
        }
    }


    private function handlePost(array $data, Template $templateModel): void {
        $name = trim($data['name']    ?? '');
        $content = trim($data['content'] ?? '');

        if (empty($name) || empty($content)) {
            throw new Exception("Date incomplete. Lipsesc numele sau conținutul.", 400);
        }

        $description = trim($data['description'] ?? '');

        try {
            if (!$templateModel->create($name, $content, $this->user_id, $description)) {
                throw new Exception("Eroare la salvarea în baza de date.", 503);
            }

            $templateId = (int) $this->db->lastInsertId();
            $templateEngine = new TemplateEngine($this->db);
            $headers = $templateEngine->extractHeaders($content);
            $templateModel->saveHeaders($templateId, $headers);

            http_response_code(201);
            echo json_encode([
                "status" => "success",
                "message" => "Șablonul a fost salvat cu succes.",
                "template_id" => $templateId
            ]);
        } catch (Exception $e) {
            error_log("DocController::handlePost - " . $e->getMessage());
            throw new Exception("Eroare la salvarea șablonului.", 503);
        }
    }


    private function handlePatch(int $templateId, array $data, Template $templateModel): void {
        if ($templateId <= 0) {
            throw new Exception("ID-ul șablonului trebuie să fie numeric pozitiv.", 400);
        }

        $newName = isset($data['name'])    ? trim($data['name'])    : null;
        $newContent = isset($data['content']) ? trim($data['content']) : null;

        if ($newName === null && $newContent === null) {
            throw new Exception("Niciun câmp de actualizat. Furnizați 'name' și/sau 'content'.", 400);
        }

        try {
            $template = $templateModel->getById($templateId);

            if (!$template) {
                throw new Exception("Șablonul nu a fost găsit.", 404);
            }

            if ($this->user_role !== 'admin' && (int) $template['user_id'] !== $this->user_id) {
                throw new Exception("Nu ai permisiunea de a modifica acest șablon.", 403);
            }

            if (!$templateModel->patch($templateId, (int) $template['user_id'], $newName, $newContent)) {
                throw new Exception("Eroare la actualizarea în baza de date.", 503);
            }

            http_response_code(200);
            echo json_encode(["status" => "success", "message" => "Șablonul a fost actualizat cu succes."]);
        } catch (Exception $e) {
            error_log("DocController::handlePatch - " . $e->getMessage());
            throw $e;
        }
    }


    private function handleDelete(int $templateId, Template $templateModel): void {
        if ($templateId <= 0) {
            throw new Exception("ID-ul șablonului trebuie să fie numeric pozitiv.", 400);
        }

        try {
            $template = $templateModel->getById($templateId);

            if (!$template) {
                throw new Exception("Șablonul nu a fost găsit.", 404);
            }

            if ($this->user_role !== 'admin' && (int) $template['user_id'] !== $this->user_id) {
                throw new Exception("Nu ai permisiunea de a șterge acest șablon.", 403);
            }

            if (!$templateModel->delete($templateId, (int) $template['user_id'])) {
                throw new Exception("Eroare la ștergerea din baza de date.", 503);
            }

            http_response_code(200);
            echo json_encode(["status" => "success", "message" => "Șablonul a fost șters cu succes."]);
        } catch (Exception $e) {
            error_log("DocController::handleDelete - " . $e->getMessage());
            throw $e;
        }
    }


    private function handleGeneratePdf(array $data): void {
        if (empty($data['template']) || empty($data['variables'])) {
            throw new Exception("Date incomplete. Lipsesc șablonul sau variabilele.", 400);
        }

        try {
            $templateName = $data['template'];
            $variables = $data['variables'];

            $rawFilename = $data['filename'] ?? 'document.pdf';
            $fileName = preg_match('/^[a-zA-Z0-9_\-\.]+\.pdf$/i', $rawFilename)
                ? $rawFilename
                : 'document_' . time() . '.pdf';

            $this->pdfBuilder->downloadPdf($templateName, $variables, $fileName);

            http_response_code(200);
            echo json_encode([
                "status" => "success",
                "message" => "PDF generat cu succes.",
                "filename" => $fileName
            ]);
        } catch (Exception $e) {
            error_log("DocController::handleGeneratePdf - " . $e->getMessage());
            throw new Exception("Eroare la generarea PDF-ului: " . $e->getMessage(), 500);
        }
    }

    private function handleExport(): void {
        try {
            $format = strtolower($_GET['format'] ?? 'json');
            $singleId = isset($_GET['id']) ? (int) $_GET['id'] : null;
            $templateModel = new Template($this->db);

            if ($singleId) {
                $template = $templateModel->getById($singleId);
                if (!$template) {
                    throw new Exception("Șablonul nu a fost găsit.", 404);
                }
                $templates = [$template];
            } else {
                $templates = $templateModel->getAll();
            }

            if ($format === 'csv') {
                $this->exportAsCsv($templates);
            } else {
                $this->exportAsJson($templates);
            }
        } catch (Exception $e) {
            error_log("DocController::handleExport - " . $e->getMessage());
            throw new Exception("Eroare la exportul datelor.", 500);
        }
    }


    private function exportAsJson(array $templates): void {
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="templates_' . date('Ymd_His') . '.json"');
        echo json_encode($templates, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function exportAsCsv(array $templates): void {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="templates_' . date('Ymd_His') . '.csv"');

        $output = fopen('php://output', 'w');

        fputs($output, "\xEF\xBB\xBF");

        fputcsv($output, ['id', 'name', 'description', 'created_at']);

        foreach ($templates as $template) {
            fputcsv($output, [
                $template['id'] ?? '',
                $template['name'] ?? '',
                $template['description'] ?? '',
                $template['created_at'] ?? '',
            ]);
        }

        fclose($output);
        exit;
    }
}