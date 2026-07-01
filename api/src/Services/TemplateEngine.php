<?php

namespace Dog\Services;
use Exception;
use PDO;

class TemplateEngine{

    private PDO $pdo;
    private array $collectedHeaders = [];

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function render(int $templateId, array $data=[]): string{
        $source = $this->loadTemplate($templateId);
        return $this->process($source,$data);
    }

    public function renderByName(string $name, array $data =[]):string{
        $source = $this->loadTemplateByName($name);
        return $this->process($source,$data);
    }

    public function renderString(string $source, array $data=[]): string{
        return $this -> process($source, $data);
    }

    public function extractHeaders(string $source):array
    {
        $this->collectedHeaders = [];
        $source = $this->stripComments($source);
        $source = $this->processLoops($source, []);
        $source = $this->processConditionals($source, []);
        $this->processExpressions($source, []);

        $reserved = ['loop_index','true','false','null'];
        foreach($reserved as $r){
            unset($this->collectedHeaders[$r]);
        }

        return array_values($this->collectedHeaders);
    }

    private function loadTemplate(int $id): string{
        $stmt = $this->pdo->prepare('SELECT content FROM templates WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if(!$row){
            throw new Exception("Template with ID $id not found.");
        }

        return $row['content'];
    }

    private function loadTemplateByName(string $name):string{
        $stmt = $this->pdo->prepare('SELECT content FROM templates WHERE name = :name');
        $stmt->execute([':name' => $name]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if(!$row){
            throw new Exception("Template with name $name not found!");
        }
        return $row['content'];
    }

    private function process(string $source, array $data): string{
        $source = $this->stripComments($source);
        $source = $this->processLoops($source, $data);
        $source = $this->processConditionals($source, $data);
        $source = $this->processExpressions($source, $data);
        return $source;
    }

    private function stripComments(string $source): string{

        $result = '';
        $remaining = $source;

        while(true){
            $start = strpos($remaining, '{#');
            if($start === false){
                $result .= $remaining;
                break;
            }

            $end = strpos($remaining, '#}', $start + 2);
            if($end === false){
                $result .= $remaining;
                break;
            }

            $result .= substr($remaining, 0, $start);
            $remaining = substr($remaining, $end + 2);
        }
        return $result;
    }

    private function processLoops(string $source, array $data): string {

        $result = '';
        $remaining = $source;
        $loopItemVars = [];

        while(true){

            $forStart = strpos($remaining, '{%');
            if($forStart === false){
                $result .= $remaining;
                break;
            }

            $forEnd = strpos($remaining, '%}', $forStart + 2);
            if($forEnd === false){
                $result .= $remaining;
                break;
            }

            $tagContent = trim(substr($remaining, $forStart + 2, $forEnd - $forStart - 2));

            if(!str_starts_with($tagContent, 'for ')){
                $result .= substr($remaining, 0, $forEnd + 2);
                $remaining = substr($remaining, $forEnd + 2);
                continue;
            }

            $result .= substr($remaining, 0, $forStart);
            $parts = explode(' ', $tagContent);
            $itemVar = $parts[1] ?? '';
            $arrayVar = $parts[3] ?? '';

            if($arrayVar !== ''){
                $this->collectedHeaders[$arrayVar] = $arrayVar;
            }

            if($itemVar !== ''){
                $loopItemVars[$itemVar] = true;
            }

            $bodyStart = $forEnd + 2;
            $bodyEnd = $this->findMatchingEnd($remaining, $bodyStart, 'for', 'endfor');

            if($bodyEnd === false){
                $result .= substr($remaining, $bodyStart);
                $remaining = '';
                break;
            }

            $body = substr($remaining, $bodyStart, $bodyEnd['bodyEnd'] - $bodyStart);
            $list = $data[$arrayVar] ?? [];

            if(is_array($list) && !empty($list)){
                foreach($list as $index => $item){
                    $loopData = is_array($item)
                        ? array_merge($data, [$itemVar => $item], $item, ['loop_index' => $index + 1])
                        : array_merge($data, [$itemVar => $item], ['loop_index' => $index + 1]);

                    $headersBefore = $this->collectedHeaders;
                    $result .= $this->process($body, $loopData);

                    if($index === array_key_first($list)){
                        $newKeys = array_diff_key($this->collectedHeaders, $headersBefore);
                        foreach($newKeys as $k => $_){
                            unset($this->collectedHeaders[$k]);
                            if($k === 'loop_index'){
                                continue;
                            }
                            $prefixed = $arrayVar . '.' . $k;
                            $this->collectedHeaders[$prefixed] = $prefixed;
                        }
                    }
                }
            } else {
                $headersBefore = $this->collectedHeaders;
                $this->process($body, $data);
                $newKeys = array_diff_key($this->collectedHeaders, $headersBefore);
                foreach($newKeys as $k => $_){
                    unset($this->collectedHeaders[$k]);
                    if($k === 'loop_index'){
                        continue;
                    }
                    $prefixed = $arrayVar . '.' . $k;
                    $this->collectedHeaders[$prefixed] = $prefixed;
                }
            }

            $remaining = substr($remaining, $bodyEnd['tagEnd']);
        }

        foreach($loopItemVars as $localVar => $_){
            foreach(array_keys($this->collectedHeaders) as $key){
                if($key === $localVar || str_starts_with($key, $localVar . '.')){
                    unset($this->collectedHeaders[$key]);
                }
            }
        }

        return $result;
    }

    private function processConditionals(string $source, array $data): string{
        $maxPasses = 10;
        for($pass = 0; $pass < $maxPasses; $pass++){
            if(strpos($source, '{% if ') === false && strpos($source, '{%if ') === false){
                break;
            }
            $source = $this->processOnePassConditionals($source, $data);
        }
        return $source;
    }

    private function processOnePassConditionals(string $source, array $data): string{
        $result = '';
        $remaining = $source;

        while(true){
            $ifStart = strpos($remaining, '{%');
            if($ifStart === false){
                $result .= $remaining;
                break;
            }

            $ifEnd = strpos($remaining, '%}', $ifStart + 2);
            if($ifEnd === false){
                $result .= $remaining;
                break;
            }

            $tagContent = trim(substr($remaining, $ifStart + 2, $ifEnd - $ifStart - 2));

            if(!str_starts_with($tagContent, 'if ')){
                $result .= substr($remaining, 0, $ifEnd + 2);
                $remaining = substr($remaining, $ifEnd + 2);
                continue;
            }

            $result .= substr($remaining, 0, $ifStart);
            $condition = trim(substr($tagContent, 3));

            $this->collectedHeadersFromCondition($condition);

            $bodyStart = $ifEnd + 2;
            $bodyEnd = $this->findMatchingEnd($remaining, $bodyStart,'if','endif');

            if($bodyEnd === false){
                $result .= substr($remaining, $bodyStart);
                $remaining = '';
                break;
            }

            $fullBody = substr($remaining, $bodyStart, $bodyEnd['bodyEnd'] - $bodyStart);
            [$ifBody, $elseBody] = $this->splitIfElse($fullBody);
            $branch = $this->evaluateCondition($condition, $data) ? $ifBody : $elseBody;
            $result .= $this->process($branch, $data);
            $remaining = substr($remaining, $bodyEnd['tagEnd']);
        }
        return $result;
    }

    private function collectedHeadersFromCondition(string $condition): void{
        foreach(['==','!=','>=','<=','>','<'] as $operator){

            $pos = strpos($condition, $operator);
            if($pos === false){
                continue;
            }

            $varName = trim(substr($condition,0,$pos));
            if($varName !== ''){
                $this->collectedHeaders[$varName] = $varName;
            }
            return;
        }

        $varName = trim($condition);
        if($varName !== ''){
            $this->collectedHeaders[$varName] = $varName;
        }
    }

    private function splitIfElse(string $body): array{

        $depth = 0;
        $remaining = $body;
        $offset = 0;
        $length = strlen($body);

        while($offset < $length){
            $tagStart = strpos($remaining, '{%', $offset);
            if($tagStart === false){
                break;
            }

            $tagEnd = strpos($remaining, '%}', $tagStart + 2);
            if($tagEnd === false){
                break;
            }

            $tagContent = trim(substr($remaining, $tagStart + 2, $tagEnd - $tagStart - 2));
            if(str_starts_with($tagContent, 'if ') || $tagContent === 'if'){
                $depth++;
            } elseif(str_starts_with($tagContent, 'endif') || $tagContent === 'endif'){
                $depth--;
            } elseif(str_starts_with($tagContent, 'else') && $tagContent === 'else' && $depth === 0){
                return [substr($body, 0, $tagStart), substr($body, $tagEnd + 2)];
            }
            $offset = $tagEnd + 2;
        }
        return [$body, ''];
    }

    private function findMatchingEnd(string $source, int $startPos, string $startTag, string $endTag): array|false{

        $depth = 1;
        $offset = $startPos;
        $len = strlen($source);

        while($offset < $len){
            $tagStart = strpos($source, '{%', $offset);
            if($tagStart === false){
                break;
            }

            $tagEnd = strpos($source, '%}', $tagStart + 2);
            if($tagEnd === false){
                break;
            }

            $tagContent = trim(substr($source, $tagStart + 2, $tagEnd - $tagStart - 2));
            if(str_starts_with($tagContent, $startTag . ' ') || $tagContent === $startTag){
                $depth++;
            } elseif(str_starts_with($tagContent, $endTag) || $tagContent === $endTag){
                $depth--;
                if($depth === 0){
                    return ['bodyEnd' => $tagStart, 'tagEnd' => $tagEnd + 2];
                }
            }
            $offset = $tagEnd + 2;
        }
        return false;
    }

    private function evaluateCondition(string $condition, array $data): bool{

        foreach (['==','!=','>=','<=','>','<'] as $operator) {

            $pos = strpos($condition, $operator);
            if($pos === false){
                continue;
            }

            $varName = trim(substr($condition, 0, $pos));
            $rawValue = trim(substr($condition, $pos + strlen($operator)));
            $leftValue = $this->resolvePath($varName, $data);
            $rightValue = $this->parseScalar($rawValue, $data);

            return match($operator){
                '==' => $leftValue == $rightValue,
                '!=' => $leftValue != $rightValue,
                '>=' => $leftValue >= $rightValue,
                '<=' => $leftValue <= $rightValue,
                '>' => $leftValue > $rightValue,
                '<' => $leftValue < $rightValue,
                default => false
            };
        }
        return (bool) ($data[trim($condition)] ?? null);
    }

    private function parseScalar(string $value, array $data): mixed{
        if(str_starts_with($value, '"') && str_ends_with($value, '"') || str_starts_with($value, "'") && str_ends_with($value, "'")){
            return substr($value, 1, strlen($value) - 2);
        }

        if(is_numeric($value)){
            return $value + 0;
        }

        return $data[$value] ?? null;
    }

    private function processExpressions(string $source, array $data): string{
        $result = '';
        $remaining = $source;

        while(true){
            $start = strpos($remaining, '{{');
            if($start === false){
                $result .= $remaining;
                break;
            }

            $end = strpos($remaining, '}}', $start + 2);
            if($end === false){
                $result .= $remaining;
                break;
            }

            $result .= substr($remaining, 0, $start);
            $expr = trim(substr($remaining, $start + 2, $end - $start - 2));

            $parenPos = strpos($expr, '(');
            if($parenPos !== false && $parenPos > 0){
                $funcName = substr($expr, 0, $parenPos);

                if($this->isIdentifier($funcName)){
                    $rawArgs = substr($expr, $parenPos+1, strrpos($expr,')') - $parenPos - 1);
                    $this->collectedHeadersFromArgs($rawArgs);

                    $result .= (string) $this->evaluateFunction($expr, $data);
                    $remaining = substr($remaining, $end + 2);
                    continue;
                } 
            }

            if(str_contains($expr, '|')){

                $varPart = trim(substr($expr, 0, strpos($expr,'|')));
                if($varPart !== ''){
                    $this->collectedHeaders[$varPart] = $varPart;
                }

                $result .= $this->applyFilter($expr, $data);
                $remaining = substr($remaining, $end + 2);
                continue;
            }

            if($expr !== ''){
                $this->collectedHeaders[$expr] = $expr;
            }

            $result .= (string) ($this->resolvePath($expr, $data) ?? '');
            $remaining = substr($remaining, $end + 2);
        }
        return $result;
    }

    private function collectedHeadersFromArgs(string $rawArgs):void
    {
        $inQuote = false;
        $quoteChar = '';
        $current = '';
        $len = strlen($rawArgs);

        for($i = 0; $i < $len; $i++){
            $char = $rawArgs[$i];
            if($inQuote){
                if($char === $quoteChar){
                    $inQuote = false;
                }
                $current .=$char;
            }
            elseif($char === '"' || $char === "'"){
                $inQuote = true;
                $quoteChar = $char;
                $current .= $char;
            }
            elseif($char === ','){
                $this->collectedHeadersFromArg(trim($current));
                $current = '';
            }
            else{
                $current .= $char;
            }
        }
        if(trim($current) !== ''){
            $this->collectedHeadersFromArg(trim($current));
        }
    }

    private function collectedHeadersFromArg(string $arg):void{

        if((str_starts_with($arg,'"') && str_ends_with($arg, '"')) || (str_starts_with($arg,"'") && str_ends_with($arg,"'")) || is_numeric($arg) || $arg === ''){
            return;
        }

        $this->collectedHeaders[$arg] = $arg;
    }

    private function isIdentifier(string $str): bool{
        $str = trim($str);
        if($str === ''){
            return false;
        }

        $len = strlen($str);

        for($i = 0; $i < $len; $i++){
            $char = $str[$i];
            if(($char >= 'a' && $char <= 'z') || ($char >= 'A' && $char <= 'Z') || ($i > 0 && $char >= '0' && $char <= '9') || $char === '_' ){
                continue;
            }
            return false;
        }
        return true;
    }
    
    private function evaluateFunction(string $expr, array $data): mixed
    {
        $parenOpen = strpos($expr, '(');
        if ($parenOpen === false) {
            return '';
        }

        $parenClose = strrpos($expr, ')');
        if ($parenClose === false || $parenClose < $parenOpen) {
            return '';
        }

        $funcName = strtolower(trim(substr($expr, 0, $parenOpen)));
        $rawArgs = substr($expr, $parenOpen + 1, $parenClose - $parenOpen - 1);
        $args = $this->parseArgs($rawArgs, $data);


        return match($funcName){
            'date'    => $this->fnDate($args[0] ?? 'Y-m-d'),
            'time'    => $this->fnTime(),
            'upper'   => $this->fnUpper($args[0] ?? ''),
            'lower'   => $this->fnLower($args[0] ?? ''),
            'rand'    => $this->fnRand($args[0] ?? 0, $args[1] ?? 100),
            'fake'    => $this->fnFake($args[0] ?? 'word'),
            'nr2text' => $this->fnNr2text($args[0] ?? 0),
            'ucfirst' => ucfirst(strtolower((string) ($args[0] ?? ''))),
            'trim'    => trim((string) ($args[0] ?? '')),
            'len'     => mb_strlen((string) ($args[0] ?? '')),
            default   => "[funcție necunoscută: {$funcName}]",
        };  
    } 
    
    private function parseArgs(string $rawArgs, array $data): array{
        
        $rawArgs = trim($rawArgs);
        if ($rawArgs === '') {
            return [];
        }
 
        $parts  = [];
        $current = '';
        $inQuote = false;
        $quoteChar = '';
        $len = strlen($rawArgs);
 
        for ($i = 0; $i < $len; $i++) {
            $ch = $rawArgs[$i];
 
            if ($inQuote) {
                if ($ch === $quoteChar) {
                    $inQuote = false;
                }
                $current .= $ch;
            } elseif ($ch === '"' || $ch === "'") {
                $inQuote   = true;
                $quoteChar = $ch;
                $current  .= $ch;
            } elseif ($ch === ',') {
                $parts[]  = trim($current);
                $current  = '';
            } else {
                $current .= $ch;
            }
        }
 
        if ($current !== '') {
            $parts[] = trim($current);
        }
 
        $args = [];
        foreach ($parts as $part) {
            $part = trim($part);
 
            if ((str_starts_with($part, '"') && str_ends_with($part, '"')) || (str_starts_with($part, "'") && str_ends_with($part, "'"))) {
                $args[] = substr($part, 1, strlen($part) - 2); 
            } else {
                $args[] = $this->resolvePath($part, $data) ?? $part;
            }
        }
 
        return $args;
    }

    private function fnDate(string $format  = 'Y-m-d'): string{
        return date($format);
    }

    private function fnTime(): string{
        return date('H:i:s');
    }

    private function fnUpper(string $str): string{
        return mb_strtoupper($str);
    }

    private function fnLower(string $str): string{
        return mb_strtolower($str);
    }

    private function fnRand(int $min = 0, int $max = 100): int{
        return random_int((int) $min, (int) $max);
    }

    private function fnFake(string $type): string{
        $row = \Dog\Services\MockarooService::generateData(1)[0];

        return match(strtolower($type)){
            'first_name'=> $row['first_name'],
            'last_name'=> $row['last_name'],
            'email'=> $row['email'],
            'cnp'=> $row['cnp'],
            'adress'=> $row['adress'],
            'profession'=> $row['profession'],
            'salary'=> $row['salary'],
            'phone'=> $row['phone'],
            'iban'=> $row['iban'],
            'price' => $row['price'],
            'company' => $row['company'],
            'word'=> $row['word'],
            'sentence'=> $row['sentence'],
            default=> '[tip fake necunoscut]'
        };
    }

    private function fnNr2text(int $number): string{
        $f = new \NumberFormatter("ro", \NumberFormatter::SPELLOUT);
        return $f->format($number);
    }

    private function applyFilter(string $expr, array $data): string
    {
        $pipePos = strpos($expr, '|');
        $varPart = trim(substr($expr, 0, $pipePos));
        $filtersPart = strtolower(trim(substr($expr, $pipePos + 1)));

        $value = (string) ($this->resolvePath($varPart, $data) ?? '');

        return match($filtersPart){
            'upper' => $this->fnUpper($value),
            'lower' => $this->fnLower($value),
            'ucfirst' => ucfirst(strtolower($value)),
            'trim' => trim($value),
            'nl2br'=>nl2br(htmlspecialchars($value)),
            'escape',
            'e'=>htmlspecialchars($value,ENT_QUOTES),
            'raw'=>$value,
            'nr2text'=>$this->fnNr2text((int)$value),
            default => "[filtru necunoscut: {$filtersPart}]"
        };
    }

    private function resolvePath(string $path, array $data):mixed
    {
        $keys = explode('.', $path);
        $current = $data;

        foreach($keys as $key){
            if(is_array($current) && array_key_exists($key, $current)){
                $current = $current[$key];
            } elseif(is_object($current) && property_exists($current, $key)){
                $current = $current->$key;
            } else {
                return null;
            }
        }
        return $current;
    }

}