<?php
session_start();
require_once '../includes/fetch_notifications.php'; 

// 1. የደህንነት ማረጋገጫ: ገብቷል/አልገባም እና ሸማች መሆኑን ማረጋገጥ
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== TRUE) {
    header("location: ../login.html");
    exit;
}
if ($_SESSION['user_type'] !== 'consumer') {
    // ሸማች ካልሆነ ወደየራሱ ገጽ ይመራል
    header("location: ../login.html?error=unauthorized_access");
    exit;
}

$full_name = $_SESSION['full_name'];
$consumer_id = $_SESSION['user_id'];

// 2. የዳታቤዝ ግንኙነትን ማስገባት
require_once '../includes/db.php';

// 3. የBase URL ለፎቶ ዱካ
$base_url = "http://" . $_SERVER['HTTP_HOST'] . "/farmtrade/";
// ...
// የገበሬውን ID ከሴሽን (session) ያምጡ
$user_id = $_SESSION['user_id']; 

// የማሳወቂያዎቹን ዝርዝር ያምጡ
$notifications = get_user_notifications($conn, $user_id); 
// ያላነበቧቸውን ብዛት ያምጡ (ለማሳወቂያ ባጅ)
$unread_count = get_unread_notifications_count($conn, $user_id);
// ... 
?>

<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ሸማች ዳሽቦርድ | Ethio Agri-Trade</title>
    <link rel="stylesheet" href="../css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <style>
        /* CSS ከነጋዴው ዳሽቦርድ ጋር ተመሳሳይ ነው */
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
            /* ተመሳሳይ የካርድ ስታይል */
            background-color: white; border-radius: 10px; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1); overflow: hidden; transition: transform 0.3s;
        }
        .product-image {
            height: 200px; overflow: hidden; display: flex; justify-content: center; align-items: center; background-color: #f0f0f0;
        }
        .product-image img {
            width: 100%; height: 100%; object-fit: cover;
        }
        .product-details { padding: 15px; }
        .price { font-size: 20px; font-weight: 700; color: #dc3545; margin: 10px 0; } /* ለሸማች ቀይ/የተለየ ዋጋ */
        .btn-buy {
            display: block; width: 100%; padding: 10px; text-align: center;
            background-color: #dc3545; /* ቀይ ቀለም ለግዢ */
            color: white; border: none; border-radius: 5px; cursor: pointer; margin-top: 10px;
        }
        .btn-buy:hover { background-color: #c82333; }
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
        <p style="text-align: center; color: #a0a0a0; margin-bottom: 20px;">ሸማች ፓነል</p>
        <ul>
            <li><a href="consumer_dashboard.php" class="active">ዋና ገጽ</a></li>
            <li><a href="#available-products">ምርቶች</a></li>
            <li><a href="#my-orders">የእኔ ግዢዎች</a></li>
            <li><a href="../logout.php">ውጣ</a></li>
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
            
            <h1>እንኳን ደህና መጡ፣ ሸማች <?php echo htmlspecialchars($full_name); ?>!</h1>
            <p>ከነጋዴዎች ለግዢ የቀረቡ ምርቶችን ከዚህ በታች ይመልከቱ።</p>
        </div>

        <section id="available-products">
            <h3 style="color: #dc3545; margin-bottom: 25px;">🛒 ለግዢ የቀረቡ የችርቻሮ ምርቶች</h3>
            
            <div class="product-card-container">
                
                <?php
                // ሁሉንም 'Available' የሆኑ ምርቶች ከነጋዴዎች ዝርዝር ማምጣት
                // ሸማችው የሚገዛው ከ 'trader_inventory' ጠረጴዛ ላይ ነው! (ይህን ጠረጴዛ እንዳልፈጠርን እናስታውስና አዲስ እንጨምራለን)
                
                // ⚠️ ለጊዜው ከ farmer_inventory እናምጣውና ለሸማች የሚሆን የችርቻሮ ጠረጴዛ በቅርቡ እንፍጠር
                
                $sql_retail = "
                    SELECT 
                        fi.id AS retail_id, -- ለጊዜው inventory_idን እንደ retail_id እንጠቀም
                        p.name AS product_name, 
                        fi.quantity_kg, 
                        (fi.unit_price_birr_per_kg * 1.15) AS retail_price, -- የችርቻሮ ዋጋ (15% ጨምረን)
                        fi.product_photo,
                        u.full_name AS seller_name,
                        u.id AS seller_id
                    FROM 
                        farmer_inventory fi
                    JOIN 
                        products p ON fi.product_id = p.id
                    JOIN
                        users u ON fi.farmer_id = u.id -- ለጊዜው ገበሬውን እንደ ሻጭ እናሳያለን
                    WHERE 
                        fi.status = 'Available'
                    ORDER BY 
                        fi.listed_at DESC
                ";
                
                $result_retail = $conn->query($sql_retail);
                $default_photo_url = $base_url . "images/default_product.jpg";

                if ($result_retail && $result_retail->num_rows > 0) {
                    while($product = $result_retail->fetch_assoc()) {
                        
                        $product_photo_path = htmlspecialchars($product['product_photo']);
                        $photo_url = !empty($product_photo_path) ? $base_url . $product_photo_path : $default_photo_url;
                        
                        echo "<div class='product-card'>";
                        echo "<div class='product-image'><img src='{$photo_url}' alt='{$product['product_name']} ፎቶ' onerror=\"this.onerror=null;this.src='{$default_photo_url}';\"></div>";
                        echo "<div class='product-details'>";
                        echo "<h4>" . htmlspecialchars($product['product_name']) . "</h4>";
                        echo "<p><strong>ብዛት:</strong> " . htmlspecialchars($product['quantity_kg']) . " Kg ይቀራል።</p>";
                        echo "<p><strong>ሻጭ:</strong> " . htmlspecialchars($product['seller_name']) . " (ገበሬ)</p>";
                        echo "<div class='price'> " . number_format($product['retail_price'], 2) . " ብር / Kg</div>";
                        
                        // ግዢ መስጫ ቁልፍ
                        echo "<button class='btn-buy' onclick='openOrderModal({$product['retail_id']}, \"{$product['product_name']}\", {$product['quantity_kg']}, {$product['retail_price']})'>";
                        echo "<i class='fas fa-cart-arrow-down'></i> ግዛ";
                        echo "</button>";
                        
                        echo "</div></div>";
                    }
                } else {
                    echo "<p style='text-align: center; padding: 30px; border: 1px dashed #ccc;'>በአሁኑ ሰዓት ለግዢ የቀረበ ምንም የችርቻሮ ምርት የለም።</p>";
                }
                $conn->close();
                ?>
                
            </div>
        </section>
        
        <section id="my-orders" style="margin-top: 50px;">
            <h3 style="color: #dc3545; border-bottom: 1px solid #eee; padding-bottom: 10px;">📦 የእኔ የግዢ ታሪክ</h3>
            <p style='padding: 30px; text-align: center; background: white;'>የግዢ ታሪክ በቅርቡ እዚህ ይገባል።</p>
        </section>
        
    </main>
</div>

<div id="orderModal" style="display:none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.4);">
  <div style="background-color: #fefefe; margin: 15% auto; padding: 20px; border: 1px solid #888; width: 400px; border-radius: 10px;">
    <span onclick="closeOrderModal()" style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
    <h3 style="color: #dc3545;">ግዢ ማረጋገጫ</h3>
    
    <form action="process_consumer_order.php" method="POST">
        <input type="hidden" id="modal_retail_id" name="retail_id">
        <p>የምርት ስም: <strong id="modal_product_name"></strong></p>
        <p>ዋጋ/Kg: <strong id="modal_unit_price"></strong> ብር</p>
        <p>የሚገኝ ብዛት: <strong id="modal_max_qty"></strong> Kg</p>
        
        <div class="form-group">
            <label for="order_quantity">የሚገዛው ብዛት (Kg) <span class="required">*</span></label>
            <input type="number" id="order_quantity" name="order_quantity" min="0.1" step="0.01" required>
        </div>
        
        <button type="submit" class="btn btn-buy" style="background-color: #dc3545;">ግዢውን አረጋግጥ</button>
    </form>
  </div>
</div>

<script>
    let maxQuantity = 0;

    function openOrderModal(retailId, productName, quantity, price) {
        maxQuantity = quantity;
        
        document.getElementById('modal_retail_id').value = retailId;
        document.getElementById('modal_product_name').textContent = productName;
        document.getElementById('modal_unit_price').textContent = price.toFixed(2);
        document.getElementById('modal_max_qty').textContent = quantity;
        
        document.getElementById('order_quantity').setAttribute('max', quantity);
        document.getElementById('orderModal').style.display = 'block';
    }

    function closeOrderModal() {
        document.getElementById('orderModal').style.display = 'none';
    }
</script>

</body>
</html>