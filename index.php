<?php

//Hibakezlés --->
ini_set('display_errors', 1);
error_reporting(E_ALL);


//Adatbázis
$host = '127.0.0.1';
$db   = 'data_synchronizer';
$user = 'root';
$pass = 'yourpassword';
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

$baseCurrency = ['EUR', 'USD', 'GBP'];

function fetchExchangeRates($baseCurrency) {

    $apiUrl = "https://open.er-api.com/v6/latest/";
    
    
    foreach ($baseCurrency as $currency) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $apiUrl . $currency);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        
        $response = curl_exec($ch);
        
        if (curl_errno($ch)) {
            throw new Exception("API hiba: ".curl_error($ch));
        }
        
        $data = json_decode($response, true);
        if ($data['result'] !== 'success') {
            throw new Exception("Sikertelen API válasz.");
        }
        
        $rates[$currency] = $data['rates'];
        curl_close($ch);
    }
    
    return $rates;
}

try {
    echo "Szinkronizáció indítása...\n"."<br>\n";
    echo "Frissítve: ".date("Y-m-d H:i:s") . "<br>\n";
    $rates = fetchExchangeRates($baseCurrency);
    $sql = "INSERT INTO currency_rates (currency_code, rate_to_huf) 
            VALUES (:currency_code, :rate) 
            ON DUPLICATE KEY UPDATE rate_to_huf = :rate_update, updated_at = NOW()";
                
    $stmt = $pdo->prepare($sql);
    
    foreach ($rates as $currency => $rateData) {
        if (isset($rateData['HUF'])) {
            $hufRate = $rateData['HUF'];
        $stmt->execute([
            'currency_code' => $currency,
            'rate' => $hufRate,
            'rate_update' => $hufRate
        ]);
        echo "Sikeres frissítés! Aktuális " . $currency . "/HUF: " . $hufRate . "<br>\n";
        } else {
            echo "Nincs HUF árfolyam a " . $currency . " esetében.<br>\n";
        }
    }
} catch (Exception $e) {
    echo "Hiba történt a szinkronizáció során: " . $e->getMessage() . "<br>\n";
}