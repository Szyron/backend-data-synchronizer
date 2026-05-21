<?php

    require_once 'config.php';


//EUR/HUF árfolyam lekérése a DB-ből
$sqlRate = "SELECT rate_to_huf FROM currency_rates WHERE currency_code = 'EUR'";
$stmtRate = $pdo->query($sqlRate);
$eurRate = $stmtRate->fetchColumn();

echo "Aktuális EUR árfolyama az adatbázisban:" . $eurRate . "Ft<br>\n";

$sqlProducts = "SELECT * FROM product";
$stmtProducts = $pdo->query($sqlProducts);
$allProducts = $stmtProducts->fetchAll();

$totalProducts = count($allProducts);

for($i=0; $i < $totalProducts; $i++) {
    $currentProduct = $allProducts[$i];

    $hufPrice = $currentProduct['price_eur']*$eurRate;
    $roundedHufPrice = round($hufPrice);
    // Kiírás a képernyőre
    echo "Termék: " . $currentProduct['name'] . 
         " | Alapár: " . $currentProduct['price_eur'] . " EUR" .
         " | ** Aktuális eladási ár: " . $roundedHufPrice . " HUF **<br>";
}


