<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// 1. Includem autoloader-ul global
require_once __DIR__ . '/../vendor/autoload.php';

use Razvan\Api\Services\PdfBuilder;

try {
    $pdfBuilder = new PdfBuilder();

    // Datele fictive din baza de date sau Mockaroo
    $dateTest = [
        'nume' => 'Munteanu Vlad',
        'salariu' => 9500, 
        'data_angajare' => '2026-05-15'
    ];

    // Apelăm metoda care generează fișierul binar PDF
    $pdfBuilder->downloadPdf('test_bonuri.twig', $dateTest, 'Adeverinta_Munteanu.pdf');

} catch (Exception $e) {
    echo "A apărut o eroare critică: " . $e->getMessage();
}