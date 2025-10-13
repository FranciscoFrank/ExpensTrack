<?php
// logout.php - Вихід з системи
session_start();
session_destroy();
header('Location: login.php');
exit();
?>