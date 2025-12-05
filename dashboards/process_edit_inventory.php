<?php
// C:\xampp\htdocs\farmtrade\dashboards\process_edit_inventory.php

require_once '../includes/db.php';
session_start();

// የደህንነት ማረጋገጫ: ገበሬው መሆኑንና መግባቱን ያረጋግጡ
if (!isset($_SESSION['loggedin']) || $_SESSION['user_type'] !== 'farmer' || $_SERVER["REQUEST_METHOD"] !== "POST") {
    header("location: ../login.html");
    exit;
}

$farmer_id = $_SESSION['user_id'];

// 1. ከ POST የመጣውን መረጃ መቀበል
$inventory_id = isset($_POST['inventory_id']) ? (int)$_POST['inventory_id'] : 0;
$quantity_kg = isset($_POST['quantity_kg']) ? (float)$_POST['quantity_kg'] : 0;
$unit_price_birr_per_kg = isset($_POST['unit_price_birr_per_kg']) ? (float)$_POST['unit_price_birr_per_kg'] : 0;

$message = "ለውጦችን ማዘመን አልተቻለም።";
$status = "error";

if ($inventory_id > 0 && $quantity_kg > 0 && $unit_price_birr_per_kg > 0) {
    // 2. በዳታቤዝ ላይ ማዘመን (UPDATE)
    // 💡 ማሳሰቢያ: ገበሬው የራሱን እቃ ብቻ እንዲያስተካክል farmer_idን ተጠቅመን WHERE እናደርጋለን።
    $sql = "
        UPDATE 
            farmer_inventory 
        SET 
            quantity_kg = ?, 
            unit_price_birr_per_kg = ?
        WHERE 
            id = ? AND farmer_id = ?
    ";
    
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("ddii", $quantity_kg, $unit_price_birr_per_kg, $inventory_id, $farmer_id);
        
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $message = "የምርት መረጃዎ በተሳካ ሁኔታ ዘምኗል።";
                $status = "success";
            } else {
                $message = "ምንም ለውጥ አልተደረገም። (ወይም እቃው የለም)።";
                $status = "success"; // ምንም ለውጥ ባይኖርም እንደ ስኬት መቁጠር
            }
        } else {
            $message = "የማዘመን ስህተት: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $message = "SQL Query መዘጋጀት አልተቻለም: " . $conn->error;
    }
} else {
    $message = "ትክክለኛ ያልሆነ ወይም ያልተሟላ መረጃ ቀርቧል።";
}

$conn->close();

// ወደ ዳሽቦርድ ይመልሱ
header("location: farmer_dashboard.php?status={$status}&message=" . urlencode($message));
exit;
?>