<?php
require_once 'includes/db.php';
session_start();

$route_id = $_GET['route_id'] ?? 0;

// Get already booked seats for that route
$stmt = $conn->prepare("SELECT seat_no FROM bookings WHERE route_id = ?");
$stmt->bind_param("i", $route_id);
$stmt->execute();
$result = $stmt->get_result();

$booked_seats = [];
while ($row = $result->fetch_assoc()) {
    $booked_seats[] = $row['seat_no'];
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>Select Your Seats</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      text-align: center;
      background: #f9f9f9;
      margin: 0;
      padding: 30px;
    }

    .seat-row {
      display: flex;
      justify-content: center;
      margin-bottom: 10px;
    }

    .seat {
      width: 45px;
      height: 45px;
      margin: 5px;
      border-radius: 5px;
      text-align: center;
      line-height: 45px;
      font-weight: bold;
      background-color: #eee;
      cursor: pointer;
      transition: 0.2s;
    }

    .seat:hover {
      background-color: #ccc;
    }

    .booked {
      background-color: red;
      color: white;
      cursor: not-allowed;
    }

    .selected {
      background-color: #4CAF50;
      color: white;
    }

    .legend {
      margin-top: 20px;
    }

    .legend span {
      display: inline-block;
      padding: 5px 10px;
      margin-right: 10px;
      border-radius: 4px;
      font-size: 14px;
    }

    .available { background-color: #eee; }
    .reserved { background-color: red; color: white; }
    .chosen   { background-color: #4CAF50; color: white; }

    button {
      margin-top: 20px;
      padding: 10px 20px;
      background-color: #007bff;
      border: none;
      color: white;
      border-radius: 4px;
      cursor: pointer;
      font-size: 16px;
    }

    button:hover {
      background-color: #0056b3;
    }
  </style>
</head>
<body>

<h2>🪑 Select Your Seats</h2>

<form action="booking.php" method="POST" onsubmit="return confirmSelection();">
  <input type="hidden" name="route_id" value="<?= $route_id ?>">
  <input type="hidden" name="selected_seats" id="selected_seats">

  <div id="seat-layout">
    <?php
    $total_seats = 40;
    for ($i = 1; $i <= $total_seats; $i++):
        if (($i - 1) % 4 === 0) echo "<div class='seat-row'>";
        $booked = in_array($i, $booked_seats) ? 'booked' : '';
        echo "<div class='seat $booked' data-seat='$i'>$i</div>";
        if ($i % 4 === 0) echo "</div>";
    endfor;
    ?>
  </div>

  <div class="legend">
    <span class="available">Available</span>
    <span class="reserved">Reserved</span>
    <span class="chosen">Selected</span>
  </div>

  <button type="submit">Confirm Booking</button>
</form>

<script>
  const seatElements = document.querySelectorAll('.seat:not(.booked)');
  const selectedSeats = [];

  seatElements.forEach(seat => {
    seat.addEventListener('click', () => {
      const seatNo = seat.dataset.seat;

      if (seat.classList.contains('selected')) {
        seat.classList.remove('selected');
        const index = selectedSeats.indexOf(seatNo);
        if (index !== -1) selectedSeats.splice(index, 1);
      } else {
        seat.classList.add('selected');
        selectedSeats.push(seatNo);
      }
    });
  });

  function confirmSelection() {
    if (selectedSeats.length === 0) {
      alert("Please select at least one seat.");
      return false;
    }
    document.getElementById('selected_seats').value = selectedSeats.join(',');
    return true;
  }
</script>
</body>
</html>
