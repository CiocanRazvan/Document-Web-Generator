<?php

namespace Dog\Services;
use Exception;

class JsonParser {

    public static function parse(string $filePath): array {
        if (!file_exists($filePath) || !is_readable($filePath)) {
            throw new Exception("Fisierul nu exista sau nu poate fi citit: " . $filePath);
        }

        $raw = file_get_contents($filePath);
        if ($raw === false) {
            throw new Exception("Nu s-a putut citi fisierul.");
        }

        $raw = ltrim($raw, "\xEF\xBB\xBF");

        $data = json_decode($raw, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("JSON invalid: " . json_last_error_msg());
        }

        if (!is_array($data)) {
            throw new Exception("JSON-ul trebuie sa fie un array de obiecte. Ex: [{...}, {...}]");
        }

        if (!empty($data) && !is_array($data[0])) {
            $data = array_map(fn($val) => ['value' => $val], $data);
        }

        return array_map(function (array $row) {
            $normalized = [];
            foreach ($row as $key => $val) {
                $key = trim((string) $key);
                if (is_array($val)) {
                    $normalized[$key] = $val;
                } else {
                    $strVal = (string) $val;
                    if (!mb_check_encoding($strVal, 'UTF-8')) {
                        $strVal = mb_convert_encoding($strVal, 'UTF-8', 'Windows-1252');
                    }
                    $normalized[$key] = trim($strVal);
                }
            }
            return $normalized;
        }, $data);
    }

    public static function parseGrouped(string $filePath): array {
        $rows = self::parse($filePath);
        if (empty($rows)) return [];

        $firstRow = $rows[0];
        $hasNested = false;
        foreach ($firstRow as $val) {
            if (is_array($val)) {
                $hasNested = true;
                break;
            }
        }

        if ($hasNested) {
            return $rows;
        }

        $headers = array_keys($firstRow);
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