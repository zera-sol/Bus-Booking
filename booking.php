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

require_once './database/database.php';

$error = '';
$success = '';

$id = $_SESSION['id'];

$current_time = date("Y-m-d H:i:s");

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

$source = $destination = $departureDate = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $source = $_POST['source'];
    $destination = $_POST['destination'];
    $departureDate = $_POST['departure_date'];

    // Check if departure date is valid (at least tomorrow)
    $today = date('Y-m-d');
    $tomorrow = date('Y-m-d', strtotime('+1 day'));
    if ($departureDate < $tomorrow) {
        $error = "Invalid departure date. Please select a date starting from tomorrow.";
    } else {
        // Check if there is a route from the source to destination in the Database Route table
        $query = "SELECT * FROM routes WHERE Source = :source AND Destination = :destination";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':source', $source);
        $stmt->bindParam(':destination', $destination);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            // Route exists, store the RouteID in the Booking table
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $routeID = $row['RouteID'];

            // Store the booking details in the Booking table
            $query = "INSERT INTO bookings (UserID, RouteID, PaymentStatus, DepartureDate, Time) VALUES (:userID, :routeID, 'Pending', :departureDate, :current_time)";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':userID', $id);
            $stmt->bindParam(':routeID', $routeID);
            $stmt->bindParam(':departureDate', $departureDate);
            $stmt->bindParam(':current_time', $current_time);

            if ($stmt->execute()) {
                $success = "Booking successful!";
                // Retrieve the last inserted booking ID
                $bookingID = $conn->lastInsertId();
                // Store the booking ID in the session
                $_SESSION['booking_id'] = $bookingID;
                // Redirect to the payment.php page
                header("Location: payment.php");
                exit();
            } else {
                $error = "Failed to book the trip.";
            }
        } else {
            $error = "No route found from the source to destination.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Book a Trip | Travel Express</title>

  <!-- Bootstrap + Icons -->
  <link
    rel="stylesheet"
    href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css"
  />
  <link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    crossorigin="anonymous"
  />

  <link
    href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap"
    rel="stylesheet"
  />

  <style>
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
      padding-top: 40px;
      padding-bottom: 60px;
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

    /* Booking card */
    .booking-card {
      background: white;
      border-radius: 16px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
      max-width: 700px;
      margin: 0 auto;
      padding: 40px;
    }

    h2 {
      color: #007bff;
      font-weight: bold;
      text-align: center;
      margin-bottom: 30px;
    }

    label {
      font-weight: 600;
      color: #333;
    }

    .form-control, select {
      border-radius: 8px;
    }

    .btn-book {
      background-color: #007bff;
      color: white;
      border: none;
      border-radius: 8px;
      padding: 10px 25px;
      font-weight: 500;
      transition: 0.3s;
      width: 100%;
    }

    .btn-book:hover {
      background-color: #0056b3;
    }

    .alert-success {
      background-color: #28a745;
      color: white;
      border-radius: 8px;
    }

    .alert-danger {
      background-color: #dc3545;
      color: white;
      border-radius: 8px;
    }

    /* Destinations grid */
    .destinations {
      margin-top: 60px;
    }

    .destinations h3 {
      text-align: center;
      color: #007bff;
      margin-bottom: 30px;
      font-weight: bold;
    }

    .destination-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
      gap: 20px;
    }

    .destination {
      background: white;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
      transition: transform 0.3s;
      text-align: center;
    }

    .destination:hover {
      transform: translateY(-5px);
    }

    .destination img {
      width: 100%;
      height: 140px;
      object-fit: cover;
    }

    .destination p {
      padding: 10px 0;
      font-weight: 600;
      color: #333;
    }

    /* Footer */
    footer {
      background: #f1f5f9;
      padding: 40px 0;
      border-top: 1px solid #e5e7eb;
      margin-top: auto;
    }
    footer .footer-title {
      font-weight: bold;
      color: #007bff;
      margin-bottom: 10px;
    }
    footer a {
      color: #333;
      text-decoration: none;
    }
    footer a:hover {
      color: #007bff;
    }
    .bottom-text {
      text-align: center;
      padding-top: 20px;
      color: #777;
    }
  </style>
</head>
<body>
  <!-- Navbar -->
  <nav class="navbar navbar-expand-lg navbar-custom fixed-top">
    <a class="navbar-brand" href="#">Travel Express</a>
    <button
      class="navbar-toggler"
      type="button"
      data-toggle="collapse"
      data-target="#navbarNav"
    >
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
            style="
              border-radius: 50%;
              width: 45px;
              height: 45px;
              background-color: #0056b3;
              color: white;
              font-weight: bold;
              text-align: center;
            "
          >
            <?php echo htmlspecialchars($initials); ?>
          </a>
          <div
            class="dropdown-menu dropdown-menu-right shadow"
            aria-labelledby="userDropdown"
          >
            <div class="dropdown-item">
              Balance: <?php echo htmlspecialchars($deposit); ?> ETB
            </div>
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

  <!-- Main Content -->
  <main>
    <div class="container">
      <?php if ($error): ?>
        <div class="alert alert-danger notification text-center">
          <?php echo htmlspecialchars($error); ?>
        </div>
      <?php endif; ?>

      <?php if ($success): ?>
        <div class="alert alert-success notification text-center">
          <?php echo htmlspecialchars($success); ?>
        </div>
      <?php endif; ?>

      <?php if ($error || $success): ?>
        <script>
          setTimeout(() => {
            document.querySelectorAll('.notification').forEach(n => n.style.display = 'none');
          }, 10000);
        </script>
      <?php endif; ?>

      <div class="booking-card">
        <h2><i class="fa-solid fa-bus mr-2"></i>Book Your Trip</h2>
        <form action="booking.php" method="POST">
          <div class="form-group">
            <label>User Name</label>
            <input
              type="text"
              class="form-control"
              value="<?php echo htmlspecialchars($Name); ?>"
              disabled
            />
          </div>
          <div class="form-group">
            <label>Email</label>
            <input
              type="email"
              class="form-control"
              value="<?php echo htmlspecialchars($email); ?>"
              disabled
            />
          </div>
          <div class="form-group">
            <label>Phone Number</label>
            <input
              type="tel"
              class="form-control"
              value="<?php echo htmlspecialchars($phone); ?>"
              disabled
            />
          </div>

          <div class="form-row">
            <div class="form-group col-md-6">
              <label>From</label>
              <select name="source" class="form-control" required>
                <option value="0">Select Source</option>
                <option value="Addis Ababa">Addis Ababa</option>
                <option value="Hossana">Hossana</option>
                <option value="Bahirdar">Bahirdar</option>
                <option value="Gonder">Gonder</option>
                <option value="Arbaminch">Arbaminch</option>
                <option value="Diredwa">Diredwa</option>
              </select>
            </div>
            <div class="form-group col-md-6">
              <label>To</label>
              <select name="destination" class="form-control" required>
                <option value="0">Select Destination</option>
                <option value="Addis Ababa">Addis Ababa</option>
                <option value="Hossana">Hossana</option>
                <option value="Bahirdar">Bahirdar</option>
                <option value="Gonder">Gonder</option>
                <option value="Arbaminch">Arbaminch</option>
                <option value="Diredwa">Diredwa</option>
              </select>
            </div>
          </div>

          <div class="form-group">
            <label>Departure Date</label>
            <input type="date" name="departure_date" class="form-control" required />
          </div>

          <p class="text-warning">
            <strong>⚠ Warning:</strong> If you are unable to pay within
            <strong>6 hours</strong>, your booking will be automatically
            canceled.
          </p>

          <button type="submit" class="btn-book mt-3">
            <i class="fa-solid fa-ticket mr-2"></i>Book Now
          </button>
        </form>
      </div>

      <div class="destinations">
        <h3>Popular Destinations</h3>
        <div class="destination-grid">
          <div class="destination">
            <img src="./images/aa.jpg" alt="Addis Ababa" />
            <p>Addis Ababa</p>
          </div>
          <div class="destination">
            <img src="./images/bahirdar.jpg" alt="Bahirdar" />
            <p>Bahirdar</p>
          </div>
          <div class="destination">
            <img src="./images/arbaminch.jpg" alt="Arbaminch" />
            <p>Arbaminch</p>
          </div>
          <div class="destination">
            <img src="./images/gonder.jpg" alt="Gonder" />
            <p>Gonder</p>
          </div>
          <div class="destination">
            <img src="./images/diredwa.jpg" alt="Diredwa" />
            <p>Diredwa</p>
          </div>
          <div class="destination">
            <img src="./images/hossana.jpg" alt="Hossana" />
            <p>Hossana</p>
          </div>
        </div>
      </div>
    </div>
  </main>

  <!-- Footer -->
  <footer>
    <div class="container">
      <div class="row text-center text-md-left">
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
        &copy; 2025 Travel Express. All rights reserved.
      </div>
    </div>
  </footer>

  <!-- Bootstrap JS -->
  <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

