<?php
require '../includes/db.php';
session_start();

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== TRUE) {
    header("location: ../login.html");
    exit;
}

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];

// ተጠቃሚው ራሱን ሳይጨምር ሁሉንም ሌሎች ተጠቃሚዎች ማምጣት
$sql_users = "SELECT id, full_name, user_type FROM users WHERE id != ? AND is_verified = 1 ORDER BY full_name ASC";

$stmt = $conn->prepare($sql_users);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result_users = $stmt->get_result();

?>
<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>አዲስ ውይይት ጀምር</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* ... (የቀድሞው CSS እዚህ ይገባል) ... */
        .chat-list-container { max-width: 600px; margin: 0 auto; background: white; border-radius: 8px; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1); }
        .user-item { padding: 15px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center; transition: background-color 0.2s; }
        .user-item:hover { background-color: #f9f9f9; cursor: pointer; }
        .user-link { text-decoration: none; color: inherit; width: 100%; display: flex; justify-content: space-between; align-items: center; }
        .user-info { display: flex; align-items: center; }
        .user-name { font-weight: bold; color: #34495e; }
        .user-type-badge { font-size: 0.8em; color: white; margin-left: 10px; padding: 3px 8px; border-radius: 4px; }
        .badge-farmer { background-color: #28a745; }
        .badge-trader { background-color: #007bff; }
        .badge-transporter { background-color: #ffc107; }
        .badge-admin { background-color: #dc3545; }
        .btn-start-chat { color: #007bff; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>

<div class="dashboard-container">
    <aside class="sidebar">
        <h2>አግሪ-ንግድ</h2>
        <p style="text-align: center; color: #a0a0a0; margin-bottom: 20px;"><?php echo htmlspecialchars($user_type); ?> ፓነል</p>
        <ul>
            <li><a href="<?php echo htmlspecialchars($user_type); ?>_dashboard.php"><i class="fas fa-home"></i> ዋና ገጽ</a></li>
            <li><a href="chat_list.php"><i class="fas fa-comments"></i> ውይይት</a></li>
            <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> ውጣ</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <div class="chat-list-container">
            <div class="chat-header">
                <h3><i class="fas fa-user-plus"></i> አዲስ ውይይት ለመጀመር አጋር ይምረጡ</h3>
                <a href="chat_list.php" style="color: white;"><i class="fas fa-arrow-left"></i> ወደ ውይይት ዝርዝር ተመለስ</a>
            </div>
            
            <?php if ($result_users->num_rows > 0): ?>
                <?php while ($user = $result_users->fetch_assoc()): ?>
                    <?php 
                        // ለተጠቃሚው አይነት ቀለሙን መወሰን
                        $type_class = '';
                        if ($user['user_type'] === 'farmer') $type_class = 'badge-farmer';
                        else if ($user['user_type'] === 'trader') $type_class = 'badge-trader';
                        else if ($user['user_type'] === 'transporter') $type_class = 'badge-transporter';
                        else if ($user['user_type'] === 'admin') $type_class = 'badge-admin';
                    ?>
                    <div class="user-item">
                        <div class="user-info">
                            <span class="user-name"><?php echo htmlspecialchars($user['full_name']); ?></span>
                            <span class="user-type-badge <?php echo $type_class; ?>"><?php echo htmlspecialchars($user['user_type']); ?></span>
                        </div>
                        <a href="chat_message.php?partner_id=<?php echo $user['id']; ?>" class="btn-start-chat">ውይይት ጀምር <i class="fas fa-angle-right"></i></a>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="no-chat">ከእርስዎ ውጪ ማንም የተረጋገጠ ተጠቃሚ የለም።</p>
            <?php endif; ?>
        </div>
    </main>
</div>
<?php $conn->close(); ?>
</body>
</html>