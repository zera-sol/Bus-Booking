    <?php
    session_start();
    require_once './database/database.php';

    // Check if booking ID is set in the session
    if (!isset($_SESSION['booking_id'])) {
        header("Location: booking.php");
        exit();
    }
    else if($_SESSION['role'] != 'user'){
        header("Location: login.php");
        exit();
    }
    // Retrieve the booking ID
    $bookingID = $_SESSION['booking_id'];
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

// Take username's first two letters, capitalize them, and store them in a variable called $initials
$initials = strtoupper(substr($username, 0, 2));

    
    // Retrieve route ID and departure date for the booking
    $query = "SELECT RouteID, DepartureDate FROM bookings WHERE BookingID = :bookingID";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':bookingID', $bookingID);
    $stmt->execute();

    if ($stmt->rowCount() == 0) {
        echo "Invalid booking ID.";
        exit();
    }

    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $routeID = $row['RouteID'];
    $departureDate = $row['DepartureDate'];

    // Retrieve booked seats for the specified route and date
    $query = "SELECT SeatNumber FROM bookings WHERE RouteID = :routeID AND DepartureDate = :departureDate";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':routeID', $routeID);
    $stmt->bindParam(':departureDate', $departureDate);
    $stmt->execute();

    $bookedSeats = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);

    // Generate an array of all seats (1-50)
    $allSeats = range(1, 50);

    // Calculate available seats
    $availableSeats = array_diff($allSeats, $bookedSeats);

    $error = '';
    $success = '';

     //taking the price of the specified route
            // first retriving the Users routeId from booking table
                $query1 = "SELECT RouteID FROM bookings WHERE BookingID = :bookingID";
                $stmt1 = $conn->prepare($query1);
                $stmt1->bindParam(':bookingID', $bookingID);
                $stmt1->execute();
                $row1 = $stmt1->fetch(PDO::FETCH_ASSOC);                   
                $routeID = $row1['RouteID'];

           // Second Query: Get the Cost from the Route table using the RouteID
                  $query2 = "SELECT Cost FROM routes WHERE RouteID = :routeID";
                  $stmt2 = $conn->prepare($query2);
                  $stmt2->bindParam(':routeID', $routeID);
                  $stmt2->execute();
                  $row2 = $stmt2->fetch(PDO::FETCH_ASSOC);
                  $routePrice = $row2['Cost'];

               

    // Handle form submission
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $seatNumber = $_POST['seat_number'];
        $id = $_SESSION['id']; 

        $stmt = $conn->prepare("SELECT * FROM Users WHERE UserID = :userid");
        $stmt->bindParam(':userid', $id);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        $username = $user['Username'];

        if (in_array($seatNumber, $availableSeats)) {
            // Check user's deposit
            $query = "SELECT u.Deposit, r.Cost FROM users u JOIN routes r ON r.RouteID = :routeID WHERE u.Username = :username";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':routeID', $routeID);
            $stmt->bindParam(':username', $username);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($result && $result['Deposit'] >= $result['Cost']) {
                // Update booking table
                $query = "UPDATE bookings SET SeatNumber = :seatNumber, PaymentStatus = 'Paid' WHERE BookingID = :bookingID";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':seatNumber', $seatNumber);
                $stmt->bindParam(':bookingID', $bookingID);

                if ($stmt->execute()) {
                    // Deduct cost from user's deposit
                    $newDeposit = $result['Deposit'] - $result['Cost'];
                    $query = "UPDATE users SET Deposit = :newDeposit WHERE Username = :username";
                    $stmt = $conn->prepare($query);
                    $stmt->bindParam(':newDeposit', $newDeposit);
                    $stmt->bindParam(':username', $username);

                    if ($stmt->execute()) {                    
                        $_SESSION['success_message'] = "Booking successful! Your seat number is $seatNumber.";
                        header("Location: mybooking.php");
                        exit();
                    } else {
                        $error = "Failed to update user's deposit.";
                    }
                } else {
                    $error = "Failed to update booking.";
                }
            } else {
                $error = "Insufficient deposit to complete the booking.";
            }
        } else {
            $error = "Selected seat number is not available.";
        }
    }
    ?>

   <!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Express Travel</title>
    <link rel="stylesheet" href="./css/booking.css">
    <link rel="stylesheet" href="./css/payment.css">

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
    /* Layout Fix: sticky footer */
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
      padding-bottom: 40px;
      padding-top: 40px;
    }

    /* Custom Navbar */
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

    footer {
      background: #f1f5f9;
      padding: 40px 0;
      margin-top: auto;
      border-top: 1px solid #e5e7eb;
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
    <a class="navbar-brand" href="homeloggedin.php">Travel Express</a>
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
          <div class="dropdown-menu dropdown-menu-right shadow" aria-labelledby="userDropdown">
            <div class="dropdown-item">Balance: <?php echo htmlspecialchars($deposit); ?> ETB</div>
            <a class="dropdown-item" href="edit-user.php">Profile</a>
            <a class="dropdown-item" href="mybooking.php">My Bookings</a>
            <div class="dropdown-divider"></div>
            <a class="dropdown-item text-danger" href="logout.php">Logout</a>
          </div>
        </li>
      </ul>
    </div>
  </nav>

  <main>
    <div class="content">        
    <div class="message">
            <?php
            if (!empty($error)) {
                echo "<p style='color: red;'>$error</p> </br>
                      <a href='booking.php' id='gohome'>Back Page</a>
                ";
                
            }
            if (!empty($success)) {
                echo "<p style='color: green;'>$success</p>";
            }
            ?>
        </div>
        <div class="available-seat">
            <h1>Available Seats</h1>
            <div class="seats">
                <?php foreach ($allSeats as $seat): ?>
                    <div class="seat <?php echo in_array($seat, $bookedSeats) ? 'booked' : ''; ?>">
                        <?php echo htmlspecialchars($seat); ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="trip-form">
            <form action="payment.php" method="POST">
                <label for="seat-number">Seat Number:</label>
                <input type="number" id="seat-number" name="seat_number" min="1" max="50" required>                
                <p id="ticket-price"><span>Ticket Price:</span> ETB <?php echo htmlspecialchars($routePrice); ?></p>
                <button type="submit">Pay and Take Ticket</button>
            </form>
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

    </body>
    </html>
