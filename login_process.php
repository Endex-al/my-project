<?php
// Session እንጀምር - ይህ ተጠቃሚው ገብቷል/አልገባም የሚለውን ለመያዝ ወሳኝ ነው
session_start();

// የዳታቤዝ ግንኙነትን ማስገባት
require_once 'includes/db.php';

// ወደ ተለያዩ ገጾች ለመላክ የሚያገለግል function
function redirectUser($user_type) {
    switch ($user_type) {
        case 'admin':
            header("location: dashboards/admin_dashboard.php");
            break;
        case 'farmer':
            header("location: dashboards/farmer_dashboard.php");
            break;
        case 'trader':
            header("location: dashboards/trader_dashboard.php");
            break;
        case 'consumer':
            header("location: dashboards/consumer_dashboard.php");
            break;
        case 'transporter':
            header("location: dashboards/transporter_dashboard.php");
            break;
        default:
            header("location: login.html?error=type_not_found");
    }
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 1. ዳታዎችን መቀበል
    $phone_number = $conn->real_escape_string($_POST['phone']);
    $input_password = $_POST['password'];

    // 2. ተጠቃሚውን በስልክ ቁጥር መፈለግ
    $sql = "SELECT id, user_type, full_name, password FROM users WHERE phone_number = ?";
    
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        // የዳታቤዝ ስህተት
        $error_message = "የስርዓት ስህተት ተፈጥሯል።";
    } else {
        $stmt->bind_param("s", $phone_number);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            // 3. የይለፍ ቃሉን ማረጋገጥ
            if (password_verify($input_password, $user['password'])) {
                
                // 4. መግባት ተሳክቷል! Session መፍጠር
                $_SESSION['loggedin'] = TRUE;
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_type'] = $user['user_type'];
                $_SESSION['full_name'] = $user['full_name'];
                
                // 5. በተጠቃሚው አይነት መሰረት መምራት
                redirectUser($user['user_type']);
                
            } else {
                // የተሳሳተ የይለፍ ቃል
                $error_message = "የተሳሳተ የይለፍ ቃል!";
            }
        } else {
            // ስልክ ቁጥሩ አልተገኘም
            $error_message = "ስልክ ቁጥሩ በሲስተሙ ውስጥ አልተገኘም።";
        }
        $stmt->close();
    }
    $conn->close();

    // 6. ስህተት ካለ ወደ መግቢያ ገጹ መመለስ
    if (isset($error_message)) {
        // የጥያቄ መረጃውን በመጠቀም መልዕክቱን ማሳየት
        header("location: login.html?error=" . urlencode($error_message));
        exit;
    }

} else {
    // ቀጥታ መዳረሻ ሲኖር
    header("location: login.html");
    exit;
}
?>