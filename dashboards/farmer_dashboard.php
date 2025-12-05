<?php
require_once '../includes/fetch_notifications.php'; 
session_start();

// 1. የደህንነት ማረጋገጫ: ገብቷል/አልገባም?
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== TRUE) {
    header("location: ../login.html");
    exit;
}

// 2. የደህንነት ማረጋገጫ: የተጠቃሚ አይነት ገበሬ ነው?
if ($_SESSION['user_type'] !== 'farmer') {
    // ገበሬ ካልሆነ ወደየራሱ ገጽ ይመራል ወይም መግባት ይከለከላል
    header("location: ../login.html?error=unauthorized_access");
    exit;
}

// የገበሬውን መረጃ ከ Session መውሰድ
$full_name = $_SESSION['full_name'];
$farmer_id = $_SESSION['user_id'];

// 3. የዳታቤዝ ግንኙነትን ማስገባት
require_once '../includes/db.php';

// የማሳወቂያዎቹን ዝርዝር ያምጡ
$user_id = $farmer_id; // $user_id ከ $farmer_id ጋር እኩል ነው
$notifications = get_user_notifications($conn, $user_id); 
// ያላነበቧቸውን ብዛት ያምጡ (ለማሳወቂያ ባጅ)
$unread_count = get_unread_notifications_count($conn, $user_id);
?>

<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ገበሬ ዳሽቦርድ | Ethio Agri-Trade</title>
    <link rel="stylesheet" href="../css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        /* ለዳሽቦርድ ልዩ CSS */
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }
        .sidebar {
            width: 250px;
            background-color: #34495e;
            color: white;
            padding-top: 20px;
        }
        .sidebar h2 {
            text-align: center;
            margin-bottom: 30px;
            color: #28a745;
        }
        .sidebar ul {
            list-style: none;
            padding: 0;
        }
        .sidebar ul li a {
            display: block;
            padding: 15px 20px;
            color: white;
            text-decoration: none;
            border-left: 5px solid transparent;
            transition: all 0.3s ease;
        }
        .sidebar ul li a:hover, .sidebar ul li a.active {
            background-color: #496480;
            border-left: 5px solid #28a745;
        }
        .main-content {
            flex-grow: 1;
            padding: 40px;
            background-color: #f4f7f6;
        }
        .welcome-header {
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }
        .welcome-header h1 {
            color: #34495e;
            font-size: 28px;
        }
        /* የምርት ማስገቢያ ፎርም CSS (ከመመዝገቢያው ጋር ተመሳሳይ) */
        .product-form-container, .inventory-list {
            background-color: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }
        .product-form-container h3, .inventory-list h3 {
            color: #007bff;
            margin-bottom: 20px;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
        }
        /* ለዝርዝሩ (Table) */
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background-color: #f8f9fa;
            color: #34495e;
        }
        .status-available { color: #28a745; font-weight: 600; }
        .status-sold { color: #dc3545; font-weight: 600; }
        /* አነስተኛ Button style */
        .btn-sm {
            padding: 5px 10px;
            font-size: 14px;
            text-decoration: none;
            border-radius: 4px;
            margin: 2px;
        }
        .btn-primary { background-color: #007bff; color: white; border: 1px solid #007bff; }
        .btn-danger { background-color: #dc3545; color: white; border: 1px solid #dc3545; }
        .btn-primary:hover { background-color: #0056b3; }
        .btn-danger:hover { background-color: #c82333; }
    </style>
</head>
<body>
    <div class="notifications-section mt-4 p-3 bg-light border rounded">
    <h3>🔔 አዲስ ማሳወቂያዎች (ያልተነበበ: <?php echo $unread_count; ?>)</h3>
    <?php if (empty($notifications)): ?>
        <p>አዲስ ማሳወቂያ የለዎትም።</p>
    <?php else: ?>
        <ul class="list-group">
            <?php foreach ($notifications as $notification): ?>
                <?php
                    // is_read BOOLEAN ስለሆነ 0 ወይም 1 ይመጣል
                    $is_read = $notification['is_read']; 
                    // ማሳሰቢያ: fetch_notifications.php አሁን is_read=0 የሆኑትን ብቻ ነው የሚያመጣው
                    $list_class = $is_read == 0 ? 'alert-info' : 'text-muted'; 
                ?>
                <li class="list-group-item <?php echo $list_class; ?>">
                    <?php echo htmlspecialchars($notification['message']); ?>
                    <span class="float-right small text-secondary">
                        <?php echo date('Y-m-d H:i', strtotime($notification['created_at'])); ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
        <div class="mt-2 text-right">
            <a href="mark_as_read.php" class="btn btn-sm btn-outline-secondary">ሁሉንም እንዳነበቡ ምልክት ያድርጉ</a>
            
        </div>
    <?php endif; ?>
</div>

<div class="dashboard-container">
    <aside class="sidebar">
        <h2>Farm-Trade</h2>
        <p style="text-align: center; color: #a0a0a0; margin-bottom: 20px;">Farmer Dashboard</p>
        <ul>
            <li><a href="farmer_dashboard.php" class="active">Main Menu</a></li>
            <li><a href="#product-entry">Add Product</a></li>
            <li><a href="#my-inventory">My Product</a></li>
            <li><a href="chat_list.php"><i class="fas fa-comments"></i> Message</a></li>
            <li><a href="../logout.php">Logout</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <div class="welcome-header">
            <?php 
// ከ process_product_entry.php የተላከ መልዕክት ካለ ማሳየት
if (isset($_GET['status']) && isset($_GET['message'])) {
    $status = htmlspecialchars($_GET['status']);
    $message = htmlspecialchars($_GET['message']);
    
    $color = ($status === 'success') ? '#28a745' : '#dc3545';
    $bg_color = ($status === 'success') ? '#d4edda' : '#f8d7da';
    $border_color = ($status === 'success') ? '#c3e6cb' : '#f5c6cb';

    echo "<p style='padding: 15px; border-radius: 5px; background-color: {$bg_color}; color: {$color}; margin-bottom: 20px; border: 1px solid {$border_color};'>{$message}</p>";
}
?>
            <h1>WELCOME Farmer,  <?php echo htmlspecialchars($full_name); ?>!</h1>
            <p>ምርቶችዎን ያስተዳድሩ እና ከነጋዴዎች ጋር ይገናኙ።</p>
        </div>

        <section id="product-entry" class="product-form-container">
            <h3>🌾 አዲስ ምርት ለሽያጭ አስገባ</h3>
            <form action="process_product_entry.php" method="POST" enctype="multipart/form-data">
                
                <div class="form-group">
                    <label for="product_id">የምርት አይነት ይምረጡ <span class="required">*</span></label>
                    <select id="product_id" name="product_id" required onchange="showNewProductInput(this.value)">
                        <option value=""> ይምረጡ </option>
                        <?php 
                        // የምርት አይነቶችን ከዳታቤዝ አምጥቶ መሙላት (ከ products table)
                        // (ይህን Query ለማምጣት ግንኙነቱን ለጊዜው መክፈት አለብን።)
                        $sql_products = "SELECT id, name FROM products ORDER BY name ASC";
                        $result_products = $conn->query($sql_products);
                        if ($result_products && $result_products->num_rows > 0) {
                            while($row = $result_products->fetch_assoc()) {
                                echo "<option value='{$row['id']}'>" . htmlspecialchars($row['name']) . "</option>";
                            }
                        }
                        // 💡 አዲስ የተጨመረው አማራጭ
                        echo "<option value='new'>ሌላ (አዲስ አስገባ)</option>";
                        ?>
                    </select>
                </div>
                
                <div class="form-group" id="new_product_name_group" style="display: none;">
                    <label for="new_product_name">የአዲሱ የምርት ስም <span class="required">*</span></label>
                    <input type="text" id="new_product_name" name="new_product_name" placeholder="ለምሳሌ፡ ጥቁር አዝሙድ" maxlength="100">
                </div>

                <div class="form-group">
                    <label for="quantity_kg">ብዛት (በኪሎ ግራም) <span class="required">*</span></label>
                    <input type="number" id="quantity_kg" name="quantity_kg" min="1" step="0.01" required>
                </div>
                
                <div class="form-group">
                    <label for="unit_price_birr_per_kg">ዋጋ በኪሎ ግራም (ብር) <span class="required">*</span></label>
                    <input type="number" id="unit_price_birr_per_kg" name="unit_price_birr_per_kg" min="0.01" step="0.01" required>
                </div>
                
                <div class="form-group">
                    <label for="product_photo">የምርት ፎቶ አስገባ <span class="required">*</span></label>
                    <input type="file" id="product_photo" name="product_photo" accept="image/*" required>
                </div>

                <button type="submit" class="btn btn-register submit-btn" style="background-color: #28a745;">ለሽያጭ አስገባ</button>
            </form>
        </section>

        <section id="my-inventory" class="inventory-list">
            <h3>📦 አሁን ለሽያጭ ያቀረቧቸው ምርቶች</h3>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>የምርት አይነት</th>
                        <th>ብዛት (Kg)</th>
                        <th>ዋጋ/Kg (ብር)</th>
                        <th>ሁኔታ</th>
                        <th>ድርጊት</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // የገበሬውን ምርቶች ከ `farmer_inventory` ጠረጴዛ መምረጥ
                    $sql_inventory = "
                        SELECT 
                            fi.id, 
                            p.name AS product_name, 
                            fi.quantity_kg, 
                            fi.unit_price_birr_per_kg, 
                            fi.status 
                        FROM 
                            farmer_inventory fi
                        JOIN 
                            products p ON fi.product_id = p.id
                        WHERE 
                            fi.farmer_id = ?
                        ORDER BY 
                            fi.listed_at DESC
                    ";
                    
                    $stmt_inventory = $conn->prepare($sql_inventory);
                    $stmt_inventory->bind_param("i", $farmer_id);
                    $stmt_inventory->execute();
                    $result_inventory = $stmt_inventory->get_result();

                    if ($result_inventory->num_rows > 0) {
                        $count = 1;
                        while($item = $result_inventory->fetch_assoc()) {
                            $status_class = (strtolower($item['status']) == 'available') ? 'status-available' : 'status-sold';
                            echo "<tr>";
                            echo "<td>" . $count++ . "</td>";
                            echo "<td>" . htmlspecialchars($item['product_name']) . "</td>";
                            echo "<td>" . htmlspecialchars($item['quantity_kg']) . "</td>";
                            echo "<td>" . htmlspecialchars($item['unit_price_birr_per_kg']) . "</td>";
                            echo "<td class='{$status_class}'>" . htmlspecialchars($item['status']) . "</td>";
                            
                            // 💡 የተስተካከለ ድርጊት (Action) መስመር: አስተካክል እና አጥፋ ቁልፎች በ confirmation
                            echo "<td>
                                <a href='edit_inventory.php?id={$item['id']}' class='btn btn-sm btn-primary'>አስተካክል</a> 
                                
                                <a href='delete_inventory.php?id={$item['id']}' 
                                   class='btn btn-sm btn-danger' 
                                   onclick=\"return confirm('እርግጠኛ ነዎት ይህን ግብዓት መሰረዝ ይፈልጋሉ? ይህ እርምጃ ሊመለስ አይችልም።');\">
                                   አጥፋ
                                </a>
                            </td>";
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='6' style='text-align: center;'>እስካሁን ምንም ምርት ለሽያጭ አላቀረቡም።</td></tr>";
                    }
                    $stmt_inventory->close();
                    // የዳታቤዝ ግንኙነትን እዚህ መዝጋት:
                    $conn->close();
                    ?>
                </tbody>
            </table>
        </section>
        
    </main>
</div>

<script>
    function showNewProductInput(selectedValue) {
        const newProductGroup = document.getElementById('new_product_name_group');
        const newProductNameInput = document.getElementById('new_product_name');
        
        if (selectedValue === 'new') {
            // "ሌላ" ከተመረጠ አዲስ ማስገቢያውን ያሳዩ
            newProductGroup.style.display = 'block';
            newProductNameInput.setAttribute('required', 'required'); // ያስፈልጋል
        } else {
            // ሌላ ነገር ከተመረጠ ይደብቁ
            newProductGroup.style.display = 'none';
            newProductNameInput.removeAttribute('required');
            newProductNameInput.value = ''; // የነበረውን ዳታ ያጽዱ
        }
    }
</script>

</body>
</html>