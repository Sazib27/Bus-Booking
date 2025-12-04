<?php
session_start();
require_once 'includes/db.php';

/* ----------------------------------------------------
   DELETE REMEMBER ME TOKEN (For Users)
---------------------------------------------------- */
if (isset($_SESSION['user_id'])) {

    $stmt = $conn->prepare("UPDATE users SET remember_token = NULL WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();

    // Delete cookies
    setcookie("remember_user", "", time() - 3600, "/");
    setcookie("remember_token", "", time() - 3600, "/");
}

/* ----------------------------------------------------
   DELETE REMEMBER ME TOKEN (For Admins)
---------------------------------------------------- */
if (isset($_SESSION['admin_id'])) {

    $stmt = $conn->prepare("UPDATE admin_users SET remember_token = NULL WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['admin_id']);
    $stmt->execute();

    // Delete cookies
    setcookie("remember_admin", "", time() - 3600, "/");
    setcookie("admin_token", "", time() - 3600, "/");
}

/* ----------------------------------------------------
   DESTROY SESSION
---------------------------------------------------- */
session_unset();
session_destroy();

/* ----------------------------------------------------
   REDIRECT
---------------------------------------------------- */
header("Location: index.php");
exit();
