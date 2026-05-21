<?php

//Hibakezlés --->
ini_set('display_errors', 1);
error_reporting(E_ALL);


//Adatbázis
$host = '127.0.0.1';
$db   = 'data_synchronizer';
$user = 'root';
$pass = 'yourpass';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

//DB kapcsolodás
try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    die("Adatbázis kapcsolódási hiba: " . $e->getMessage());
}

function fetchExchangeRates() {
    $apiUrl = "https://open.er-api.com/v6/latest/EUR"; // EUR alapú árfolyamok
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    
    $response = curl_exec($ch);
    
    if (curl_errno($ch)) {
        throw new Exception("API hiba: ".curl_key($ch));
    }
    
    curl_close($ch);
    
    $data = json_decode($response, true);
    if ($data['result'] !== 'success') {
        throw new Exception("Sikertelen API válasz.");
    }
    
    return $data['rates'];
}

try {
    echo "Szinkronizáció indítása...\n";
    $rates = fetchExchangeRates();
    
    if (isset($rates['HUF'])) {
        $hufRate = $rates['HUF'];
        
        $sql = "INSERT INTO currency_rates (currency_code, rate_to_huf) 
                VALUES ('EUR', :rate) 
                ON DUPLICATE KEY UPDATE rate_to_huf = :rate_update";
                
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'rate' => $hufRate,
            'rate_update' => $hufRate
        ]);
        
        echo "Sikeres frissítés! Aktuális EUR/HUF: " . $hufRate . "\n";
    }
} catch (Exception $e) {
    echo "Hiba történt a szinkronizáció során: " . $e->getMessage() . "\n";
}
