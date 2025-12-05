<?php
session_start();
require_once '../includes/db.php';

// 1. የደህንነት ማረጋገጫ
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== TRUE || $_SESSION['user_type'] !== 'consumer') {
    header("location: ../login.html?error=unauthorized_order");
    exit;
}

$consumer_id = $_SESSION['user_id'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $retail_id = intval($_POST['retail_id']); // የችርቻሮ ምርት ID (ለጊዜው inventory_id)
    $order_quantity = floatval($_POST['order_quantity']);
    
    // 2. የምርቱን ዋጋ እና የሚገኝ ብዛት ከዳታቤዝ ማረጋገጥ
    // ለጊዜው ከ farmer_inventory እያመጣን ነው (በ1.15 በማባዛት)
    $sql_check = "SELECT quantity_kg, unit_price_birr_per_kg, farmer_id FROM farmer_inventory WHERE id = ? AND status = 'Available'";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("i", $retail_id);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();

    if ($result_check->num_rows == 0) {
        header("location: consumer_dashboard.php?status=error&message=" . urlencode("ይቅርታ፣ ምርቱ አልተገኘም ወይም ተሽጧል።"));
        exit;
    }
    
    $inventory = $result_check->fetch_assoc();
    $available_qty = $inventory['quantity_kg'];
    $unit_price = $inventory['unit_price_birr_per_kg'] * 1.15; // የችርቻሮ ዋጋ
    $seller_id = $inventory['farmer_id']; // ለጊዜው ገበሬው ሻጭ ነው

    // 3. የብዛት ማረጋገጫ
    if ($order_quantity <= 0 || $order_quantity > $available_qty) {
        header("location: consumer_dashboard.php?status=error&message=" . urlencode("የታዘዘው ብዛት የሚገኘውን አልፏል።"));
        exit;
    }
    
    $total_amount = $order_quantity * $unit_price;

    // 4. ወደ `transactions` ጠረጴዛ ማስገባት (Transaction)
    // ሸማችው ሲገዛም transaction ይጠቀማል፣ ግን buyer_idው የሸማችው ይሆናል።
    $sql_insert = "INSERT INTO transactions (inventory_id, buyer_id, quantity_ordered_kg, total_amount, payment_status, delivery_status) VALUES (?, ?, ?, ?, 'Pending', 'Pending')";
    
    $stmt_insert = $conn->prepare($sql_insert);
    $stmt_insert->bind_param("iidd", $retail_id, $consumer_id, $order_quantity, $total_amount);

    if ($stmt_insert->execute()) {
        
        // 5. ለሻጩ (ገበሬው) የማሳወቂያ መልዕክት መላክ
        $notification_message = "አዲስ የችርቻሮ ግዢ አለዎት ከ " . $_SESSION['full_name'] . "። ብዛት: {$order_quantity} Kg, ጠቅላላ: " . number_format($total_amount, 2) . " ብር።";
        
        $sql_notify = "INSERT INTO notifications (user_id, type, message) VALUES (?, 'RETAIL_SALE', ?)";
        $stmt_notify = $conn->prepare($sql_notify);
        $stmt_notify->bind_param("is", $seller_id, $notification_message);
        $stmt_notify->execute();
        $stmt_notify->close();
        
       // 6. ስኬት! አሁን ወደ ክፍያ ምርጫ ገጽ መላክ
        $new_transaction_id = $conn->insert_id;
        $amount_url = $total_amount;
        
        $redirect_url = "payment_selection.php?transaction_id={$new_transaction_id}&amount={$amount_url}&redirect_to=consumer_dashboard.php";
        header("location: {$redirect_url}");
        
    } else {
        header("location: consumer_dashboard.php?status=error&message=" . urlencode("ግዢ ሲፈጽም ስህተት ተፈጥሯል: " . $conn->error));
    }

    $stmt_insert->close();
    $conn->close();

} else {
    header("location: consumer_dashboard.php");
    exit;
}
?>