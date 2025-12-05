<?php
require '../includes/db.php';
session_start();

// የደህንነት ማረጋገጫ
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== TRUE) {
    header("location: ../login.html");
    exit;
}

$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];
$user_type = $_SESSION['user_type'];

// ከዚህ ተጠቃሚ ጋር የተነጋገሩባቸውን ሰዎች ዝርዝር ለማምጣት የተወሳሰበ Query
// ይህ Query መልዕክት የተላከበትን ወይም የተቀበለበትን የመጨረሻውን የውይይት አጋር እና የመጨረሻውን መልዕክት ያመጣል
$sql_conversations = "
    SELECT 
        CASE 
            WHEN c.sender_id = ? THEN c.receiver_id 
            ELSE c.sender_id 
        END AS partner_id,
        t2.full_name AS partner_name,
        t2.user_type AS partner_type,
        c.message AS last_message,
        c.sent_at AS last_sent_at,
        (SELECT COUNT(id) FROM chats WHERE receiver_id = ? AND sender_id = partner_id AND is_read = FALSE) AS unread_count
    FROM 
        chats c
    JOIN 
        users t2 ON (t2.id = CASE WHEN c.sender_id = ? THEN c.receiver_id ELSE c.sender_id END)
    WHERE 
        c.id IN (
            SELECT MAX(id) 
            FROM chats 
            WHERE sender_id = ? OR receiver_id = ? 
            GROUP BY 
                CASE 
                    WHEN sender_id = ? THEN receiver_id 
                    ELSE sender_id 
                END
        )
    ORDER BY 
        c.sent_at DESC
";

$stmt = $conn->prepare($sql_conversations);
// ስድስት ጊዜ $user_idን ማሰር ያስፈልጋል (iiiiii)
$stmt->bind_param("iiiiii", $user_id, $user_id, $user_id, $user_id, $user_id, $user_id);
$stmt->execute();
$result_conversations = $stmt->get_result();

?>
<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>የውይይት ዝርዝር | Ethio Agri-Trade</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .dashboard-container { display: flex; min-height: 100vh; }
        .sidebar { width: 250px; background-color: #34495e; color: white; padding-top: 20px; }
        .sidebar h2 { text-align: center; margin-bottom: 30px; color: #f39c12; }
        .main-content { flex-grow: 1; padding: 40px; background-color: #f4f7f6; }
        
        /* የቻት ዝርዝር ስታይል */
        .chat-list-container { max-width: 700px; margin: 0 auto; background: white; border-radius: 8px; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1); }
        .chat-header { background-color: #007bff; color: white; padding: 20px; border-top-left-radius: 8px; border-top-right-radius: 8px; text-align: center; }
        .conversation-item { padding: 15px; border-bottom: 1px solid #eee; display: flex; align-items: center; transition: background-color 0.2s; }
        .conversation-item:hover { background-color: #f9f9f9; cursor: pointer; }
        .conversation-item a { text-decoration: none; color: inherit; width: 100%; display: flex; justify-content: space-between; align-items: center; }
        
        .chat-info { flex-grow: 1; margin-left: 15px; }
        .partner-name { font-weight: bold; color: #34495e; font-size: 1.1em; }
        .last-message { font-size: 0.9em; color: #777; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 400px; }
        
        .chat-meta { text-align: right; }
        .last-time { font-size: 0.8em; color: #999; }
        .unread-count { background-color: #dc3545; color: white; border-radius: 50%; padding: 3px 8px; font-size: 0.75em; font-weight: bold; margin-top: 5px; display: inline-block; }
        .no-chat { text-align: center; padding: 40px; color: #777; }
        
        .partner-type { font-size: 0.8em; margin-left: 10px; padding: 3px 8px; border-radius: 4px; color: white; }
        .type-farmer { background-color: #28a745; }
        .type-trader { background-color: #f39c12; }
        .type-transporter { background-color: #007bff; }
        .type-admin { background-color: #e74c3c; }
    </style>
</head>
<body>

<div class="dashboard-container">
    <aside class="sidebar">
        <h2>አግሪ-ንግድ</h2>
        <p style="text-align: center; color: #a0a0a0; margin-bottom: 20px;"><?php echo htmlspecialchars($user_type); ?> ፓነል</p>
        <ul>
            <li><a href="<?php echo htmlspecialchars($user_type); ?>_dashboard.php"><i class="fas fa-home"></i> ዋና ገጽ</a></li>
            <li><a href="chat_list.php" class="active"><i class="fas fa-comments"></i> ውይይት</a></li>
            <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> ውጣ</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <div class="chat-list-container">
            <div class="chat-header">
                <h3><i class="fas fa-comments"></i> የእኔ ውይይቶች</h3>
                <p style="margin-top: 10px;">
                    <a href="new_chat.php" style="color: #ffc107; text-decoration: none; font-weight: bold;">
                        <i class="fas fa-plus-circle"></i> አዲስ ውይይት ጀምር
                    </a>
                </p>
            </div>
            
            <?php if ($result_conversations->num_rows > 0): ?>
                <?php while ($conversation = $result_conversations->fetch_assoc()): ?>
                    <?php 
                        // ለተጠቃሚው አይነት የCSS class መወሰን
                        $type_class = '';
                        if ($conversation['partner_type'] === 'farmer') $type_class = 'type-farmer';
                        else if ($conversation['partner_type'] === 'trader') $type_class = 'type-trader';
                        else if ($conversation['partner_type'] === 'transporter') $type_class = 'type-transporter';
                        else if ($conversation['partner_type'] === 'admin') $type_class = 'type-admin';
                    ?>
                    
                    <div class="conversation-item">
                        <a href="chat_message.php?partner_id=<?php echo $conversation['partner_id']; ?>">
                            <div class="chat-info">
                                <span class="partner-name">
                                    <?php echo htmlspecialchars($conversation['partner_name']); ?>
                                    <span class="partner-type <?php echo $type_class; ?>"><?php echo htmlspecialchars($conversation['partner_type']); ?></span>
                                </span>
                                <div class="last-message">
                                    <?php 
                                    // የመጨረሻውን መልዕክት ማሳየት
                                    echo htmlspecialchars(substr($conversation['last_message'], 0, 50)) . (strlen($conversation['last_message']) > 50 ? '...' : ''); 
                                    ?>
                                </div>
                            </div>
                            
                            <div class="chat-meta">
                                <div class="last-time"><?php echo date('H:i', strtotime($conversation['last_sent_at'])); ?></div>
                                <?php if ($conversation['unread_count'] > 0): ?>
                                    <span class="unread-count"><?php echo $conversation['unread_count']; ?></span>
                                <?php endif; ?>
                            </div>
                        </a>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="no-chat">እስካሁን ምንም ንግግሮች የሉም። አዲስ ውይይት ለመጀመር ከላይ ያለውን ሊንክ ይጠቀሙ።</p>
            <?php endif; ?>
        </div>
    </main>
</div>
<?php $conn->close(); ?>
</body>
</html>