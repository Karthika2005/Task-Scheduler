<?php
// Include after config.php on any page that requires a logged-in user
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
?>