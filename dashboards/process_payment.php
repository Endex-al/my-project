<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== TRUE) {
    header("location: ../login.html");
    exit;
}

if (!isset($_GET['transaction_id']) || !isset($_GET['method']) || !isset($_GET['redirect_to'])) {
    header("location: ../login.html?error=payment_info_missing");
    exit;
}

$transaction_id = intval($_GET['transaction_id']);
$payment_method = htmlspecialchars($_GET['method']);
$redirect_page = htmlspecialchars($_GET['redirect_to']); 

// ከ Modal የመጡ ተጨማሪ መረጃዎች (ለቴሌብር/CBE Birr ብቻ)
$phone_number = isset($_GET['phone_number']) ? htmlspecialchars($_GET['phone_number']) : '';
$pin_code = isset($_GET['pin_code']) ? htmlspecialchars($_GET['pin_code']) : ''; // ይህ መረጃ ለሙከራ ብቻ እንጂ በ Production ላይ አይቀመጥም

// 1. የክፍያውን ሁኔታ መወሰን
$new_status = 'Pending'; 
$message = "ክፍያ በስርዓቱ እየተረጋገጠ ነው (ዘዴ: {$payment_method})።";

if ($payment_method == 'Cash') {
    // በጥሬ ገንዘብ ከሆነ
    $message = "ክፍያዎ በጥሬ ገንዘብ (Cash on Delivery) ሆኗል። ምርቱ ሲደርስ ክፍያ ይፈጸማል።";
} else {
    // ቴሌብር/CBE Birr ከሆነ
    // ⚠️እዚህ ጋር ትክክለኛው የክፍያ API ጥሪ ይካሄድ ነበር።
    if (empty($phone_number) || empty($pin_code)) {
         $error_message = urlencode("የስልክ ቁጥር እና የይለፍ ቃል የግድ መግባት አለበት።");
         // ወደ ክፍያ መምረጫ ገጽ ይመልስ
         $amount_query = urlencode($_GET['amount']); 
         header("location: payment_selection.php?transaction_id={$transaction_id}&amount={$amount_query}&redirect_to={$redirect_page}&status=error&message={$error_message}");
         exit;
    }
    
    // በሙከራ ስርዓት ውስጥ ክፍያውን ወዲያውኑ ወደ Processing እናደርገዋለን
    $new_status = 'Processing';
    $message = "ክፍያዎ በ{$payment_method} ተፈጽሟል። ትዕዛዝዎ ወደ ማረጋገጫ ተልኳል።";
}

// 2. የ `transactions` ጠረጴዛን ማሻሻል
// የpayment_method አምድ በዳታቤዝ ላይ መጨመሩን እናረጋግጣለን (ከቀደመው ምላሽ የተገኘ)
$sql_update = "UPDATE transactions SET payment_status = ?, payment_method = ? WHERE id = ?";
$stmt_update = $conn->prepare($sql_update);
$stmt_update->bind_param("ssi", $new_status, $payment_method, $transaction_id);

if ($stmt_update->execute()) {
    
    // 3. ወደ ተጠቃሚው ዳሽቦርድ መመለስ
    $final_message = urlencode("✅ እንኳን ደስ አለዎት! " . $message);
    header("location: {$redirect_page}?status=success&message={$final_message}");
    
} else {
    $error_message = urlencode("ክፍያ ሲያዝ ስህተት ተፈጠረ: " . $conn->error);
    header("location: {$redirect_page}?status=error&message={$error_message}");
}

$stmt_update->close();
$conn->close();
?>