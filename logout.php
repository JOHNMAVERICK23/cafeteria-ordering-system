<?php
session_start();
session_destroy();
header('Location: /cafeteria-ordering-system/pages/login.php');
exit();
?>