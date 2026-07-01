<?php

namespace Dog\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Exception;
use PDO;

class PdfBuilder {
    private TemplateEngine $templateEngine;

    public function __construct(PDO $pdo) {

        $this->templateEngine = new TemplateEngine($pdo);
    }

    public function renderTemplate(string $templateName,array $data = []): string {
        
        return $this->templateEngine->renderByName($templateName, $data);
    }

    public function downloadPdf(string $templateName, array $data =[], string $fileName = 'document.pdf'): void {
        try {
            $html = $this->renderTemplate($templateName, $data);
            $dompdf = $this->buildDompdf($html);
            $dompdf->stream($fileName, ['Attachment' => true]);
        } catch (Exception $e) {
            throw new Exception("Eroare la generarea PDF-ului: " . $e->getMessage());
        }
    }

    public function savePdf($templateName, $data = [], $fileName = 'document.pdf') {
        try {
            $html = $this->renderTemplate($templateName, $data);
            $dompdf = $this->buildDompdf($html);

            $pdfContent = $dompdf->output();

            $storageDir = realpath(__DIR__ . '/../../storage');

            if(!$storageDir){
                $storageDir = __DIR__ . '/../../storage';
                mkdir($storageDir, 0777,true);
            }

            $fullPath = rtrim($storageDir, '/') . '/' . $fileName;
            file_put_contents($fullPath, $pdfContent);

            return $fullPath;

            } catch (Exception $e) {
            throw new Exception("Eroare la salvarea PDF-ului: " . $e->getMessage());
        }
    }

    private function buildDompdf(string $html): Dompdf {
        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf;
    }

    public function savePdfToPath(string $templateName, array $data, string $fullPath): string {
        $html = $this->renderTemplate($templateName, $data);
        $dompdf = $this->buildDompdf($html);
        file_put_contents($fullPath, $dompdf->output());
        return $fullPath;
    }
    
}