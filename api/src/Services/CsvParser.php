<?php

namespace Dog\Services;
use Exception;

class CsvParser {
    public static function parse(string $filePath, string $delimiter = ','): array {
        if (!file_exists($filePath) || !is_readable($filePath)) {
            throw new Exception("File not found or not readable: " . $filePath);
        }

        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            throw new Exception("Failed to open file: " . $filePath);
        }

        $data = [];
        $headers = null;

        while (($row = fgetcsv($handle, 1000, $delimiter)) !== false) {
            if(empty($row) || (count($row) === 1 && $row[0] === null)) {
                continue;
            }

           $row = array_map(function($val) {
                if (!mb_check_encoding($val, 'UTF-8')) {
                    return mb_convert_encoding($val, 'UTF-8', 'Windows-1252');
                }
                return $val;
            }, $row);

            if (!$headers) {
                $headers = array_map('trim', $row);
                continue;
            }

            if(count($headers) === count($row)){
                $combinedRow = array_combine($headers, $row);

                $data[] = array_map('trim', $combinedRow);
            }
        }

        fclose($handle);
        return $data;
    }

    public static function parseToJson(string $filePath, string $delimiter = ','): string {
        $data = self::parse($filePath, $delimiter);
        return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    public static function parseGrouped(string $filePath, string $delimiter = ','): array
    {
        $rows = self::parse($filePath, $delimiter);
        if (empty($rows)) return [];

        $headers = array_keys($rows[0]);

        $prefixes = [];
        foreach ($headers as $h) {
            if (str_contains($h, '.')) {
                $prefix = substr($h, 0, strpos($h, '.'));
                $prefixes[$prefix] = true;
            }
        }

        $itemFields   = [];  
        $scalarFields = []; 

        foreach ($headers as $h) {
            if (str_contains($h, '.')) {
                $prefix = substr($h, 0, strpos($h, '.'));
                $itemFields[$prefix][] = $h;
            } else {
                if (!isset($prefixes[$h])) {
                    $scalarFields[] = $h;
                }
            }
        }

        if (empty($itemFields)) return $rows;

        $groups = [];
        foreach ($rows as $row) {
            $groupId = implode('__', array_map(fn($k) => $row[$k] ?? '', $scalarFields));

            if (!isset($groups[$groupId])) {
                $groups[$groupId] = array_intersect_key($row, array_flip($scalarFields));
                foreach (array_keys($itemFields) as $arrayName) {
                    $groups[$groupId][$arrayName] = [];
                }
            }

            foreach ($itemFields as $arrayName => $fields) {
                $item = [];
                foreach ($fields as $field) {
                    $shortKey = substr($field, strpos($field, '.') + 1);
                    $item[$shortKey] = $row[$field] ?? '';
                }
                if (!empty(array_filter($item, fn($v) => $v !== ''))) {
                    $groups[$groupId][$arrayName][] = $item;
                }
            }
        }

        return array_values($groups);
    }

}