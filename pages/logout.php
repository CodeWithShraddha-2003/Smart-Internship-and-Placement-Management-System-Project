<?php
session_start();

// destroy session
session_unset();
session_destroy();

// redirect to main login page
header("Location: ../index.php");
exit;
?>