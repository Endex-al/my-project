<?php
// C:\xampp\htdocs\farmtrade\dashboards\edit_inventory.php

require_once '../includes/db.php';
session_start();

// የደህንነት ማረጋገጫ: ገበሬው መሆኑንና መግባቱን ያረጋግጡ
if (!isset($_SESSION['loggedin']) || $_SESSION['user_type'] !== 'farmer') {
    header("location: ../login.html");
    exit;
}

$farmer_id = $_SESSION['user_id'];
$inventory_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$inventory_data = null;
$product_name = "የምርት መረጃ";

// 1. የድሮውን የእቃ መረጃ ከዳታቤዝ ማምጣት
if ($inventory_id > 0) {
    $sql = "
        SELECT 
            fi.id, 
            fi.product_id, 
            p.name AS product_name, 
            fi.quantity_kg, 
            fi.unit_price_birr_per_kg 
        FROM 
            farmer_inventory fi
        JOIN 
            products p ON fi.product_id = p.id
        WHERE 
            fi.id = ? AND fi.farmer_id = ?
    ";
    
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("ii", $inventory_id, $farmer_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $inventory_data = $result->fetch_assoc();
            $product_name = htmlspecialchars($inventory_data['product_name']);
        } else {
            // መረጃው አልተገኘም ወይም የእርሱ አይደለም
            header("location: farmer_dashboard.php?status=error&message=" . urlencode("የተፈለገው የእርሻ ምርት አልተገኘም ወይም እሱን የማስተካከያ ፍቃድ የለዎትም።"));
            exit;
        }
        $stmt->close();
    }
}

if (!$inventory_data) {
    header("location: farmer_dashboard.php?status=error&message=" . urlencode("የምርት ID አልተሰጠም።"));
    exit;
}
?>

<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>አስተካክል | <?php echo $product_name; ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        /* የፎርሙን ቅርጽ ከዳሽቦርድ ጋር ተመሳሳይ እንዲሆን የሚያደርግ */
        .edit-container {
            max-width: 600px;
            margin: 50px auto;
            padding: 30px;
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        .edit-container h2 {
            color: #007bff;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
            margin-bottom: 30px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 10px;
            margin-bottom: 20px;
            border: 1px solid #ccc;
            border-radius: 5px;
            box-sizing: border-box;
        }
        .btn-update {
            background-color: #28a745;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            width: 100%;
            font-size: 16px;
        }
        .btn-back {
            background-color: #6c757d;
            margin-top: 10px;
        }
    </style>
</head>
<body>

<div class="edit-container">
    <h2>የምርት መረጃ ማስተካከያ</h2>
    <p>የምርት አይነት: <strong><?php echo $product_name; ?></strong></p>

    <form action="process_edit_inventory.php" method="POST">
        
        <input type="hidden" name="inventory_id" value="<?php echo $inventory_data['id']; ?>">
        <input type="hidden" name="product_id" value="<?php echo $inventory_data['product_id']; ?>">

        <div class="form-group">
            <label for="quantity_kg">ብዛት (በኪሎ ግራም) *</label>
            <input type="number" id="quantity_kg" name="quantity_kg" min="1" step="0.01" 
                   value="<?php echo htmlspecialchars($inventory_data['quantity_kg']); ?>" required>
        </div>
        
        <div class="form-group">
            <label for="unit_price_birr_per_kg">ዋጋ በኪሎ ግራም (ብር) *</label>
            <input type="number" id="unit_price_birr_per_kg" name="unit_price_birr_per_kg" min="0.01" step="0.01" 
                   value="<?php echo htmlspecialchars($inventory_data['unit_price_birr_per_kg']); ?>" required>
        </div>
        
        <button type="submit" class="btn btn-update">ለውጦችን አዘምን</button>
    </form>
    
    <a href="farmer_dashboard.php" class="btn btn-update btn-back">ወደ ዳሽቦርድ ተመለስ</a>
</div>

</body>
</html>
<?php $conn->close(); ?>