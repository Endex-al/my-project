<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== TRUE) {
    header("location: ../login.html");
    exit;
}

if (!isset($_GET['transaction_id']) || !isset($_GET['amount']) || !isset($_GET['redirect_to'])) {
    $redirect = ($_SESSION['user_type'] == 'trader') ? 'trader_dashboard.php' : 'consumer_dashboard.php';
    header("location: {$redirect}");
    exit;
}

$transaction_id = intval($_GET['transaction_id']);
$amount = floatval($_GET['amount']);
$redirect_to = htmlspecialchars($_GET['redirect_to']); 
$user_phone = $_SESSION['phone_number']; // የተጠቃሚውን ስልክ ቁጥር ከሴሽን እንይዛለን
?>

<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <title>ክፍያ ምርጫ | Ethio Agri-Trade</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .payment-container {
            max-width: 500px; margin: 50px auto; padding: 30px; background: white; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); text-align: center;
        }
        .payment-option {
            padding: 20px; margin-bottom: 15px; border-radius: 8px; cursor: pointer; transition: transform 0.2s; border: 2px solid transparent; text-decoration: none; display: block;
        }
        .payment-option:hover { transform: translateY(-3px); box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
        .telebirr { background-color: #d8f1e0; border-color: #28a745; color: #34495e; }
        .cbebirr { background-color: #e0e5ff; border-color: #007bff; color: #34495e; }
        .cash { background-color: #fcf8e3; border-color: #f39c12; color: #34495e; }
        .option-title { font-size: 1.2em; font-weight: 700; margin-top: 5px; }
        .amount-display { font-size: 2em; color: #dc3545; margin: 20px 0; font-weight: 800; }
        
        /* Modal Styles */
        .modal {
            display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.4);
        }
        .modal-content {
            background-color: #fefefe; margin: 10% auto; padding: 30px; border: 1px solid #888; width: 90%; max-width: 400px; border-radius: 10px; text-align: left;
        }
        .close-btn { color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer; }
        .close-btn:hover { color: #000; }
        .form-group label { display: block; margin-top: 10px; font-weight: 600; }
        .form-group input { width: 95%; padding: 10px; margin-top: 5px; border: 1px solid #ccc; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="payment-container">
        <h2>ክፍያ ይምረጡ</h2>
        <p>የግዢ ቁጥር: <strong>#<?php echo $transaction_id; ?></strong></p>
        <div class="amount-display"><?php echo number_format($amount, 2); ?> ብር</div>
        
        <p style="color: #6c757d;">ክፍያ ለመፈጸም የሚፈልጉትን ዘዴ ይምረጡ።</p>

        <div class="payment-option telebirr" onclick="openPaymentModal('Telebirr', '<?php echo $user_phone; ?>')">
            <i class="fas fa-mobile-alt fa-3x" style="color: #28a745;"></i>
            <div class="option-title">ቴሌብር (Telebirr)</div>
            <p style="font-size: 0.9em;">የቴሌብር አካውንትዎን በመጠቀም ይክፈሉ።</p>
        </div>

        <div class="payment-option cbebirr" onclick="openPaymentModal('CBEBirr', '<?php echo $user_phone; ?>')">
            <i class="fas fa-university fa-3x" style="color: #007bff;"></i>
            <div class="option-title">ሲቢኢ ብር (CBE Birr)</div>
            <p style="font-size: 0.9em;">የሲቢኢ ባንክ አካውንትዎን በመጠቀም ይክፈሉ።</p>
        </div>

        <a href="process_payment.php?transaction_id=<?php echo $transaction_id; ?>&method=Cash&redirect_to=<?php echo $redirect_to; ?>" class="payment-option cash">
            <i class="fas fa-money-bill-wave fa-3x" style="color: #f39c12;"></i>
            <div class="option-title">ገንዘብ በአካል (Cash on Delivery)</div>
            <p style="font-size: 0.9em;">ክፍያውን ምርቱ ሲደርስዎ ይፈጽሙ።</p>
        </a>
    </div>

    <div id="paymentModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" onclick="closePaymentModal()">&times;</span>
            <h3 id="modalTitle">ክፍያ ማስፈጸሚያ</h3>
            <p style="margin-top: 10px;">ጠቅላላ የሚከፈል መጠን: <strong><?php echo number_format($amount, 2); ?> ብር</strong></p>
            
            <form id="paymentForm" method="GET" action="process_payment.php">
                <input type="hidden" name="transaction_id" value="<?php echo $transaction_id; ?>">
                <input type="hidden" name="redirect_to" value="<?php echo $redirect_to; ?>">
                <input type="hidden" name="method" id="paymentMethodInput">

                <div class="form-group">
                    <label for="phoneNumber">የሞባይል ስልክ ቁጥር:</label>
                    <input type="text" id="phoneNumber" name="phone_number" required>
                </div>

                <div class="form-group">
                    <label for="pinCode">የይለፍ ቃል / PIN:</label>
                    <input type="password" id="pinCode" name="pin_code" required>
                </div>

                <button type="submit" class="btn btn-order" style="background-color: #28a745; margin-top: 20px;">ክፍያ አስፈጽም</button>
            </form>
        </div>
    </div>

    <script>
        const transactionAmount = <?php echo $amount; ?>;

        function openPaymentModal(methodName, userPhoneNumber) {
            document.getElementById('modalTitle').textContent = `${methodName} ክፍያ ማስፈጸሚያ`;
            document.getElementById('paymentMethodInput').value = methodName;
            
            // የተመዘገበውን ስልክ ቁጥር ወደ ፎርሙ ማስገባት
            document.getElementById('phoneNumber').value = userPhoneNumber; 
            document.getElementById('pinCode').value = ''; // PINን ማጽዳት
            
            document.getElementById('paymentModal').style.display = 'block';
        }

        function closePaymentModal() {
            document.getElementById('paymentModal').style.display = 'none';
        }

        // Modalን ከማያ ገጹ ውጪ ሲጫኑ መዝጋት
        window.onclick = function(event) {
            if (event.target == document.getElementById('paymentModal')) {
                closePaymentModal();
            }
        }
    </script>
</body>
</html>