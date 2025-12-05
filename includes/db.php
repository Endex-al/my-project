<?php
// የዳታቤዝ ግንኙነት መረጃዎች
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root'); // እንደ XAMPP/WAMP ሊለያይ ይችላል
define('DB_PASSWORD', '');     // እንደ XAMPP/WAMP ሊለያይ ይችላል
define('DB_NAME', 'ethio_agri_trade');

// ግንኙነቱን መፍጠር
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// ግንኙነቱን መፈተሽ
if ($conn->connect_error) {
    die("ERROR: Could not connect to the database. " . $conn->connect_error);
}

// የቋንቋ ቅንብር (UTF-8)
$conn->set_charset("utf8mb4");
?>