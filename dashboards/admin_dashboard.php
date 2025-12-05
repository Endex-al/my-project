<?php
require '../includes/db.php';
session_start();

// የደህንነት ማረጋገጫ: አድሚን መሆኑን ማረጋገጥ
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== TRUE || $_SESSION['user_type'] !== 'admin') {
    header("location: ../login.html");
    exit;
}

$admin_full_name = $_SESSION['full_name'];

// 1. እስካሁን ያልተረጋገጡ ተጠቃሚዎችን ማምጣት
$sql_unverified = "SELECT id, user_type, full_name, phone_number, national_id, created_at FROM users WHERE is_verified = 0 ORDER BY created_at ASC";
$result_unverified = $conn->query($sql_unverified);

// 2. አጠቃላይ ስታትስቲክስ ማምጣት
$total_users_query = $conn->query("SELECT COUNT(id) AS total FROM users");
$total_transactions_query = $conn->query("SELECT COUNT(id) AS total FROM transactions");

$total_users = $total_users_query->fetch_assoc()['total'];
$total_transactions = $total_transactions_query->fetch_assoc()['total'];

?>
<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>አድሚን ዳሽቦርድ | Ethio Agri-Trade</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .dashboard-container { display: flex; min-height: 100vh; }
        .sidebar { width: 250px; background-color: #1a237e; color: white; padding-top: 20px; }
        .sidebar h2 { text-align: center; margin-bottom: 30px; color: #ffc107; }
        .sidebar ul { list-style: none; padding: 0; }
        .sidebar ul li a { display: block; padding: 15px 20px; color: white; text-decoration: none; border-left: 5px solid transparent; transition: all 0.3s ease; }
        .sidebar ul li a:hover, .sidebar ul li a.active { background-color: #2c3e50; border-left: 5px solid #ffc107; }
        .main-content { flex-grow: 1; padding: 40px; background-color: #f4f7f6; }
        .stats-card { background-color: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); margin-bottom: 30px; text-align: center; }
        .stats-container { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 40px; }
        .stats-card h4 { color: #1a237e; margin-top: 0; }
        .stats-card p { font-size: 2em; font-weight: 700; color: #ffc107; }
        
        .table-container { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #ddd; font-size: 14px; }
        th { background-color: #1a237e; color: white; }
        .btn-verify { background-color: #28a745; color: white; border: none; padding: 8px 12px; border-radius: 5px; cursor: pointer; }
        .btn-verify:hover { background-color: #218838; }
    </style>
</head>
<body>

<div class="dashboard-container">
    <aside class="sidebar">
        <h2>አግሪ-ንግድ</h2>
        <p style="text-align: center; color: #a0a0a0; margin-bottom: 20px;">አድሚን ፓነል</p>
        <ul>
            <li><a href="admin_dashboard.php" class="active"><i class="fas fa-home"></i> ዋና ገጽ</a></li>
            <li><a href="#unverified"><i class="fas fa-users-cog"></i> ተጠቃሚዎችን አረጋግጥ</a></li>
            <li><a href="#transactions"><i class="fas fa-receipt"></i> ግብይቶች</a></li>
            <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> ውጣ</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <div class="welcome-header">
            <h1>እንኳን ደህና መጡ፣ አድሚን <?php echo htmlspecialchars($admin_full_name); ?>!</h1>
            <p>የመድረኩን እንቅስቃሴ ከዚህ በታች ይከታተሉ።</p>
        </div>
        
        <div class="stats-container">
            <div class="stats-card">
                <h4>አጠቃላይ ተጠቃሚዎች</h4>
                <p><?php echo $total_users; ?></p>
            </div>
            <div class="stats-card">
                <h4>ጠቅላላ ግብይቶች</h4>
                <p><?php echo $total_transactions; ?></p>
            </div>
            <div class="stats-card">
                <h4>ያልተረጋገጡ ተጠቃሚዎች</h4>
                <p><?php echo $result_unverified->num_rows; ?></p>
            </div>
        </div>

        <section id="unverified" class="table-container">
            <h3 style="color: #ffc107;"><i class="fas fa-user-times"></i> ለማረጋገጥ በመጠባበቅ ላይ ያሉ ተጠቃሚዎች</h3>
            
            <?php if ($result_unverified->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>ሙሉ ስም</th>
                        <th>የተጠቃሚ አይነት</th>
                        <th>ስልክ ቁጥር</th>
                        <th>ብሔራዊ መታወቂያ</th>
                        <th>የተመዘገቡበት ቀን</th>
                        <th>ድርጊት</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($user = $result_unverified->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $user['id']; ?></td>
                        <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($user['user_type']); ?></td>
                        <td><?php echo htmlspecialchars($user['phone_number']); ?></td>
                        <td><?php echo htmlspecialchars($user['national_id']); ?></td>
                        <td><?php echo date('Y-m-d', strtotime($user['created_at'])); ?></td>
                        <td>
                            <form action="admin_process.php" method="POST">
                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                <input type="hidden" name="action" value="verify">
                                <button type="submit" class="btn-verify">አረጋግጥ</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
                <p style="text-align: center; padding: 30px;">ሁሉም ተጠቃሚዎች ተረጋግጠዋል።</p>
            <?php endif; ?>
        </section>
        
    </main>
</div>

</body>
</html>
<?php $conn->close(); ?>