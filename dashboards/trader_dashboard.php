<?php
session_start();
require_once '../includes/fetch_notifications.php'; 

// 1. የደህንነት ማረጋገጫ: ገብቷል/አልገባም እና ነጋዴ መሆኑን ማረጋገጥ
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== TRUE) {
    header("location: ../login.html");
    exit;
}
if ($_SESSION['user_type'] !== 'trader') {
    // ነጋዴ ካልሆነ ወደየራሱ ገጽ ይመራል
    header("location: ../login.html?error=unauthorized_access");
    exit;
}

$full_name = $_SESSION['full_name'];
$trader_id = $_SESSION['user_id'];

// 2. የዳታቤዝ ግንኙነትን ማስገባት
require_once '../includes/db.php';
// የገበሬውን ID ከሴሽን (session) ያምጡ
$user_id = $_SESSION['user_id']; 

// የማሳወቂያዎቹን ዝርዝር ያምጡ
$notifications = get_user_notifications($conn, $user_id); 
// ያላነበቧቸውን ብዛት ያምጡ (ለማሳወቂያ ባጅ)
$unread_count = get_unread_notifications_count($conn, $user_id);
?>

<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ነጋዴ ዳሽቦርድ | Ethio Agri-Trade</title>
    <link rel="stylesheet" href="../css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <style>
        /* የዳሽቦርድ አጠቃላይ CSS (ከገበሬው ጋር የሚመሳሰል) */
        .dashboard-container { display: flex; min-height: 100vh; }
        .sidebar { width: 250px; background-color: #34495e; color: white; padding-top: 20px; }
        .sidebar h2 { text-align: center; margin-bottom: 30px; color: #f39c12; }
        .sidebar ul { list-style: none; padding: 0; }
        .sidebar ul li a { display: block; padding: 15px 20px; color: white; text-decoration: none; border-left: 5px solid transparent; transition: all 0.3s ease; }
        .sidebar ul li a:hover, .sidebar ul li a.active { background-color: #496480; border-left: 5px solid #f39c12; }
        .main-content { flex-grow: 1; padding: 40px; background-color: #f4f7f6; }
        .welcome-header { background-color: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); margin-bottom: 30px; }
        .welcome-header h1 { color: #34495e; font-size: 28px; }

        /* የምርት ዝርዝር */
        .product-card-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
        }
        .product-card {
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            transition: transform 0.3s;
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
        }
        .product-image {
            height: 200px;
            overflow: hidden;
            display: flex;
            justify-content: center;
            align-items: center;
            background-color: #f0f0f0;
        }
        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .product-details {
            padding: 15px;
        }
        .product-details h4 {
            color: #007bff;
            margin-top: 0;
        }
        .product-details p {
            margin: 5px 0;
            font-size: 14px;
        }
        .price {
            font-size: 20px;
            font-weight: 700;
            color: #28a745;
            margin: 10px 0;
        }
        .btn-order {
            display: block;
            width: 100%;
            padding: 10px;
            text-align: center;
            background-color: #f39c12;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-top: 10px;
        }
        .btn-order:hover {
            background-color: #e67e22;
        }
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
                    $list_class = $is_read == 1 ? 'text-muted' : 'font-weight-bold alert-info'; 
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
        <h2>አግሪ-ንግድ</h2>
        <p style="text-align: center; color: #a0a0a0; margin-bottom: 20px;">ነጋዴ ፓነል</p>
        <ul>
            <li><a href="trader_dashboard.php" class="active">ዋና ገጽ</a></li>
            <li><a href="#available-products">Products</a></li>
            <li><a href="#my-orders">My orders</a></li>
            <li><a href="chat_list.php"><i class="fas fa-comments"></i> Chat</a></li>
            <li><a href="../logout.php">Logot</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <div class="welcome-header">
            <?php 
            if (isset($_GET['status']) && isset($_GET['message'])) {
                $status = htmlspecialchars($_GET['status']);
                $message = htmlspecialchars($_GET['message']);
                $color = ($status === 'success') ? '#28a745' : '#dc3545';
                $bgcolor = ($status === 'success') ? '#d4edda' : '#f8d7da'; 
                
                echo "<div style='padding: 15px; border-radius: 5px; background-color: {$bgcolor}; color: {$color}; border: 1px solid {$color}; margin-bottom: 20px; font-weight: 600;'>{$message}</div>";
            }
            ?>
            
            <h1>WELCOME, Trader <?php echo htmlspecialchars($full_name); ?>!</h1>
            <p>ለግዢ የሚገኙ አዝመራዎችን ከዚህ በታች ይመልከቱ።</p>
        </div>

        <section id="available-products">
            <h3 style="color: #007bff; margin-bottom: 25px;">🛒 ለሽያጭ የቀረቡ ምርቶች</h3>
            
            <div class="product-card-container">
                
                <?php
                // ሁሉንም 'Available' የሆኑ ምርቶች ከገበሬዎች ዝርዝር ማምጣት
                $sql_market = "
                    SELECT 
                        fi.id AS inventory_id, 
                        p.name AS product_name, 
                        fi.quantity_kg, 
                        fi.unit_price_birr_per_kg, 
                        fi.product_photo_path, 
                        u.full_name AS farmer_name,
                        u.id AS farmer_id
                    FROM 
                        farmer_inventory fi
                    JOIN 
                        products p ON fi.product_id = p.id
                    JOIN
                        users u ON fi.farmer_id = u.id
                    WHERE 
                        fi.status = 'Available'
                    ORDER BY 
                        fi.listed_at DESC
                ";
                
                $result_market = $conn->query($sql_market);

                if ($result_market && $result_market->num_rows > 0) {
                    while($product = $result_market->fetch_assoc()) {
                        
                        // የፎቶ URL ማስተካከያ: product_photo_path ኮለምን ተጠቅመን ትክክለኛውን Path መፍጠር
                        $photo_path_db = $product['product_photo_path'];
                        
                        // ፎልደሩ uploads/ ውስጥ መሆኑን እርግጠኛ ነን
                        $photo_url = !empty($photo_path_db) 
                            ? '../uploads/' . htmlspecialchars($photo_path_db)
                            : '../images/default_product.jpg';
                        
                        echo "<div class='product-card'>";
                        // onerror ን በመጠቀም ፎቶው ቢጠፋም default እንዲያሳይ ማድረግ
                        echo "<div class='product-image'><img src='{$photo_url}' alt='{$product['product_name']} ፎቶ' onerror=\"this.onerror=null;this.src='../images/default_product.jpg';\"></div>";
                        echo "<div class='product-details'>";
                        echo "<h4>" . htmlspecialchars($product['product_name']) . "</h4>";
                        echo "<p><strong>ብዛት:</strong> " . htmlspecialchars($product['quantity_kg']) . " Kg ይቀራል።</p>";
                        echo "<p><strong>አቅራቢ (ገበሬ):</strong> " . htmlspecialchars($product['farmer_name']) . "</p>";
                        echo "<div class='price'> " . number_format($product['unit_price_birr_per_kg'], 2) . " ብር / Kg</div>";
                        
                        // ትዕዛዝ መስጫ ፎርም (በ Modal/JavaScript ይሻሻላል)
                        echo "<button class='btn-order' onclick='openOrderModal({$product['inventory_id']}, \"{$product['product_name']}\", {$product['quantity_kg']}, {$product['unit_price_birr_per_kg']})'>";
                        echo "<i class='fas fa-shopping-cart'></i> ግዛ / ትዕዛዝ ስጥ";
                        echo "</button>";
                        
                        echo "</div></div>";
                    }
                } else {
                    echo "<p style='text-align: center; padding: 30px; border: 1px dashed #ccc;'>በአሁኑ ሰዓት ለሽያጭ የቀረበ ምንም አዝመራ የለም።</p>";
                }
                $conn->close();
                ?>
                
            </div>
        </section>
        
        <section id="my-orders" style="margin-top: 50px;">
            <h3 style="color: #007bff; border-bottom: 1px solid #eee; padding-bottom: 10px;">🧾 የእኔ የተሰጡ ትዕዛዞች</h3>
            <p style='padding: 30px; text-align: center; background: white;'>የትዕዛዝ ዝርዝር በቅርቡ እዚህ ይገባል።</p>
        </section>
        
    </main>
</div>

<div id="orderModal" style="display:none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.4);">
    <div style="background-color: #fefefe; margin: 15% auto; padding: 20px; border: 1px solid #888; width: 400px; border-radius: 10px;">
        <span onclick="closeOrderModal()" style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
        <h3 style="color: #007bff;">ትዕዛዝ መስጫ</h3>
        
        <form action="process_order.php" method="POST">
            <input type="hidden" id="modal_inventory_id" name="inventory_id">
            <p>የምርት ስም: <strong id="modal_product_name"></strong></p>
            <p>ዋጋ/Kg: <strong id="modal_unit_price"></strong> ብር</p>
            <p>የሚገኝ ብዛት: <strong id="modal_max_qty"></strong> Kg</p>
            
            <div class="form-group">
                <label for="order_quantity">የሚገዛው ብዛት (Kg) <span class="required">*</span></label>
                <input type="number" id="order_quantity" name="order_quantity" min="1" step="0.01" required>
            </div>
            
            <button type="submit" class="btn btn-order" style="background-color: #007bff;">ትዕዛዝ አስተላልፍ</button>
        </form>
    </div>
</div>

<script>
    let maxQuantity = 0; // የሚገዛው ከፍተኛ ብዛት

    function openOrderModal(inventoryId, productName, quantity, price) {
        maxQuantity = quantity; // ከፍተኛውን ብዛት መያዝ
        
        document.getElementById('modal_inventory_id').value = inventoryId;
        document.getElementById('modal_product_name').textContent = productName;
        document.getElementById('modal_unit_price').textContent = price.toFixed(2);
        document.getElementById('modal_max_qty').textContent = quantity;
        
        document.getElementById('order_quantity').setAttribute('max', quantity); // ከፍተኛውን ብዛት ለ Input መስጠት
        document.getElementById('orderModal').style.display = 'block';
    }

    function closeOrderModal() {
        document.getElementById('orderModal').style.display = 'none';
    }
</script>

</body>
</html>