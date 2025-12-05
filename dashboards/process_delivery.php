<?php
// C:\xampp\htdocs\farmtrade\dashboards\process_delivery.php

require_once '../includes/db.php';
session_start();

// የደህንነት ማረጋገጫ: Transporter መሆኑን ማረጋገጥ
if (!isset($_SESSION['loggedin']) || $_SESSION['user_type'] !== 'transporter' || $_SERVER["REQUEST_METHOD"] !== "POST") {
    header("location: ../login.html");
    exit;
}

if (isset($_POST['transaction_id']) && isset($_POST['new_status'])) {
    $transaction_id = (int)$_POST['transaction_id'];
    $new_status = trim($_POST['new_status']);
    $transporter_id = $_SESSION['user_id'];
    $message = "";
    $status = "error";

    // 1. ሁኔታውን ወደ ዳታቤዝ ማዘመን (ለ CONSTRAINT ችግር WHERE id = ? ብቻ እንጠቀማለን)
    // 💡 ማሳሰቢያ: የ delivery_status ገደቡን ለመፍታት የነበረውን ቀላል Query እየተጠቀምን ነው።
    $sql_update = "UPDATE transactions SET delivery_status = ? WHERE id = ?";
    
    if ($stmt_update = $conn->prepare($sql_update)) {
        $stmt_update->bind_param("si", $new_status, $transaction_id);
        
        if ($stmt_update->execute()) {
            $stmt_update->close();

            // 2. የማሳወቂያ ተቀባዮችን ID ማግኘት (Farmer ID እና Buyer ID)
            $sql_get_users = "
                SELECT 
                    t.buyer_id, 
                    fi.farmer_id 
                FROM 
                    transactions t
                INNER JOIN 
                    farmer_inventory fi ON t.inventory_id = fi.id
                WHERE 
                    t.id = ?
            ";

            if ($stmt_get_users = $conn->prepare($sql_get_users)) {
                $stmt_get_users->bind_param("i", $transaction_id);
                $stmt_get_users->execute();
                $result_users = $stmt_get_users->get_result();
                
                if ($row = $result_users->fetch_assoc()) {
                    $buyer_id = $row['buyer_id'];
                    $farmer_id = $row['farmer_id'];
                    
                    // 3. የማሳወቂያ መልእክት መፍጠር
                    $notification_message = "የትዕዛዝ ቁጥር {$transaction_id} ሁኔታ ወደ '{$new_status}' ተቀይሯል።";
                    
                    // 4. የማሳወቂያ መልእክቶችን ማስገባት
                    $sql_notify = "INSERT INTO notifications (user_id, message) VALUES (?, ?)";
                    
                    if ($stmt_notify = $conn->prepare($sql_notify)) {
                        
                        // ለገዢው (Buyer) ማሳወቅ
                        $stmt_notify->bind_param("is", $buyer_id, $notification_message);
                        $stmt_notify->execute();
                        
                        // ለሻጩ/ገበሬው (Farmer) ማሳወቅ
                        $stmt_notify->bind_param("is", $farmer_id, $notification_message);
                        $stmt_notify->execute();
                        
                        $stmt_notify->close();
                    }
                    
                    $message = "የማድረስ ሁኔታ በተሳካ ሁኔታ ወደ '{$new_status}' ተቀይሯል፤ ማሳወቂያዎች ተልከዋል።";
                    $status = "success";
                    
                } else {
                    $message = "የገዢውንና የገበሬውን ID ማግኘት አልተቻለም።";
                }
                $stmt_get_users->close();

            } else {
                $message = "የተጠቃሚ ID መፈለጊያ Query መዘጋጀት አልተቻለም።";
            }
        } else {
            $message = "ሁኔታውን ማዘመን አልተቻለም። DB ስህተት: " . $stmt_update->error;
        }
    } else {
        $message = "SQL Query መዘጋጀት አልተቻለም: " . $conn->error;
    }
    
    $conn->close();
    header("location: transporter_dashboard.php?status={$status}&message=" . urlencode($message));
    exit;
} else {
    header("location: transporter_dashboard.php");
    exit;
}
?>