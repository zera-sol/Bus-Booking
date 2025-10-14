<?php
session_start();
require_once './database/database.php';

// Check if the user is logged in
if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit();
} else if ($_SESSION['role'] != 'user') {
    header("Location: login.php");
    exit();
}

// Retrieve the username from the session
$id = $_SESSION['id'];

// Create an instance of the Database class
$database = new Database();
$conn = $database->conn;


$stmt = $conn->prepare("SELECT * FROM Users WHERE UserID = :userid");
$stmt->bindParam(':userid', $id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$username = $user['Username'];
$email = $user["Email"];
$phone = $user["Phone"];
$deposit = $user["Deposit"];
$Name = $user["Name"];

// Take username's first two letters, capitalize them, and store them in a variable called $initials
$initials = strtoupper(substr($username, 0, 2));

// Handle the cancellation request
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bookingID'])) {
    $bookingID = $_POST['bookingID'];

    // Update the PaymentStatus to 'cancelled'
    $query = "UPDATE bookings SET PaymentStatus = 'cancelled' WHERE BookingID = :bookingID AND UserID = :userID";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':bookingID', $bookingID);
    $stmt->bindParam(':userID', $id);

    if ($stmt->execute()) {
        $message = "Your cancellation process is ongoing. Please wait for some time until approval.";
    } else {
        $message = "Failed to cancel booking. Please try again.";
    }
}

// Retrieve all bookings for the logged-in user with paymentStatus = 'paid'
$query = "
   SELECT 
    b.BookingID, 
    b.DepartureDate, 
    b.SeatNumber, 
    r.Source, 
    r.Destination, 
    r.Cost, 
    r.DriverName, 
    u.Name,
    bs.PlateNumber
FROM 
    bookings b
JOIN 
    routes r ON b.RouteID = r.RouteID
JOIN 
    Users u ON b.UserID = u.UserID
JOIN 
    buses bs ON r.BusID = bs.BusID
WHERE 
    b.UserID = :userID 
    AND b.PaymentStatus = 'paid'
ORDER BY 
    b.BookingID DESC

";
$stmt = $conn->prepare($query);
$stmt->bindParam(':userID', $id);
$stmt->execute();

$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

function calculateDaysLeft($departureDate) {
    $currentDate = new DateTime();
    $departureDate = new DateTime($departureDate);
    $interval = $currentDate->diff($departureDate);
    return $interval->format('%r%a'); // Returns the difference in days with a sign
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>My Bookings | Travel Express</title>
  <link
    href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css"
    rel="stylesheet"
  />
  <link
    href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap"
    rel="stylesheet"
  />
  <style>
    * {
      box-sizing: border-box;
    }

    html, body {
      height: 100%;
    }

    body {
      font-family: "Poppins", sans-serif;
      background-color: #f9fafc;
      overflow-x: hidden;
      padding-top: 80px; /* Space for fixed navbar */
      display: flex;
      flex-direction: column;
      min-height: 100vh; /* Full viewport height */
    }

    main {
      flex: 1;
    }

    /* Navbar */
    .navbar-custom {
      background-color: #ffffff;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
      padding: 1rem 2rem;
      z-index: 1000;
    }

    .navbar-brand {
      font-weight: 700;
      color: #007bff !important;
      font-size: 1.5rem;
    }

    .navbar-nav .nav-link {
      font-weight: 500;
      color: #555;
      margin-right: 1rem;
      transition: color 0.3s ease;
    }

    .navbar-nav .nav-link:hover {
      color: #007bff;
    }

    /* Bookings Section */
    .hero-section {
      text-align: center;
      margin-top: 20px;
      margin-bottom: 30px;
    }

    .hero-section h1 {
      font-weight: 700;
      color: #007bff;
      margin-bottom: 10px;
    }

    .booking-card {
      background: #ffffff;
      border-radius: 15px;
      padding: 1.8rem;
      margin-bottom: 1.5rem;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .booking-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 6px 20px rgba(0, 0, 0, 0.12);
    }

    .booking-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      border-bottom: 1px solid #eee;
      padding-bottom: 10px;
      margin-bottom: 15px;
    }

    .booking-header h5 {
      font-weight: 600;
      color: #333;
    }

    .booking-status {
      font-size: 0.9rem;
      font-weight: 600;
      padding: 4px 10px;
      border-radius: 8px;
      color: white;
    }

    .booking-status.active {
      background-color: #28a745;
    }

    .booking-status.expired {
      background-color: #dc3545;
    }

    .booking-info p {
      margin: 0.3rem 0;
      color: #555;
    }

    .booking-info span {
      font-weight: 600;
      color: #333;
    }

    .cancel-button {
      background-color: #dc3545;
      color: white;
      border: none;
      border-radius: 8px;
      padding: 8px 16px;
      font-weight: 600;
      cursor: pointer;
      transition: background 0.3s ease;
    }

    .cancel-button:hover {
      background-color: #b52a37;
    }

    /* Footer */
    footer {
      background-color: #ffffff;
      margin-top: 60px;
      padding: 40px 20px;
      border-top: 1px solid #eee;
    }

    footer .footer-title {
      font-weight: 700;
      color: #007bff;
      margin-bottom: 10px;
    }

    footer a {
      color: #555;
      text-decoration: none;
    }

    footer a:hover {
      text-decoration: underline;
      color: #007bff;
    }

    .bottom-text {
      text-align: center;
      margin-top: 20px;
      color: #777;
      font-size: 0.9rem;
    }
  </style>
</head>
<body>
  <!-- Navbar -->
  <nav class="navbar navbar-expand-lg navbar-custom fixed-top">
    <a class="navbar-brand" href="#">Travel Express</a>
    <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
      <ul class="navbar-nav align-items-center">
        <li class="nav-item"><a class="nav-link" href="homeloggedin.php">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="booking.php">Book Ticket</a></li>
        <li class="nav-item"><a class="nav-link" href="#">Destinations</a></li>

        <!-- Dropdown for user avatar -->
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
        <div class="dropdown-divider"></div>
        <a class="dropdown-item text-danger" href="logout.php">Logout</a>
      </div>
    </li>
      </ul>
    </div>
  </nav>

  <main>
  <!-- Hero Section -->
  <div class="hero-section">
    <h1>My Bookings</h1>
    <p class="text-muted">Manage all your tickets and upcoming trips easily.</p>
  </div>

  <!-- Bookings -->
  <div class="container">
    <?php if (empty($bookings)): ?>
      <p class="text-center text-muted">No bookings found.</p>
    <?php else: ?>
      <?php foreach ($bookings as $booking): ?>
        <?php
          $daysLeft = calculateDaysLeft($booking['DepartureDate']);
          $isExpired = $daysLeft < 0;
          $cost = $booking['Cost'];
          $tax = $cost * 0.15;
          $price = $cost - $tax;
        ?>
        <div class="booking-card">
          <div class="booking-header">
            <h5>Booking ID: <?php echo htmlspecialchars($booking['BookingID']); ?></h5>
            <div class="booking-status <?php echo $isExpired ? 'expired' : 'active'; ?>">
              <?php echo $isExpired ? 'Expired' : 'Active'; ?>
            </div>
          </div>

          <div class="row booking-info">
            <div class="col-md-6">
              <p><span>Name:</span> <?php echo htmlspecialchars($booking['Name']); ?></p>
              <p><span>From:</span> <?php echo htmlspecialchars($booking['Source']); ?></p>
              <p><span>Seat:</span> <?php echo htmlspecialchars($booking['SeatNumber']); ?></p>
              <p><span>Driver:</span> <?php echo htmlspecialchars($booking['DriverName']); ?></p>
            </div>
            <div class="col-md-6">
              <p><span>Date:</span> <?php echo htmlspecialchars($booking['DepartureDate']); ?></p>
              <p><span>To:</span> <?php echo htmlspecialchars($booking['Destination']); ?></p>
              <p><span>Tax:</span> ETB <?php echo number_format($tax, 2); ?></p>
              <p><span>Total:</span> <strong>ETB <?php echo number_format($cost, 2); ?></strong></p>
            </div>
          </div>

          <div class="d-flex justify-content-between align-items-center mt-3">
            <form method="POST" action="mybooking.php" class="mb-0">
              <input type="hidden" name="bookingID" value="<?php echo htmlspecialchars($booking['BookingID']); ?>" />
              <button type="submit" class="cancel-button">Cancel Ticket</button>
            </form>
            <small class="text-muted">Have a wonderful trip! ✈️</small>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
  </main>

  <!-- Footer -->
  <footer>
    <div class="container">
      <div class="row">
        <div class="col-md-4 mb-4">
          <div class="footer-title">About Us</div>
          <ul class="list-unstyled">
            <li><a href="#">Company Information</a></li>
            <li><a href="#">Career Opportunities</a></li>
            <li><a href="#">Privacy Policy</a></li>
            <li><a href="#">Terms & Conditions</a></li>
          </ul>
        </div>
        <div class="col-md-4 mb-4">
          <div class="footer-title">Support</div>
          <ul class="list-unstyled">
            <li><a href="#">Customer Service</a></li>
            <li><a href="#">FAQs</a></li>
            <li><a href="#">Report an Issue</a></li>
            <li><a href="#">Travel Alerts</a></li>
          </ul>
        </div>
        <div class="col-md-4 mb-4">
          <div class="footer-title">Contact Us</div>
          <ul class="list-unstyled">
            <li><a href="#">Email Us</a></li>
            <li><a href="#">Call Us</a></li>
            <li><a href="#">Follow Us</a></li>
            <li><a href="#">Locations</a></li>
          </ul>
        </div>
      </div>
      <div class="bottom-text">
        &copy; 2023 Travel Express. All rights reserved.
      </div>
    </div>
  </footer>

  <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
  <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>
