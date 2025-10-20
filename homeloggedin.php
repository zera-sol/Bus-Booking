<?php
session_start();

if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit();
}
else if($_SESSION['role'] != 'user'){
    header("Location: login.php");
    exit();
}
// Assuming 'id' is the session variable set upon login
$user_logged_in = isset($_SESSION['id']);
$id = $_SESSION["id"];
require_once './database/database.php';

// Create an instance of the Database class
$database = new Database();
$conn = $database->conn;

$stmt = $conn->prepare("SELECT * FROM Users WHERE UserID = :userid");
$stmt->bindParam(':userid', $id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$username = $user['Username'];
$deposit = $user['Deposit'];

// Take username's first two letters, capitalize them, and store them in a variable called $initials
$initials = strtoupper(substr($username, 0, 2));
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Travel Express | Your Journey Starts Here</title>

  <!-- Bootstrap & Fonts -->
  <link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="./css/home.css">
</head>

<body>

  <!-- Sidebar (Mobile) -->
  <div class="sidebar" id="sidebar">
    <div class="sidebar-header">
      <div class="sidebar-avatar"><?php echo htmlspecialchars($initials); ?></div>
      <h5><?php echo htmlspecialchars($username ?? 'User'); ?></h5>
      <p>Balance: <?php echo htmlspecialchars($deposit); ?> ETB</p>
    </div>
    <a href="#">Home</a>
    <a href="booking.php">Book Ticket</a>
    <a href="#">Destinations</a>
    <a href="deposit.php">Deposit</a>
    <a href="edit-user.php">Profile</a>
    <a href="mybooking.php">My Bookings</a>
    <a href="logout.php" class="logout">Logout</a>
  </div>

  <div class="sidebar-overlay" id="sidebarOverlay"></div>

  <!-- Navbar -->
  <nav class="navbar navbar-expand-lg navbar-custom fixed-top">
    <!-- Sidebar Toggle Button for Mobile -->
    <button class="menu-btn" id="menuBtn">&#9776;</button>

    <a class="navbar-brand" href="#">Travel Express</a>

    <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
      <ul class="navbar-nav align-items-center">
        <li class="nav-item"><a class="nav-link" href="#">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="booking.php">Book Ticket</a></li>
        <li class="nav-item"><a class="nav-link" href="#">Destinations</a></li>

        <!-- Dropdown for desktop -->
        <li class="nav-item dropdown ml-3">
          <a
            class="nav-link dropdown-toggle d-flex align-items-center justify-content-center"
            href="#"
            id="userDropdown"
            role="button"
            data-toggle="dropdown"
            aria-haspopup="true"
            aria-expanded="false"
            style="border-radius: 50%; width: 45px; height: 45px; background-color: #007bff; color: white; font-weight: bold; text-align: center;"
          >
            <?php echo htmlspecialchars($initials); ?>
          </a>
          <div class="dropdown-menu dropdown-menu-right shadow" aria-labelledby="userDropdown">
            <div class="dropdown-item" href="#">Balance: <?php echo htmlspecialchars($deposit); ?> ETB</div>
            <a class="dropdown-item" href="deposit.php">Deposit</a>
            <a class="dropdown-item" href="edit-user.php">Profile</a>
            <a class="dropdown-item" href="mybooking.php">My Bookings</a>
            <div class="dropdown-divider"></div>
            <a class="dropdown-item text-danger" href="logout.php">Logout</a>
          </div>
        </li>
      </ul>
    </div>
  </nav>

  <!-- Hero -->
  <section class="hero">
    <div class="container">
      <h1>Explore Ethiopia with Comfort</h1>
      <p>Reliable buses, real-time tracking, and rewarding journeys with Travel Express.</p>
      <img src="https://static.vecteezy.com/system/resources/previews/026/977/278/large_2x/bus-of-a-beautiful-transportation-with-futuristic-design-ai-generated-photo.jpg" alt="Luxury Bus" />
    </div>
  </section>
  
   <!-- Features -->
  <section class="features">
    <div class="container">
      <h2>Why Travel With Us?</h2>
      <p class="lead">Experience the perfect blend of comfort, safety, and innovation.</p>
      <div class="row">
        <div class="col-md-4 mb-4">
          <div class="card feature-card">
            <img src="https://images.unsplash.com/photo-1503376780353-7e6692767b70" alt="Safety First" />
            <div class="card-body">
              <h5>Safe & Reliable</h5>
              <p>Your safety is our highest priority on every trip.</p>
            </div>
          </div>
        </div>
        <div class="col-md-4 mb-4">
          <div class="card feature-card">
            <img src="https://images.unsplash.com/photo-1500048993953-d23a436266cf" alt="Comfort" />
            <div class="card-body">
              <h5>Ultimate Comfort</h5>
              <p>Spacious seats, Wi-Fi, and charging ports for smooth travel.</p>
            </div>
          </div>
        </div>
        <div class="col-md-4 mb-4">
          <div class="card feature-card">
            <img src="images/smart-tracking.jpg" alt="Tracking" />
            <div class="card-body">
              <h5>Smart Tracking</h5>
              <p>Track your bus in real time with our GPS-powered app.</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Popular Destinations -->
  <section class="destinations">
    <div class="container">
      <h2>Popular Destinations</h2>
      <div class="row">
        <div class="col-md-4 mb-4">
          <div class="destination-card">
            <img src="https://upload.wikimedia.org/wikipedia/commons/1/1b/Addis_abeba_meskele_square_%28cropped%29.jpg" alt="Addis Ababa">
            <div class="destination-name">Addis Ababa</div>
          </div>
        </div>
        <div class="col-md-4 mb-4">
          <div class="destination-card">
            <img src="https://dynamic-media-cdn.tripadvisor.com/media/photo-o/15/59/a7/bd/l-hotel-domine-le-lac.jpg?w=1400&h=1400&s=1" alt="Hawassa">
            <div class="destination-name">Hawassa</div>
          </div>
        </div>
        <div class="col-md-4 mb-4">
          <div class="destination-card">
            <img src="https://borkena.com/wp-content/uploads/2024/03/Bahir-Dar-Security-Update.jpg" alt="Bahirdar">
            <div class="destination-name">Bahirdar</div>
          </div>
        </div>
      </div>
    </div>
  </section>


  <!-- Footer -->
  <footer class="footer">
    <div>
      <a href="#">About</a>
      <a href="#">Support</a>
      <a href="#">Terms</a>
      <a href="#">Privacy</a>
    </div>
    <p>&copy; 2025 Travel Express. All Rights Reserved.</p>
  </footer>

  <!-- Bootstrap JS -->
  <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>

  <!-- Sidebar Script -->
  <script>
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const menuBtn = document.getElementById('menuBtn');

    menuBtn.addEventListener('click', () => {
      sidebar.classList.toggle('active');
      overlay.classList.toggle('active');
    });

    overlay.addEventListener('click', () => {
      sidebar.classList.remove('active');
      overlay.classList.remove('active');
    });
  </script>
</body>
</html>

