<?php

// 1. Includem autoloader-ul de la Composer (el știe unde se află clasa CsvParser datorită PSR-4)
require_once __DIR__ . '/../vendor/autoload.php';

use Razvan\Api\Services\CsvParser;

// 3. Setăm header-ul de tip JSON ca browserul să ne afișeze rezultatul frumos ordonat
header('Content-Type: application/json; charset=utf-8');

try {
    // Calea către fișierul CSV creat la Pasul 1
    $caleFisier = __DIR__ . '/../uploads/test.csv';
    
    // Apelăm metoda de testare care scoate direct JSON
    $rezultatJson = CsvParser::parseToJson($caleFisier);
    
    // Afișăm rezultatul în browser
    echo $rezultatJson;

} catch (Exception $e) {
    // Dacă ceva a mers greșit (ex: fișierul nu există), afișăm eroarea
    echo json_encode([
        'status' => 'eroare',
        'mesaj' => $e->getMessage()
    ]);
}