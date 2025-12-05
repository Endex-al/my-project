<?php
// C:\xampp\htdocs\farmtrade\dashboards\transporter_dashboard.php

require_once '../includes/db.php';
session_start();

// 1. የደህንነት ማረጋገጫ
if (!isset($_SESSION['loggedin']) || $_SESSION['user_type'] !== 'transporter') {
    header("location: ../login.html");
    exit;
}

$user_id = $_SESSION['user_id']; // የገባው ትራንስፖርተር ID
$full_name = $_SESSION['full_name'];
$user_type = $_SESSION['user_type'];

$user_id = $_SESSION['user_id']; // የገባው ትራንስፖርተር ID

// 🔑 SQL Query
$sql_deliveries = "
    SELECT 
        t.id AS transaction_id, 
        t.quantity_ordered_kg, 
        t.total_amount, 
        t.delivery_status, 
        t.payment_status, 
        p.name AS product_name, 
        u_buyer.full_name AS buyer_name, 
        u_buyer.phone_number AS buyer_phone 
    FROM 
        transactions t
    INNER JOIN 
        farmer_inventory fi ON t.inventory_id = fi.id 
    INNER JOIN
        products p ON fi.product_id = p.id 
    INNER JOIN
        users u_buyer ON t.buyer_id = u_buyer.id 
    WHERE 
        t.transporter_id = ? /* 🔑 ይህ ትእዛዝ አሁን በዳታቤዝ ላይ ቁጥር አለው */
    ORDER BY 
        t.transaction_date DESC 
";

// 3. የ SQL ዝግጅት እና አፈፃፀም
$result_deliveries = null; 
$error_message = null;

if ($conn->connect_error) {
    $error_message = "Database connection failed: " . $conn->connect_error;
} elseif ($stmt_deliveries = $conn->prepare($sql_deliveries)) {
    $stmt_deliveries->bind_param("i", $user_id);
    
    if ($stmt_deliveries->execute()) {
        $result_deliveries = $stmt_deliveries->get_result();
    } else {
        // የ SQL አፈፃፀም ስህተት ካለ ይነግረናል
        $error_message = "SQL Execution Error: " . $stmt_deliveries->error;
    }
    $stmt_deliveries->close();
} else {
    // የ SQL ዝግጅት ስህተት ካለ ይነግረናል
    $error_message = "SQL Preparation Error: " . $conn->error;
}
?>

<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ትራንስፖርተር ዳሽቦርድ | Ethio Agri-Trade</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* CSS styles (unchanged) */
        .dashboard-container { display: flex; min-height: 100vh; }
        .sidebar { width: 250px; background-color: #1a5276; color: white; padding-top: 20px; }
        .sidebar h2 { text-align: center; margin-bottom: 30px; color: #5dade2; }
        .sidebar ul { list-style: none; padding: 0; }
        .sidebar ul li a { display: block; padding: 15px 20px; color: white; text-decoration: none; border-left: 5px solid transparent; transition: all 0.3s ease; }
        .sidebar ul li a:hover, .sidebar ul li a.active { background-color: #21618c; border-left: 5px solid #5dade2; }
        .main-content { flex-grow: 1; padding: 40px; background-color: #f4f7f6; }
        .welcome-header { background-color: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); margin-bottom: 30px; }
        
        .delivery-card { 
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
            border-left: 5px solid #ffc107; 
        }
        .delivery-card h4 { color: #34495e; margin-top: 0; }
        .delivery-details p { margin: 5px 0; font-size: 14px; }
        .status-pill { padding: 4px 8px; border-radius: 12px; font-size: 12px; font-weight: 600; }
        .btn-action { padding: 8px 15px; border: none; border-radius: 5px; cursor: pointer; margin-left: 10px; }
        .btn-update { background-color: #007bff; color: white; }
    </style>
</head>
<body>

<div class="dashboard-container">
    <aside class="sidebar">
        <h2>አግሪ-ማጓጓዣ</h2>
        <p style="text-align: center; color: #a0a0a0; margin-bottom: 20px;">ትራንስፖርተር ፓነል</p>
        <ul>
            <li><a href="transporter_dashboard.php" class="active">ዋና ገጽ</a></li>
            <li><a href="#my-deliveries">የእኔ ማድረሻዎች</a></li>
            <li><a href="chat_list.php"><i class="fas fa-comments"></i> ውይይት</a></li> 
            <li><a href="../logout.php">ውጣ</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <div class="welcome-header">
            <?php 
            // የስኬት/ስህተት መልእክት ማሳያ
            if (isset($_GET['status']) && isset($_GET['message'])) {
                $status = htmlspecialchars($_GET['status']);
                $message = htmlspecialchars($_GET['message']);
                $color = ($status === 'success') ? '#28a745' : '#dc3545';
                $bgcolor = ($status === 'success') ? '#d4edda' : '#f8d7da'; 
                echo "<div style='padding: 15px; border-radius: 5px; background-color: {$bgcolor}; color: {$color}; border: 1px solid {$color}; margin-bottom: 20px; font-weight: 600;'>{$message}</div>";
            }
            // የ PHP/SQL ስህተት ማሳያ
            if (isset($error_message)) {
                 echo "<div style='padding: 15px; border-radius: 5px; background-color: #f8d7da; color: #dc3545; border: 1px solid #dc3545; margin-bottom: 20px; font-weight: 600;'>SQL/DB Error: {$error_message}</div>";
            }
            ?>
            <h1>እንኳን ደህና መጡ፣ ትራንስፖርተር <?php echo htmlspecialchars($full_name); ?>!</h1>
            <p>ለማድረስ የተዘጋጁ ትዕዛዞችን ከዚህ በታች ይመልከቱ።</p>
        </div>
        
        <section id="my-deliveries" style="margin-top: 50px;">
            <h3 style="color: #34495e; border-bottom: 1px solid #eee; padding-bottom: 10px;">📦 ለኔ የተመደቡ የማድረስ ሥራዎች</h3>
            
            <?php 
            // የ SQL Query በትክክል ከተሰራ እና ውጤት ካለው ማሳየት
            if ($result_deliveries && $result_deliveries->num_rows > 0): 
                while($delivery = $result_deliveries->fetch_assoc()): 
                ?>
                    <div class='delivery-card'>
                        <h4 style="color: #34495e; margin-top: 0;">ትዕዛዝ #<?php echo $delivery['transaction_id']; ?>: <?php echo htmlspecialchars($delivery['product_name']); ?></h4>
                        <div class="delivery-details" style="font-size: 15px; line-height: 1.6;">
                            <p><strong>ብዛት:</strong> <?php echo htmlspecialchars($delivery['quantity_ordered_kg']); ?> Kg</p>
                            <p><strong>ገዢ/ተቀባይ:</strong> <?php echo htmlspecialchars($delivery['buyer_name']); ?> (ስልክ: <?php echo htmlspecialchars($delivery['buyer_phone']); ?>)</p>
                            <p><strong>ጠቅላላ ዋጋ:</strong> <span style="font-weight: bold; color: #007bff;"><?php echo number_format($delivery['total_amount'], 2); ?> ብር</span></p>
                            
                            <p><strong>ማድረስ ሁኔታ:</strong> <span class='status-pill' style="font-weight: bold; color: white; padding: 5px 10px; border-radius: 4px; background-color: <?php echo ($delivery['delivery_status'] == 'Delivered' ? '#28a745' : '#ffc107'); ?>;">
                                <?php echo htmlspecialchars($delivery['delivery_status']); ?>
                            </span></p>

                            <form action="process_delivery.php" method="POST" style="margin-top: 10px;">
                                <input type="hidden" name="transaction_id" value="<?php echo $delivery['transaction_id']; ?>">
                                <select name="new_status" required style="padding: 8px; border-radius: 4px; border: 1px solid #ccc;">
                                    <option value="">ሁኔታ ምረጥ</option>
                                    <option value="In Transit" <?php echo ($delivery['delivery_status'] == 'In Transit' ? 'selected' : ''); ?>>በጉዞ ላይ</option>
                                    <option value="Delivered" <?php echo ($delivery['delivery_status'] == 'Delivered' ? 'selected' : ''); ?>>ደረሰ</option>
                                </select>
                                <button type="submit" class="btn-action btn-update">ሁኔታ ቀይር</button>
                            </form>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="text-align: center; padding: 30px; color: #6c757d; border: 1px dashed #ccc; background-color: #fff;">እስካሁን ምንም የተመደበልዎ የማድረስ ሥራ የለም።</p>
            <?php endif; ?>
        </section>
        
    </main>
</div>
<?php $conn->close(); ?>
</body>
</html>