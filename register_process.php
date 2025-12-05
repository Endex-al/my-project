<?php
// 1. የዳታቤዝ ግንኙነትን ማስገባት
require_once 'includes/db.php';

// 2. HTTP POST ጥያቄን ብቻ መቀበል
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 3. ዳታዎችን መቀበል እና ማስከበር (Sanitization)
    $user_type = $conn->real_escape_string($_POST['user_type']);
    $full_name = $conn->real_escape_string($_POST['full_name']);
    $phone_number = $conn->real_escape_string($_POST['phone']);
    $national_id = $conn->real_escape_string($_POST['national_id']);
    
    // የይለፍ ቃሉን መመስጠር (Hash)
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // ለፋይሎች ማከማቻ ቦታ መወሰን
    $target_dir = "uploads/";
    
    // 4. የማንነት ማረጋገጫ ፋይሎችን ማስተዳደር (Advanced Feature)
    
    // ብሔራዊ መታወቂያ ፎቶ (ፊት)
    $id_front_path = '';
    if (isset($_FILES['id_front_photo']) && $_FILES['id_front_photo']['error'] == 0) {
        $id_front_path = $target_dir . basename($_FILES["id_front_photo"]["name"]);
        move_uploaded_file($_FILES["id_front_photo"]["tmp_name"], $id_front_path);
    }

    // ብሔራዊ መታወቂያ ፎቶ (ጀርባ)
    $id_back_path = '';
    if (isset($_FILES['id_back_photo']) && $_FILES['id_back_photo']['error'] == 0) {
        $id_back_path = $target_dir . basename($_FILES["id_back_photo"]["name"]);
        move_uploaded_file($_FILES["id_back_photo"]["tmp_name"], $id_back_path);
    }

    // የፊት ማረጋገጫ (Selfie) ፎቶ - (በFrontend JavaScript የተወሰደ ፎቶ መሆን አለበት)
    // እዚህ ጋር በ JavaScript የተወሰደው የፎቶ ዳታ (Base64) ይላካል ብለን እንገምታለን።
    // ለጊዜው Dummy File path እንጠቀም።
    $face_auth_path = $target_dir . "face_auth_" . time() . ".jpg";
    // ፎቶው ከፊት ለፊት ኮድ ከተላከ በኋላ የሚቀመጥበት ሎጂክ እዚህ ይገባል።
    
    // 5. ወደ `users` ጠረጴዛ ማስገባት
    $stmt = $conn->prepare("INSERT INTO users (user_type, full_name, phone_number, password, national_id, id_front_photo, id_back_photo, face_auth_image) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    
    // ***********************************************************************************
    // ⚠️ ማስታወሻ: የ 'face_auth_image' ዋጋ በአሁኑ ሰዓት ከእርስዎ HTML አይመጣም።
    // የፊት ለፊት ኮድ ካሜራውን ተጠቅሞ ምስሉን ወስዶ Base64 አድርጎ ወደዚህ መላክ ይኖርበታል።
    // ለጊዜው እኛ 'face_auth_path' የሚለውን ምናባዊ መንገድ እናስገባለን።
    // ***********************************************************************************

    $stmt->bind_param("ssssssss", 
        $user_type, 
        $full_name, 
        $phone_number, 
        $password, 
        $national_id, 
        $id_front_path, 
        $id_back_path,
        $face_auth_path // ይህ በኋላ የካሜራ ፎቶ መንገድ መሆን አለበት
    );

    if ($stmt->execute()) {
        $user_id = $conn->insert_id; // አዲስ የተመዘገበውን የተጠቃሚ ID መያዝ
        
        // 6. ገበሬ ከሆነ ወደ `farmers` ጠረጴዛ ተጨማሪ ማስገባት (Advanced Feature)
        if ($user_type === 'farmer') {
            $land_doc_num = $conn->real_escape_string($_POST['land_document']);
            
            // የመሬት ደብተር ፎቶ
            $land_photo_path = '';
            if (isset($_FILES['land_document_photo']) && $_FILES['land_document_photo']['error'] == 0) {
                $land_photo_path = $target_dir . basename($_FILES["land_document_photo"]["name"]);
                move_uploaded_file($_FILES["land_document_photo"]["tmp_name"], $land_photo_path);
            }
            
            $farmer_stmt = $conn->prepare("INSERT INTO farmers (user_id, land_document_number, land_document_photo) VALUES (?, ?, ?)");
            $farmer_stmt->bind_param("iss", $user_id, $land_doc_num, $land_photo_path);
            $farmer_stmt->execute();
            $farmer_stmt->close();
        }

        // 7. ስኬት! ወደ መግቢያ ገጽ መላክ
        header("location: login.html?success=1");
        exit;
        
    } else {
        // ስህተት ሲፈጠር
        echo "ERROR: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();

} else {
    // ቀጥታ መዳረሻ ሲኖር
    echo "ERROR: Direct access not allowed.";
}
?>