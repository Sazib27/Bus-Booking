<?php
session_start();
require_once 'includes/db.php';
?>
<?php if (isset($_SESSION['flash'])): ?>
    <?php 
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']); // show once only
    ?>
    <div class="flash-message <?= $flash['type'] ?>">
        <?= htmlspecialchars($flash['message']) ?>
    </div>
<?php endif; ?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Bus Booking System</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="assets/style.css">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
   <style>
    .search-results {
      background: rgba(255, 255, 255, 0.97);
      padding: 20px;
      border-radius: 8px;
      margin-top: 25px;
      width: 90%;
      max-width: 900px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
      animation: fadeIn 0.3s ease-in-out;
    }
    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(-10px); }
      to { opacity: 1; transform: translateY(0); }
    }
    .search-results table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 10px;
      font-size: 15px;
    }
    .search-results th, .search-results td {
      border: 1px solid #ddd;
      padding: 8px;
      text-align: center;
    }
    .search-results th {
      background: #007bff;
      color: white;
    }
    .search-results button {
      padding: 5px 10px;
      background: #007bff;
      border: none;
      color: white;
      border-radius: 4px;
      cursor: pointer;
      transition: 0.2s;
    }
    .search-results button:hover {
      background: #0056b3;
    }
  </style>
</head>
<body>

<script>
    // Auto fade out after 3s
    setTimeout(() => {
        const flash = document.querySelector('.flash-message');
        if (flash) {
            flash.style.opacity = '0';
            setTimeout(() => flash.remove(), 1000); // remove after fade
        }
    }, 3000);
</script>




<!-- Navbar -->
<header class="navbar">
  <div class="nav-container">
    <!-- Logo -->
    <a href="index.php" class="logo">
      <img src="assets/images/logo1.png" alt="Logo">
    </a>

    <!-- Menu -->
    <nav class="menu">
      <a href="search.php"><i class="fa-solid fa-bus"></i> Bus</a>
      <a href="#"><i class="fa-solid fa-ship"></i> Ship</a>
      <a href="#"><i class="fa-solid fa-hotel"></i> Hotel</a>
      <a href="#"><i class="fa-solid fa-bolt"></i> Flash Deals</a>
    </nav>

    <!-- Right Side -->
    <div class="nav-right">
      <a href="tel:01839606682" class="call-btn"><i class="fa-solid fa-phone"></i> 01839-606682</a>

      <?php if(isset($_SESSION['user_name'])): ?>
        <div class="dropdown">
          <button class="dropbtn"><i class="fa-solid fa-user"></i> <?= htmlspecialchars($_SESSION['user_name']); ?> ⬇</button>
          <div class="dropdown-content">
            <a href="user/dashboard.php"><i class="fa-solid fa-id-card"></i> My Profile</a>
            <a href="manage_booking.php"><i class="fa-solid fa-list"></i> Manage Booking</a>
            <a href="cancel_ticket.php"><i class="fa-solid fa-ban"></i> Cancel Ticket</a>
            <a href="complaints.php"><i class="fa-solid fa-comment-dots"></i> Complaints</a>
            <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Sign Out</a>
          </div>
        </div>
      <?php else: ?>
        <div class="dropdown">
          <button class="dropbtn"><i class="fa-solid fa-user"></i> Login / Sign Up</button>
          <div class="dropdown-content">
            <a href="login.php"><i class="fa-solid fa-right-to-bracket"></i> Login</a>
            <a href="register.php"><i class="fa-solid fa-user-plus"></i> Sign Up</a>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <!-- Hamburger Menu -->
    <button class="hamburger"><i class="fa-solid fa-bars"></i></button>
  </div>
</header>

<!-- Hero Section -->
<section class="hero">
  <div class="overlay"></div>

  <div class="search-box">
    <form method="GET" action="">
      <div class="form-row">
        <input type="text" name="from" placeholder="Going From" required value="<?= $_GET['from'] ?? '' ?>">
        <input type="text" name="to" placeholder="Going To" required value="<?= $_GET['to'] ?? '' ?>">
        <input type="date" name="journey_date" required value="<?= $_GET['journey_date'] ?? '' ?>">
        <input type="date" name="return_date" value="<?= $_GET['return_date'] ?? '' ?>">
        <button type="submit" class="search-btn"><i class="fa-solid fa-magnifying-glass"></i> Search Bus</button>
      </div>
    </form>

    <div class="trending">
      <h5><i class="fa-solid fa-fire"></i> Trending Searches</h5>
      <ul>
        <li><a href="?from=Dhaka&to=Chittagong&journey_date=<?= date('Y-m-d') ?>">Dhaka → Chittagong</a></li>
        <li><a href="?from=Dhaka&to=Coxs Bazar&journey_date=<?= date('Y-m-d') ?>">Dhaka → Cox’s Bazar</a></li>
        <li><a href="?from=Rajshahi&to=Dhaka&journey_date=<?= date('Y-m-d') ?>">Rajshahi → Dhaka</a></li>
        <li><a href="?from=Khulna&to=Dhaka&journey_date=<?= date('Y-m-d') ?>">Khulna → Dhaka</a></li>
      </ul>
    </div>

    <!-- ✅ Show search results here -->
    <?php
    if (isset($_GET['from'], $_GET['to'], $_GET['journey_date'])) {
        $from = trim($_GET['from']);
        $to = trim($_GET['to']);
        $date = $_GET['journey_date'];

        $sql = "SELECT routes.id AS route_id, routes.date, routes.time,
                       buses.bus_name, buses.type, buses.total_seats 
                FROM routes 
                JOIN buses ON routes.bus_id = buses.id 
                WHERE routes.from_city = ? AND routes.to_city = ? AND routes.date = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $from, $to, $date);
        $stmt->execute();
        $result = $stmt->get_result();
    ?>
      <div class="search-results">
        <h3><i class="fa-solid fa-bus"></i> Available Buses: <?= htmlspecialchars($from) ?> → <?= htmlspecialchars($to) ?></h3>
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
                <td><?= htmlspecialchars($row['bus_name']) ?></td>
                <td><?= htmlspecialchars($row['type']) ?></td>
                <td><?= htmlspecialchars($row['time']) ?></td>
                <td><?= htmlspecialchars($row['total_seats']) ?></td>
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
          <p style="color:#e74c3c;">No buses found for your search.</p>
        <?php endif; ?>
      </div>
    <?php } ?>
  </div>
</section>


<!-- Flash Deals -->
<section class="flash-deals">
  <h2><i class="fa-solid fa-bolt"></i> Flash Deals</h2>
  <div class="carousel-container">
    <div class="carousel-track">
      <div class="deal-card">
        <img src="assets/images/deal1.webp" alt="Deal 1">
        <div class="deal-info">
          <h3>BDT 400 Discount on Doel Express</h3>
          <p>Dhaka → Bandarban</p>
          <span class="price">Now: BDT 1400</span>
          <a href="search.php?from=Dhaka&to=Bandarban" class="btn">Book Now</a>
        </div>
      </div>
      <div class="deal-card">
        <img src="assets/images/deal2.webp" alt="Deal 2">
        <div class="deal-info">
          <h3>BDT 600 Discount on Doel Express</h3>
          <p>Dhaka → Cox’s Bazar</p>
          <span class="price">Now: BDT 1400</span>
          <a href="search.php?from=Dhaka&to=Coxs Bazar" class="btn">Book Now</a>
        </div>
      </div>
      <div class="deal-card">
        <img src="assets/images/deal3.webp" alt="Deal 3">
        <div class="deal-info">
          <h3>BDT 500 Discount on Doel Express</h3>
          <p>Dhaka → Chittagong</p>
          <span class="price">Now: BDT 1000</span>
          <a href="search.php?from=Dhaka&to=Chittagong" class="btn">Book Now</a>
        </div>
      </div>
      <div class="deal-card">
        <img src="assets/images/deal4.webp" alt="Deal 4">
        <div class="deal-info">
          <h3>BDT 500 Discount on Doel Express</h3>
          <p>Dhaka → Chittagong</p>
          <span class="price">Now: BDT 1000</span>
          <a href="search.php?from=Dhaka&to=Chittagong" class="btn">Book Now</a>
        </div>
      </div>
    </div>
    <button class="carousel-btn prev"><i class="fa-solid fa-chevron-left"></i></button>
    <button class="carousel-btn next"><i class="fa-solid fa-chevron-right"></i></button>
  </div>
</section>

<!-- Frequent Routes -->
<section class="frequent-routes">
  <h2><i class="fa-solid fa-road"></i> Frequently Traveled Routes</h2>
  <div class="route-container">
    <div class="route-card"><img src="assets/images/cox.jpg"><h3>Dhaka → Cox’s Bazar</h3></div>
    <div class="route-card"><img src="assets/images/rajshahi.jpg"><h3>Dhaka → Rajshahi</h3></div>
    <div class="route-card"><img src="assets/images/barisal.jpg"><h3>Dhaka → Barisal</h3></div>
  </div>
</section>

<!-- Popular Routes -->
<section class="popular-routes">
  <h2><i class="fa-solid fa-location-dot"></i> Popular Bus Routes</h2>
  <div class="routes-grid">
    <a href="search.php?from=Dhaka&to=Chittagong">Dhaka → Chittagong</a>
    <a href="search.php?from=Dhaka&to=Sylhet">Dhaka → Sylhet</a>
    <a href="search.php?from=Dhaka&to=Rajshahi">Dhaka → Rajshahi</a>
    <a href="search.php?from=Dhaka&to=Barisal">Dhaka → Barisal</a>
    <a href="search.php?from=Dhaka&to=Coxs Bazar">Dhaka → Cox’s Bazar</a>
    <a href="search.php?from=Rajshahi&to=Dhaka">Rajshahi → Dhaka</a>
    <a href="search.php?from=Chittagong&to=Dhaka">Chittagong → Dhaka</a>
    <a href="search.php?from=Khulna&to=Dhaka">Khulna → Dhaka</a>
  </div>
</section>

<!-- Footer -->
<footer class="footer">
  &copy; <?= date("Y"); ?> BusBooking. All Rights Reserved. | 
  <a href="#">Terms</a> | <a href="#">Privacy</a>
</footer>

<script>
  const track = document.querySelector(".carousel-track");
  const prevBtn = document.querySelector(".carousel-btn.prev");
  const nextBtn = document.querySelector(".carousel-btn.next");
  let index = 0;

  function updateCarousel() {
    const cardWidth = document.querySelector(".deal-card").offsetWidth + 20;
    track.style.transform = `translateX(${-index * cardWidth}px)`;
  }

  nextBtn.addEventListener("click", () => {
    if (index < track.children.length - 1) {
      index++;
    } else {
      index = 0;
    }
    updateCarousel();
  });

  prevBtn.addEventListener("click", () => {
    if (index > 0) {
      index--;
    } else {
      index = track.children.length - 1;
    }
    updateCarousel();
  });

  setInterval(() => {
    index = (index < track.children.length - 1) ? index + 1 : 0;
    updateCarousel();
  }, 4000);
  
  const hamburger = document.querySelector(".hamburger");
  const menu = document.querySelector(".menu");
  const navRight = document.querySelector(".nav-right");

  hamburger.addEventListener("click", () => {
    menu.classList.toggle("active");
    navRight.classList.toggle("active");
  });
</script>

<!-- <script>
  const hamburger = document.querySelector(".hamburger");
  const menu = document.querySelector(".menu");
  const navRight = document.querySelector(".nav-right");

  hamburger.addEventListener("click", () => {
    menu.classList.toggle("active");
    navRight.classList.toggle("active");
  });
</script> -->
<script>
  // Remove search params from URL after page load (so refresh won't trigger results)
  if (window.location.search.includes("from=") && performance.navigation.type !== 1) {
    const url = window.location.origin + window.location.pathname;
    window.history.replaceState({}, document.title, url);
  }
</script>
</body>
</html>
