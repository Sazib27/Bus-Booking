<?php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    echo "Please login first.";
    exit();
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $complaint = $_POST['complaint'];
    $stmt = $conn->prepare("INSERT INTO complaints (user_id, complaint, created_at) VALUES (?, ?, NOW())");
    $stmt->bind_param("is", $user_id, $complaint);

    if ($stmt->execute()) {
        echo "Complaint submitted successfully!";
    } else {
        echo "Error submitting complaint.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>Complaints</title>
</head>
<body>
  <h2>Submit Complaint</h2>
  <form method="post">
    <textarea name="complaint" rows="5" cols="40" required></textarea><br><br>
    <button type="submit">Submit</button>
  </form>
</body>
</html>
