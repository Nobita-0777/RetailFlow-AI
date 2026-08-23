<?php
// Clear any bad sessions
if (isset($_GET['clear'])) {
    session_start();
    session_destroy();
    echo "Session cleared. <a href='pages/login.php'>Go to Login</a>";
    exit();
}

// Just redirect to login
header("Location: pages/login.php");
exit();
?>