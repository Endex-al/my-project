<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== TRUE || $_SESSION['user_type'] !== 'transporter') {
    header("location: ../login.html?error=unauthorized_access");
    exit;
}

$transporter_id = $_SESSION['user_id'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $transaction_id = intval($_POST['transaction_id']);
    $action = htmlspecialchars($_POST['action']);
    
    $update_sql = "";
    $success_message = "";
    $error_message = "";

    if ($action === 'pickup') {
        // ትራንስፖርተሩ ትዕዛዙን ተቀብሎ ወደ መድረሻ እያመራ ነው
        $update_sql = "UPDATE transactions SET delivery_status = 'In Transit', transporter_id = ? WHERE id = ? AND delivery_status = 'Pending'";
        $success_message = "ትዕዛዝ #{$transaction_id} ተቀባይነት አግኝቷል እና በመንገድ ላይ ነው።";
        $error_message = "ትዕዛዝ #{$transaction_id} ሲረከብ ስህተት ተፈጠረ።";
    
    } elseif ($action === 'deliver') {
        // ትራንስፖርተሩ ትዕዛዙን አድርሷል
        // delivery_statusን ወደ Delivered እና delivered_atን ወደ አሁን ሰዓት ያደርጋል
        $update_sql = "UPDATE transactions SET delivery_status = 'Delivered', delivered_at = NOW() WHERE id = ? AND delivery_status = 'In Transit' AND transporter_id = ?";
        $success_message = "ትዕዛዝ #{$transaction_id} በተሳካ ሁኔታ ደርሷል።";
        $error_message = "ትዕዛዝ #{$transaction_id} ሲያደርስ ስህተት ተፈጠረ።";
    }

    if (!empty($update_sql)) {
        $stmt = $conn->prepare($update_sql);
        
        if ($action === 'pickup') {
            $stmt->bind_param("ii", $transporter_id, $transaction_id);
        } elseif ($action === 'deliver') {
            // Deliver ሲሆን: $update_sql ውስጥ 'id = ?' እና 'transporter_id = ?' ስላለ
            $stmt->bind_param("ii", $transaction_id, $transporter_id);
        }
        
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                // ሻጩ እና ገዢው ስለ ሁኔታ ለውጡ እንዲያውቁ ማሳወቂያ መላክ (Notification)
                // ... (በኋላ ላይ ማሳወቂያዎችን እንጨምራለን)
                
                header("location: transporter_dashboard.php?status=success&message=" . urlencode($success_message));
                exit;
            } else {
                $error_message = "ትዕዛዙን ማሻሻል አልተቻለም (ትዕዛዙ ተቀባይነት አግኝቶ ሊሆን ይችላል ወይም ሁኔታው ትክክል አይደለም)።";
                header("location: transporter_dashboard.php?status=error&message=" . urlencode($error_message));
                exit;
            }
        } else {
            header("location: transporter_dashboard.php?status=error&message=" . urlencode($error_message . " የዳታቤዝ ስህተት: " . $conn->error));
            exit;
        }
    } else {
        header("location: transporter_dashboard.php?status=error&message=" . urlencode("ያልታወቀ የትራንስፖርት እርምጃ።"));
        exit;
    }

} else {
    header("location: transporter_dashboard.php");
    exit;
}
?>