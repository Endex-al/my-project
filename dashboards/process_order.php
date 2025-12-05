<?php
session_start();
require_once '../includes/db.php';

// 1. የደህንነት ማረጋገጫ
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== TRUE || $_SESSION['user_type'] !== 'trader') {
    header("location: ../login.html?error=unauthorized_order");
    exit;
}

$trader_id = $_SESSION['user_id'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 2. ዳታዎችን መቀበል
    $inventory_id = intval($_POST['inventory_id']);
    $order_quantity = floatval($_POST['order_quantity']);
    
    // 3. የምርቱን ዋጋ እና የሚገኝ ብዛት ከዳታቤዝ ማረጋገጥ
    $sql_check = "SELECT quantity_kg, unit_price_birr_per_kg, farmer_id FROM farmer_inventory WHERE id = ? AND status = 'Available'";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("i", $inventory_id);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();

    if ($result_check->num_rows == 0) {
        header("location: trader_dashboard.php?status=error&message=" . urlencode("ይቅርታ፣ ምርቱ አልተገኘም ወይም ተሽጧል።"));
        exit;
    }
    
    $inventory = $result_check->fetch_assoc();
    $available_qty = $inventory['quantity_kg'];
    $unit_price = $inventory['unit_price_birr_per_kg'];
    $farmer_id = $inventory['farmer_id'];
    $stmt_check->close();

    // 4. የብዛት ማረጋገጫ
    if ($order_quantity <= 0 || $order_quantity > $available_qty) {
        header("location: trader_dashboard.php?status=error&message=" . urlencode("የታዘዘው ብዛት የሚገኘውን አልፏል።"));
        exit;
    }
    
    $total_amount = $order_quantity * $unit_price;

    // 5. ወደ `transactions` ጠረጴዛ ማስገባት (ትዕዛዝ መስጠት)
    $sql_insert = "INSERT INTO transactions (inventory_id, buyer_id, quantity_ordered_kg, total_amount, payment_status, delivery_status) VALUES (?, ?, ?, ?, 'Pending', 'Pending')";
    
    $stmt_insert = $conn->prepare($sql_insert);
    $stmt_insert->bind_param("iidd", $inventory_id, $trader_id, $order_quantity, $total_amount);

    if ($stmt_insert->execute()) {
        
        // 6. ለገበሬው የማሳወቂያ መልዕክት መላክ (Notification)
        $notification_message = "አዲስ ትዕዛዝ አለዎት ከ " . $_SESSION['full_name'] . "። ብዛት: {$order_quantity} Kg, ጠቅላላ: " . number_format($total_amount, 2) . " ብር።";
        
        $sql_notify = "INSERT INTO notifications (user_id, type, message) VALUES (?, 'ORDER', ?)";
        $stmt_notify = $conn->prepare($sql_notify);
        $stmt_notify->bind_param("is", $farmer_id, $notification_message);
        $stmt_notify->execute();
        $stmt_notify->close();
        
       // 7. ስኬት! አሁን ወደ ክፍያ ምርጫ ገጽ መላክ
        $new_transaction_id = $conn->insert_id;
        $amount_url = $total_amount;
        
        $redirect_url = "payment_selection.php?transaction_id={$new_transaction_id}&amount={$amount_url}&redirect_to=trader_dashboard.php";
        header("location: {$redirect_url}");
        
    } else {
        // ስህተት ሲፈጠር
        header("location: trader_dashboard.php?status=error&message=" . urlencode("ትዕዛዝ ሲሰጥ ስህተት ተፈጥሯል: " . $conn->error));
    }

    $stmt_insert->close();
    $conn->close();

} else {
    header("location: trader_dashboard.php");
    exit;
}
?>