<?php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    echo "Please login first.";
    exit();
}

$user_id = $_SESSION['user_id'];

$sql = "SELECT b.id, b.tran_id, GROUP_CONCAT(b.seat_no ORDER BY b.seat_no) AS seats, 
               r.from_city, r.to_city, r.date, r.time, bs.bus_name, b.payment_status
        FROM bookings b
        JOIN routes r ON b.route_id = r.id
        JOIN buses bs ON r.bus_id = bs.id
        WHERE b.user_id = ?
        GROUP BY b.tran_id, r.from_city, r.to_city, r.date, r.time, bs.bus_name, b.payment_status
        ORDER BY r.date DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html>
<head>
  <title>Manage Booking</title>
</head>
<body>
  <h2>Your Bookings</h2>
  <table border="1" cellpadding="8">
    <tr>
      <th>Bus</th><th>From</th><th>To</th><th>Date</th><th>Time</th><th>Seats</th><th>Status</th><th>Action</th>
    </tr>
    <?php while($row = $result->fetch_assoc()): ?>
      <tr>
        <td><?= $row['bus_name'] ?></td>
        <td><?= $row['from_city'] ?></td>
        <td><?= $row['to_city'] ?></td>
        <td><?= $row['date'] ?></td>
        <td><?= $row['time'] ?></td>
        <td><?= $row['seats'] ?></td>
        <td><?= ucfirst($row['payment_status']) ?></td>
        <td>
          <?php if($row['payment_status'] === 'success'): ?>
            <a href="cancel_ticket.php?tran_id=<?= $row['tran_id'] ?>">Cancel</a>
          <?php else: ?>
            N/A
          <?php endif; ?>
        </td>
      </tr>
    <?php endwhile; ?>
  </table>
</body>
</html>
