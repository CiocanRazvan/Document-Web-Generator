<?php

// 1. Includem autoloader-ul de la Composer
require_once __DIR__ . '/../vendor/autoload.php';

// 2. Importăm serviciul nou creat
use Razvan\Api\Services\MockarooService;

// 3. Setăm header-ul JSON
header('Content-Type: application/json; charset=utf-8');

// 4. Generăm 3 rânduri de oameni realiști în format JSON și îi afișăm
echo MockarooService::generateJson(10);