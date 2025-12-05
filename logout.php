<?php
// Session እንጀምር
session_start();
 
// ሁሉንም የ session variables ባዶ ማድረግ
$_SESSION = array();
 
// sessionን ሙሉ በሙሉ ማጥፋት
session_destroy();
 
// ወደ መግቢያ ገጽ መምራት
header("location: login.html");
exit;
?>