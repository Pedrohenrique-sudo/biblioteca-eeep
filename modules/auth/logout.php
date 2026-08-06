<?php
session_start();
session_destroy();
header('Location: http://localhost/biblioteca/modules/auth/login.php');
exit();
?>
