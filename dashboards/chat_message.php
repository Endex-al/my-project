<?php
require '../includes/db.php';
session_start();

// የደህንነት ማረጋገጫ: ገብቷል/አልገባም እና partner_id መኖሩን ማረጋገጥ
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== TRUE || !isset($_GET['partner_id'])) {
    header("location: chat_list.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type']; // ወደ ዋናው ገጽ ለመመለስ ይጠቅማል
$partner_id = (int)$_GET['partner_id'];

// 1. የቻት አጋርን መረጃ ማምጣት
$stmt_partner = $conn->prepare("SELECT full_name, user_type FROM users WHERE id = ?");
$stmt_partner->bind_param("i", $partner_id);
$stmt_partner->execute();
$result_partner = $stmt_partner->get_result();

if ($result_partner->num_rows == 0) {
    header("location: chat_list.php?error=partner_not_found");
    exit;
}
$partner = $result_partner->fetch_assoc();
$partner_name = $partner['full_name'];

// 2. የተቀበሉ መልዕክቶችን እንደተነበቡ ምልክት ማድረግ
// የተቀባይ (receiver_id) እኛ ነን፣ ላኪው ደግሞ አጋራችን ነው።
$sql_mark_read = "UPDATE chats SET is_read = TRUE WHERE receiver_id = ? AND sender_id = ?";
$stmt_read = $conn->prepare($sql_mark_read);
$stmt_read->bind_param("ii", $user_id, $partner_id);
$stmt_read->execute();
$stmt_read->close();

// 3. የመልዕክት ታሪክን ማምጣት (በሁለቱ ተጠቃሚዎች መካከል)
$sql_messages = "
    SELECT 
        sender_id, message, sent_at
    FROM 
        chats
    WHERE 
        (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)
    ORDER BY 
        sent_at ASC
";

$stmt_messages = $conn->prepare($sql_messages);
$stmt_messages->bind_param("iiii", $user_id, $partner_id, $partner_id, $user_id);
$stmt_messages->execute();
$result_messages = $stmt_messages->get_result();

// ወደ ዋናው ዳሽቦርድ የሚወስድ አገናኝ ለማዘጋጀት
$dashboard_link = htmlspecialchars($user_type) . "_dashboard.php";

?>
<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ውይይት ከ <?php echo htmlspecialchars($partner_name); ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { background-color: #f4f7f6; }
        .chat-box { max-width: 600px; margin: 20px auto; background: white; border-radius: 8px; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1); display: flex; flex-direction: column; height: 90vh; }
        
        .chat-header { background-color: #007bff; color: white; padding: 15px; border-top-left-radius: 8px; border-top-right-radius: 8px; display: flex; align-items: center; }
        .chat-header a { color: white; margin-right: 15px; font-size: 1.2em; }
        .chat-header h4 { margin: 0; font-weight: 600; }
        .partner-type-badge { font-size: 0.8em; background-color: #ffc107; color: #333; padding: 3px 8px; border-radius: 4px; margin-left: 10px; }
        
        .message-history { flex-grow: 1; padding: 15px; overflow-y: auto; background-color: #f8f8f8; }
        
        .message { margin-bottom: 15px; max-width: 80%; padding: 10px; border-radius: 15px; position: relative; }
        .sent { background-color: #dcf8c6; margin-left: auto; text-align: left; border-bottom-right-radius: 2px; }
        .received { background-color: #f1f0f0; margin-right: auto; text-align: left; border-bottom-left-radius: 2px; }
        .timestamp { font-size: 0.75em; color: #888; margin-top: 5px; display: block; text-align: right; }
        
        .message-form { padding: 15px; border-top: 1px solid #eee; display: flex; background: white; }
        .message-form input[type="text"] { flex-grow: 1; padding: 10px 15px; border: 1px solid #ccc; border-radius: 20px; margin-right: 10px; font-size: 1em; }
        .message-form button { background-color: #007bff; color: white; border: none; padding: 10px 15px; border-radius: 20px; cursor: pointer; transition: background-color 0.2s; }
        .message-form button:hover { background-color: #0056b3; }
    </style>
</head>
<body>

<div class="chat-box">
    <div class="chat-header">
        <a href="chat_list.php" title="ወደ ውይይት ዝርዝር ተመለስ"><i class="fas fa-arrow-left"></i></a>
        <h4>
            ውይይት ከ: **<?php echo htmlspecialchars($partner_name); ?>**
            <span class="partner-type-badge">(<?php echo htmlspecialchars($partner['user_type']); ?>)</span>
        </h4>
    </div>
    
    <div class="message-history" id="message-history">
        <?php if ($result_messages->num_rows > 0): ?>
            <?php while($message = $result_messages->fetch_assoc()): 
                $is_sent = ($message['sender_id'] == $user_id);
            ?>
                <div class="message <?php echo $is_sent ? 'sent' : 'received'; ?>">
                    <?php echo nl2br(htmlspecialchars($message['message'])); ?>
                    <div class="timestamp"><?php echo date('H:i, M d', strtotime($message['sent_at'])); ?></div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p style="text-align: center; color: #888; padding-top: 20px;">ውይይት ይጀምሩ።</p>
        <?php endif; ?>
    </div>
    
    <div class="message-form">
        <form action="process_chat.php" method="POST" style="width: 100%; display: flex;">
            <input type="hidden" name="receiver_id" value="<?php echo $partner_id; ?>">
            <input type="text" name="message" placeholder="መልዕክት ይጻፉ..." required autocomplete="off">
            <button type="submit" title="መልዕክት ላክ"><i class="fas fa-paper-plane"></i></button>
        </form>
    </div>
</div>

<script>
    // ገጹ ሲጫን የመልዕክቱን ታሪክ ወደ ታች ማውረድ
    const history = document.getElementById('message-history');
    history.scrollTop = history.scrollHeight;
</script>

</body>
</html>
<?php $conn->close(); ?>