<?php
namespace Dog\Services;

use Exception;

class MockarooService {
    private static array $lastName = ['Popescu', 'Ionescu', 'Dumitrescu', 'Stan', 'Stoica', 'Acatrinei', 'Iorga', 'Ciobanu', 'Rusu', 'Munteanu', 'Ciocan', 'Țibuleac'];
    private static array $firstNameM = ['Andrei', 'Ionuț', 'Mihai', 'Alexandru', 'Ștefan', 'Cristian', 'Daniel', 'Marius', 'Gabriel', 'Vlad'];
    private static array $firstNameF = ['Elena', 'Maria', 'Andreea', 'Ioana', 'Mihaela', 'Alexandra', 'Raluca', 'Anca', 'Daniela', 'Georgiana'];
    private static array $emailDomain = ['gmail.com', 'yahoo.com', 'outlook.com', 'mail.ro'];
    private static array $cities = ['București', 'Iași', 'Cluj-Napoca', 'Timișoara', 'Constanța', 'Craiova', 'Brașov', 'Galați', 'Ploiești', 'Oradea'];
    private static array $streets = ['Primăverii', 'Marii Uniri', 'Eternitate', 'Florilor', 'Ștefan cel Mare', 'Independenței', 'Trandafirilor', 'Victoriei'];
    private static array $professions = ['Programator', 'Designer', 'Contabil', 'Manager', 'Inginer', 'Medic', 'Profesor', 'Avocat'];
    private static array $phonePrefixes = ['07', '03', '02','04','03'];
    private static array $ibanPrefixes = ['RNCB', 'BTRL', 'INGB', 'BREL', 'CECE', 'BPOS', 'ABNA'];
    private static array $companies = ['Tech Solutions', 'Creative Minds', 'Global Enterprises', 'Innovatech', 'Bright Future', 'NextGen Software', 'Dynamic Systems', 'Visionary Labs'];
    private static array $words = ['rapid', 'sigur', 'modern', 'eficient', 'dinamic','automatizat', 'inteligent', 'optimizat', 'flexibil', 'scalabil'];
    private static array $sentences = [
        'Oferim soluții rapide și eficiente pentru afacerea ta.',
        'Echipa noastră de experți este dedicată succesului tău.',
        'Inovație și tehnologie de ultimă generație pentru a-ți duce afacerea la următorul nivel.',
        'Partenerul tău de încredere în transformarea digitală.',
        'Soluții personalizate pentru nevoile unice ale afacerii tale.',
        'Ne angajăm să oferim servicii de calitate superioară și suport excelent.',
        'Colaborăm strâns cu clienții noștri pentru a asigura succesul fiecărui proiect.',
        'Te ajutăm să-ți optimizezi procesele și să-ți crești eficiența.',
        'Suntem aici pentru a-ți oferi cele mai bune soluții tehnologice.',
        'Transformăm ideile tale în realitate cu ajutorul tehnologiei de vârf.'
    ];

    public static function generateData(int $rowNumber): array {
        $rows = [];
        for($i = 0; $i < $rowNumber; $i++) {
            $gender = rand(0, 1) ? 'M' : 'F';
            $firstName = $gender === 'M' ? self::$firstNameM[array_rand(self::$firstNameM)] : self::$firstNameF[array_rand(self::$firstNameF)];
            $lastName = self::$lastName[array_rand(self::$lastName)];
            $email = strtolower(self::withoutDiacritics($firstName) . '.' . self::withoutDiacritics($lastName)) . $i . '@' . self::$emailDomain[array_rand(self::$emailDomain)];
            $city = self::$cities[array_rand(self::$cities)];
            $street = self::$streets[array_rand(self::$streets)];
            $profession = self::$professions[array_rand(self::$professions)];
            $streetNumber = rand(1, 100);
            $phone = self::$phonePrefixes[array_rand(self::$phonePrefixes)] . str_pad(rand(0, 99999999), 8, '0', STR_PAD_LEFT);
            $company = self::$companies[array_rand(self::$companies)];
            $word = self::$words[array_rand(self::$words)];
            $sentence = self::$sentences[array_rand(self::$sentences)];
            $price = rand(10,9999);

            $rows[] = [
                'id' => $i + 1,
                'last_name' => $lastName,
                'first_name' => $firstName,
                'cnp' => self::generateCNP($gender),
                'email' => $email,
                'adress' => "$city, Str. $street Nr. $streetNumber",
                'profession' => $profession,
                'salary' => rand(3500, 12000) . ' RON',
                'phone' => $phone,
                'iban' => self::generateIban(),
                'price'=>$price,
                'company' => $company,
                'word' => $word,
                'sentence' => $sentence
            ];
        }
        return $rows;
    }

    public static function generateJson(int $rowNumber = 10): string {
        $data = self::generateData($rowNumber);
        return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    private static function generateCNP(string $gender): string {
        $s = $gender === 'M' ? '5' : '6';
        $aa = str_pad(rand(50, 99), 2, '0', STR_PAD_LEFT);
        $ll = str_pad(rand(1, 12), 2, '0', STR_PAD_LEFT);
        $zz = str_pad(rand(1, 28), 2, '0', STR_PAD_LEFT);
        $jj = str_pad(rand(1, 40), 2, '0', STR_PAD_LEFT);
        $nnn = str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);

        $cnpWithoutControl = $s . $aa . $ll . $zz . $jj . $nnn;
        $controlDigit = [2, 7, 9, 1, 4, 6, 3, 5, 8, 2, 7, 9];
        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += (int)$cnpWithoutControl[$i] * $controlDigit[$i];
        }
        $rest = $sum % 11;
        $control = $rest == 10 ? 1 : $rest;
        return $cnpWithoutControl . $control;
    }

    private static function withoutDiacritics(string $str): string {
        $diacritics = ['ă', 'Ă', 'â', 'Â', 'ș', 'Ș', 'ț', 'Ț', 'î','Î'];
        $replacements = ['a', 'A', 'a', 'A', 's', 'S', 't', 'T', 'i', 'I'];
        return str_replace($diacritics, $replacements, $str);
    }

    private static function generateIban(): string {
        $countryCode = 'RO';
        $checkDigits = str_pad((string)rand(10, 99), 2, '0', STR_PAD_LEFT);
        $bankCode = self::$ibanPrefixes[array_rand(self::$ibanPrefixes)];
        $accountNumber = str_pad(rand(0, 9999999999999999), 16, '0', STR_PAD_LEFT);
        return $countryCode . $checkDigits . $bankCode . $accountNumber;
    }
}