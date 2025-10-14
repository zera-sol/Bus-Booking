<?php
session_start();

if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit();
} else if ($_SESSION['role'] != 'user') {
    header("Location: login.php");
    exit();
}

$id = $_SESSION['id'];

require_once './database/database.php';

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

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        // Get the amount from the form
        $amount = $_POST['amount'];

        // Handle the file upload
        if (isset($_FILES['receipt']) && $_FILES['receipt']['error'] == UPLOAD_ERR_OK) {
            $receipt = $_FILES['receipt']['tmp_name'];
            $receiptContent = file_get_contents($receipt);

            // Prepare the SQL statement
            $query = "INSERT INTO deposit (Amount, Receipt, IsVerified, UserID) VALUES (:amount, :receipt, :isVerified, :id)";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':amount', $amount);
            $stmt->bindParam(':receipt', $receiptContent, PDO::PARAM_LOB);
            $stmt->bindValue(':isVerified', false, PDO::PARAM_BOOL);
            $stmt->bindParam(':id', $id);

            // Execute the statement
            if ($stmt->execute()) {
                $_SESSION['message'] = "Deposit information uploaded successfully.";
                $_SESSION['message_type'] = "success";
            } else {
                $_SESSION['message'] = "There was an error uploading the deposit information.";
                $_SESSION['message_type'] = "error";
            }
        } else {
            $_SESSION['message'] = "Please upload a valid receipt.";
            $_SESSION['message_type'] = "error";
        }
    } catch (Exception $e) {
        $_SESSION['message'] = "An error occurred: " . $e->getMessage();
        $_SESSION['message_type'] = "error";
    }
    header("Location: deposit.php");
    exit();
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Deposit | Travel Express</title>

  <!-- Bootstrap CSS -->
  <link
    rel="stylesheet"
    href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css"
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

    /* Deposit card */
    .deposit-card {
      background: white;
      border-radius: 15px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
      max-width: 650px;
      margin: 0 auto;
      padding: 40px;
    }

    .deposit-card h2 {
      color: #007bff;
      font-weight: bold;
      margin-bottom: 20px;
    }

    .deposit-card p span {
      font-weight: bold;
      color: #000;
    }

    .form-control {
      border-radius: 8px;
    }

    .upload-btn {
      background: #007bff;
      border: none;
      color: white;
      border-radius: 10px;
      padding: 10px 25px;
      transition: 0.3s;
    }

    .upload-btn:hover {
      background: #0056b3;
    }

    .alert-success {
      background-color: #28a745;
      color: white;
    }
    .alert-danger {
      background-color: #dc3545;
      color: white;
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

  <script>
    function hideMessage() {
      setTimeout(function () {
        const msg = document.getElementById("message");
        if (msg) msg.style.display = "none";
      }, 8000);
    }
    window.onload = hideMessage;
  </script>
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

  <!-- Main Section -->
  <main>
    <div class="container">
      <div class="deposit-card">
        <h2>Deposit Funds</h2>
        <p>
          Follow these simple steps to deposit into your account:
        </p>
        <ol>
          <li>
            Send your desired amount to our official account:
            <span>CBE 1000292619891</span>
          </li>
          <li>
            Take a clear photo of your deposit receipt and upload it below.
          </li>
        </ol>

        <?php if (isset($_SESSION['message'])): ?>
          <div
            id="message"
            class="alert <?php echo $_SESSION['message_type'] == 'success' ? 'alert-success' : 'alert-danger'; ?>"
          >
            <?php
              echo $_SESSION['message'];
              unset($_SESSION['message']);
              unset($_SESSION['message_type']);
            ?>
          </div>
        <?php endif; ?>

        <form action="deposit.php" method="POST" enctype="multipart/form-data">
          <div class="form-group">
            <label for="amount">Deposit Amount (ETB):</label>
            <input
              type="number"
              step="0.01"
              min="1"
              class="form-control"
              id="amount"
              name="amount"
              required
            />
          </div>

          <div class="form-group">
            <label for="receipt">Upload Receipt Image:</label>
            <input
              type="file"
              class="form-control-file"
              id="receipt"
              name="receipt"
              accept="image/*"
              required
            />
          </div>

          <div class="text-center">
            <button type="submit" class="upload-btn">Upload</button>
          </div>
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

  <!-- Bootstrap JS -->
  <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

