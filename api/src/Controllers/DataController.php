<?php

namespace Dog\Controllers;
use Exception;
use Dog\Services\CsvParser;
use Dog\Services\MockarooService;
use Dog\Services\PdfBuilder;
use Dog\Services\JsonParser;

class DataController {
    private $db;

    public function __construct($db){
        $this->db = $db;
    }
    
    public function uploadCsv(): void { 
        try {
            if (!isset($_FILES['csv_file'])) {
                throw new Exception("No file uploaded");
            }

            $file = $_FILES['csv_file'];
            if ($file['error'] !== UPLOAD_ERR_OK) {
                throw new Exception("File upload error: " . $file['error']);
            }

            if (!isset($_POST['template_name']) || empty($_POST['template_name'])) {
                throw new Exception("Template name is required.");
            }

            $templateName = $_POST['template_name'];
             // Detectare tip fișier după extensie și MIME
            $fileContent = trim(file_get_contents($file['tmp_name']));
            $firstChar = substr($fileContent, 0, 1);
            
            // Un fișier JSON valid începe mereu cu { (obiect) sau [ (array)
            $isJson = ($firstChar === '{' || $firstChar === '[');

            if ($isJson) {
                $cleanData = JsonParser::parseGrouped($file['tmp_name']);
            } else {
                $cleanData = CsvParser::parseGrouped($file['tmp_name']);
            }

            if (empty($cleanData)) {
                throw new Exception("Fișierul este gol sau invalid.");
            }


            $pdfBuilder = new PdfBuilder($this->db);
            $tmpFiles = [];

            $zipPath = tempnam(sys_get_temp_dir(), 'pdfs_') . '.zip';
            $zip = new \ZipArchive();
            if ($zip->open($zipPath, \ZipArchive::CREATE) !== true) {
                throw new Exception("Nu s-a putut crea arhiva ZIP.");
            }

            foreach ($cleanData as $index => $row) {
                $tmpPdf = tempnam(sys_get_temp_dir(), 'pdf_');
                $pdfBuilder->savePdfToPath($templateName, $row, $tmpPdf);
                $zip->addFile($tmpPdf, "document_" . ($index + 1) . ".pdf");
                $tmpFiles[] = $tmpPdf;
            }

            $zip->close();

            // Sterge fisierele temporare dupa close()
            foreach ($tmpFiles as $f) {
                unlink($f);
            }

            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="documente.zip"');
            header('Content-Length: ' . filesize($zipPath));
            readfile($zipPath);
            unlink($zipPath);
            exit;

        } catch (Exception $e) {
            http_response_code(400);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
    }
    
    public function generateMockData(): void {
        header('Content-Type: application/json; charset=utf-8');
        try {

            $count = isset($_GET['count']) ? (int)$_GET['count'] : 10;

            if($count <= 0 || $count > 500){
                throw new Exception("Count must be a positive integer between 1 and 500");
            }

            $mockData = MockarooService::generateJson($count);
            echo json_encode($mockData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }
}