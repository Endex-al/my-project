<?php
// C:\xampp\htdocs\farmtrade\dashboards\process_product_entry.php

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../includes/db.php';
session_start();

if (!isset($_SESSION['loggedin']) || $_SESSION['user_type'] !== 'farmer' || $_SERVER["REQUEST_METHOD"] !== "POST") {
    header("location: ../login.html");
    exit;
}

$farmer_id = $_SESSION['user_id'];

// 1. መረጃዎችን መቀበል
$product_id = trim($_POST['product_id'] ?? '');
$new_product_name = trim($_POST['new_product_name'] ?? '');
$quantity_kg = (float)($_POST['quantity_kg'] ?? 0);
$unit_price_birr_per_kg = (float)($_POST['unit_price_birr_per_kg'] ?? 0);

$message = "";
$status = "error";
$photo_filename = NULL; 

// 2. የምርት ስም ማረጋገጥና ID ማግኘት
if ($product_id === 'new' && !empty($new_product_name)) {
    $sql_insert_new_product = "INSERT INTO products (name) VALUES (?)";
    if ($stmt_new = $conn->prepare($sql_insert_new_product)) {
        $stmt_new->bind_param("s", $new_product_name);
        if ($stmt_new->execute()) {
            $product_id = $conn->insert_id; 
            $stmt_new->close();
        } else {
            $message = "አዲስ ምርት ማስገባት አልተቻለም: " . $stmt_new->error;
            header("location: farmer_dashboard.php?status=error&message=" . urlencode($message));
            exit;
        }
    } else {
        $message = "የአዲስ ምርት Query መዘጋጀት አልተቻለም: " . $conn->error;
        header("location: farmer_dashboard.php?status=error&message=" . urlencode($message));
        exit;
    }
} elseif (empty($product_id) || $product_id === 'new') {
    $message = "እባክዎ የምርት አይነት ይምረጡ ወይም አዲስ ስም ያስገቡ።";
    header("location: farmer_dashboard.php?status=error&message=" . urlencode($message));
    exit;
}

// 3. የፎቶ ፋይል ማረጋገጫ እና መስቀል (Upload)
if (isset($_FILES['product_photo']) && $_FILES['product_photo']['error'] !== UPLOAD_ERR_NO_FILE) {
    
    if ($_FILES['product_photo']['error'] !== UPLOAD_ERR_OK) {
        $error_code = $_FILES['product_photo']['error'];
        $message = "የምርት ፎቶ ማስገባት አልተቻለም። Error Code: {$error_code}.";
        header("location: farmer_dashboard.php?status=error&message=" . urlencode($message));
        exit;
    }

    $upload_dir = '../uploads/'; 
    if (!is_dir($upload_dir)) {
        if (!mkdir($upload_dir, 0777, true)) {
            $message = "የ uploads ፎልደር መፍጠር አልተቻለም። የፋይል ፈቃድ (Permission) ያረጋግጡ።";
            header("location: farmer_dashboard.php?status=error&message=" . urlencode($message));
            exit;
        }
    }

    $file_ext = pathinfo($_FILES['product_photo']['name'], PATHINFO_EXTENSION);
    $photo_filename = uniqid('prod_', true) . '.' . $file_ext; // $photo_filename በቀጥታ ዋጋ ያገኛል
    $target_file = $upload_dir . $photo_filename;

    if (!move_uploaded_file($_FILES['product_photo']['tmp_name'], $target_file)) {
        $message = "ፎቶውን ወደ ሰርቨር መጫን አልተቻለም። የ`uploads` ፎልደር ፈቃድ ያረጋግጡ (0777).";
        header("location: farmer_dashboard.php?status=error&message=" . urlencode($message));
        exit;
    }
    
    // ፎቶው ከተሰቀለ በኋላ $photo_filename እዚህ ጋር ዋጋ ይይዛል።
} else {
    // ፎቶ ካልተመረጠ, ማስገባት ግዴታ ስለሆነ መልእክት ይሰጣል
    if ($_FILES['product_photo']['error'] === UPLOAD_ERR_NO_FILE) {
         $message = "እባክዎ የምርት ፎቶ ይምረጡ።";
         header("location: farmer_dashboard.php?status=error&message=" . urlencode($message));
         exit;
    }
}


// 4. ምርቱን ወደ farmer_inventory ማስገባት
$sql_insert_inventory = "
    INSERT INTO farmer_inventory 
        (farmer_id, product_id, quantity_kg, unit_price_birr_per_kg, product_photo_path, status) 
    VALUES (?, ?, ?, ?, ?, ?)
";

$status_value = "Available"; 

if ($stmt_inventory = $conn->prepare($sql_insert_inventory)) {
    // 🛑 ዋናው ለውጥ እዚህ ላይ ነው: ሁሉንም ወደ String ("ssssss") ቀይረናል
    $stmt_inventory->bind_param("ssssss", 
        $farmer_id, 
        $product_id, 
        $quantity_kg, 
        $unit_price_birr_per_kg, 
        $photo_filename, 
        $status_value 
    );
    
    if ($stmt_inventory->execute()) {
        $message = "ምርትዎ በተሳካ ሁኔታ ለሽያጭ ቀርቧል እና የፋይል ስሙ: " . htmlspecialchars($photo_filename) . " ወደ ዳታቤዝ ገብቷል።";
        $status = "success";
    } else {
        $message = "ምርቱን ማስገባት አልተቻለም: " . $stmt_inventory->error;
    }
    $stmt_inventory->close();
} else {
    $message = "የምርት ማስገቢያ Query መዘጋጀት አልተቻለም: " . $conn->error;
}

$conn->close();

header("location: farmer_dashboard.php?status={$status}&message=" . urlencode($message));
exit;
?>