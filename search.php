<?php
require_once 'includes/db.php';

// Fetch distinct cities for dropdowns
$cityQuery = "SELECT DISTINCT from_city FROM routes UNION SELECT DISTINCT to_city FROM routes";
$cityResult = $conn->query($cityQuery);

$cities = [];
while ($row = $cityResult->fetch_assoc()) {
    $cities[] = $row['from_city'];
}

// Handle form submission
$from = isset($_GET['from']) ? $_GET['from'] : '';
$to = isset($_GET['to']) ? $_GET['to'] : '';
$date = isset($_GET['date']) ? $_GET['date'] : '';
$return_date = isset($_GET['return_date']) ? $_GET['return_date'] : '';
$bus_type = isset($_GET['bus_type']) ? $_GET['bus_type'] : '';

$result = null;

if ($from && $to && $date) {
    $sql = "SELECT routes.id AS route_id, routes.date, routes.time, 
                   buses.bus_name, buses.type, buses.total_seats 
            FROM routes 
            JOIN buses ON routes.bus_id = buses.id 
            WHERE routes.from_city = ? AND routes.to_city = ? AND routes.date = ?";

    if ($bus_type != '') {
        $sql .= " AND buses.type = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssss", $from, $to, $date, $bus_type);
    } else {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $from, $to, $date);
    }

    $stmt->execute();
    $result = $stmt->get_result();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Search Buses</title>
  <style>
    body { font-family: Arial; margin: 20px; background: #f4f4f4; }
    form { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 0 10px #ccc; }
    select, input { padding: 8px; margin-bottom: 10px; width: 100%; }
    button { padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; }
    table { border-collapse: collapse; width: 100%; margin-top: 20px; }
    th, td { border: 1px solid #ccc; padding: 10px; text-align: center; }
    th { background: #007bff; color: white; }
  </style>
</head>
<body>

<h2>🔍 Search Buses</h2>

<form method="GET" action="">
  <label>From:</label>
  <select name="from" required>
    <option value="">-- Select City --</option>
    <?php foreach ($cities as $city): ?>
      <option value="<?= $city ?>" <?= ($from == $city) ? 'selected' : '' ?>><?= $city ?></option>
    <?php endforeach; ?>
  </select>

  <label>To:</label>
  <select name="to" required>
    <option value="">-- Select City --</option>
    <?php foreach ($cities as $city): ?>
      <option value="<?= $city ?>" <?= ($to == $city) ? 'selected' : '' ?>><?= $city ?></option>
    <?php endforeach; ?>
  </select>

  <label>Journey Date:</label>
  <input type="date" name="date" value="<?= $date ?>" required>

  <label>Return Date (Optional):</label>
  <input type="date" name="return_date" value="<?= $return_date ?>">

  <label>Bus Type:</label>
  <select name="bus_type">
    <option value="">Any</option>
    <option value="AC" <?= ($bus_type == 'AC') ? 'selected' : '' ?>>AC</option>
    <option value="Non-AC" <?= ($bus_type == 'Non-AC') ? 'selected' : '' ?>>Non-AC</option>
  </select>

  <button type="submit">Search</button>
</form>

<?php if ($result): ?>
  <h3>Available Buses</h3>
  <?php if ($result->num_rows > 0): ?>
    <table>
      <tr>
        <th>Bus</th>
        <th>Type</th>
        <th>Time</th>
        <th>Total Seats</th>
        <th>Action</th>
      </tr>
      <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
          <td><?= $row['bus_name'] ?></td>
          <td><?= $row['type'] ?></td>
          <td><?= $row['time'] ?></td>
          <td><?= $row['total_seats'] ?></td>
          <td>
            <form action="booking.php" method="GET">
              <input type="hidden" name="route_id" value="<?= $row['route_id'] ?>">
              <input type="hidden" name="date" value="<?= $row['date'] ?>">
              <button type="submit">Book Now</button>
            </form>
          </td>
        </tr>
      <?php endwhile; ?>
    </table>
  <?php else: ?>
    <p>No buses found for your selection.</p>
  <?php endif; ?>
<?php endif; ?>

</body>
</html>
