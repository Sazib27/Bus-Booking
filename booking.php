<?php
session_start();
require_once 'includes/db.php';

// Get route ID and date
$route_id = $_GET['route_id'] ?? null;
$date = $_GET['date'] ?? null;

if (!$route_id || !$date) {
    die("Route or date not specified.");
}

// 🔁 Handle booking form
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['book'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $seat_nos = $_POST['seat_no']; // multiple seats (comma separated)

    if (!$seat_nos) {
        die("No seats selected.");
    }

    // ✅ Ensure user exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows > 0) {
        $user_id = $res->fetch_assoc()['id'];
    } else {
        $stmt2 = $conn->prepare("INSERT INTO users (name, email) VALUES (?, ?)");
        $stmt2->bind_param("ss", $name, $email);
        $stmt2->execute();
        $user_id = $stmt2->insert_id;
    }

    // ✅ Get price from DB
    $stmt = $conn->prepare("SELECT seat_price FROM routes WHERE id=?");
    $stmt->bind_param("i", $route_id);
    $stmt->execute();
    $price = $stmt->get_result()->fetch_assoc()['seat_price'] ?? 500;

    $tran_id = uniqid('bus_'); // one transaction ID for all seats
    $seat_array = explode(',', $seat_nos);

    // Insert multiple seats into DB
    $stmt = $conn->prepare("INSERT INTO bookings (user_id, route_id, seat_no, tran_id, payment_status) VALUES (?, ?, ?, ?, 'pending')");
    foreach ($seat_array as $seat) {
        $stmt->bind_param("iiis", $user_id, $route_id, $seat, $tran_id);
        $stmt->execute();
    }

    $total_amount = count($seat_array) * $price;

    // Save to session for payment
    $_SESSION['temp_booking'] = [
        'user_id' => $user_id,
        'name' => $name,
        'email' => $email,
        'seat_no' => $seat_nos,
        'route_id' => $route_id,
        'amount' => $total_amount,
        'tran_id' => $tran_id,
        'date' => $date
    ];

    header("Location: sslcommerz/init.php");
    exit();
}

// 🚌 Route details
$sql = "SELECT buses.total_seats, buses.bus_name, routes.time, routes.date, routes.seat_price
        FROM routes 
        JOIN buses ON routes.bus_id = buses.id 
        WHERE routes.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $route_id);
$stmt->execute();
$route = $stmt->get_result()->fetch_assoc();

$total_seats = $route['total_seats'] ?? 40;
$price_per_seat = $route['seat_price'] ?? 500;

// Already booked (only successful payments)
$sql2 = "SELECT seat_no FROM bookings WHERE route_id = ? AND payment_status = 'success'";
$stmt2 = $conn->prepare($sql2);
$stmt2->bind_param("i", $route_id);
$stmt2->execute();
$result2 = $stmt2->get_result();
$booked_seats = [];
while ($row = $result2->fetch_assoc()) {
    $booked_seats[] = $row['seat_no'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Book Your Seat</title>
  <style>
    body { font-family: Arial, sans-serif; text-align: center; }
    .bus-container { display: inline-block; background: #f9f9f9; padding: 20px; border-radius: 10px; }
    .row { display: flex; justify-content: center; margin: 5px 0; }
    .seat {
        width: 40px; height: 40px; margin: 5px; 
        border-radius: 5px; cursor: pointer; line-height: 40px;
        text-align: center; font-weight: bold; color: white;
    }
    .available { background: green; }
    .reserved { background: red; cursor: not-allowed; }
    .selected { background: orange; }
    .driver { width: 80px; height: 40px; margin: 10px auto; background: gray; border-radius: 5px; line-height: 40px; color: white; font-weight: bold; }
    .legend { margin-top: 20px; }
    .legend span { display: inline-block; width: 20px; height: 20px; margin: 0 5px; border-radius: 3px; }
  </style>
</head>
<body>
  <h2>Bus: <?= $route['bus_name'] ?> | Time: <?= $route['time'] ?> | Date: <?= $route['date'] ?></h2>

  <form method="POST" id="bookingForm">
    <label>Your Name:<br><input type="text" name="name" required></label><br>
    <label>Email:<br><input type="email" name="email" required></label><br><br>

    <div class="bus-container">
      <div class="driver">Driver</div>
      <?php
      $cols = 4; // 2 left + aisle + 2 right
      $seatLabels = range(1, $total_seats);

      foreach (array_chunk($seatLabels, $cols) as $rowSeats) {
          echo "<div class='row'>";
          foreach ($rowSeats as $seat) {
              $class = in_array($seat, $booked_seats) ? "reserved" : "available";
              echo "<div class='seat $class' data-seat='$seat'>$seat</div>";
          }
          echo "</div>";
      }
      ?>
    </div>

    <div class="legend">
      <span style="background:green;"></span> Available 
      <span style="background:red;"></span> Reserved 
      <span style="background:orange;"></span> Selected
    </div>

    <input type="hidden" name="seat_no" id="seatInput">
    <br>
    <p><strong>Selected Seats:</strong> <span id="selectedSeats">None</span></p>
    <p><strong>Total:</strong> ৳<span id="totalPrice">0</span></p>

    <button type="submit" name="book">Proceed to Payment</button>
  </form>

  <script>
    const seats = document.querySelectorAll('.seat.available');
    const selectedSeatsEl = document.getElementById('selectedSeats');
    const seatInput = document.getElementById('seatInput');
    const totalPriceEl = document.getElementById('totalPrice');
    const pricePerSeat = <?= $price_per_seat ?>;

    let selectedSeats = [];

    seats.forEach(seat => {
      seat.addEventListener('click', () => {
        const seatNo = seat.getAttribute('data-seat');
        if (selectedSeats.includes(seatNo)) {
          selectedSeats = selectedSeats.filter(s => s !== seatNo);
          seat.classList.remove('selected');
          seat.classList.add('available');
        } else {
          selectedSeats.push(seatNo);
          seat.classList.remove('available');
          seat.classList.add('selected');
        }
        seatInput.value = selectedSeats.join(',');
        selectedSeatsEl.textContent = selectedSeats.length ? selectedSeats.join(', ') : 'None';
        totalPriceEl.textContent = selectedSeats.length * pricePerSeat;
      });
    });
  </script>
</body>
</html>
