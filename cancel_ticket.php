<?php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    echo "Please login first.";
    exit();
}

$user_id = $_SESSION['user_id'];
$tran_id = $_GET['tran_id'] ?? null;

if (!$tran_id) {
    die("Invalid request.");
}

// Mark booking as cancelled
$stmt = $conn->prepare("UPDATE bookings SET payment_status='cancelled' WHERE tran_id=? AND user_id=?");
$stmt->bind_param("si", $tran_id, $user_id);

if ($stmt->execute()) {
    echo "Your ticket(s) have been cancelled successfully!";
} else {
    echo "Error cancelling ticket.";
}
echo "<br><a href='manage_booking.php'>Back to Manage Booking</a>";
?>
