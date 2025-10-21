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

// Your Imgbb API key
$imgbbApiKey = '1bf4c4683ef21ecb3195ad859172231a';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        $amount = $_POST['amount'];

        if (isset($_FILES['receipt']) && $_FILES['receipt']['error'] == UPLOAD_ERR_OK) {
            $receiptTmpPath = $_FILES['receipt']['tmp_name'];

            // Convert image to base64
            $imageData = base64_encode(file_get_contents($receiptTmpPath));

            // Upload to ImgBB
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, "https://api.imgbb.com/1/upload?expiration=600&key=$imgbbApiKey");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, [
                'image' => $imageData
            ]);

            $response = curl_exec($ch);
            $error = curl_error($ch);
            curl_close($ch);

            if ($error) {
                throw new Exception("Error uploading to Imgbb: $error");
            }

            $responseData = json_decode($response, true);

            if (!isset($responseData['data']['url'])) {
                throw new Exception("Invalid Imgbb response: " . $response);
            }

            $imageUrl = $responseData['data']['url'];

            // Store the image URL in your database instead of binary data
            $query = "INSERT INTO deposit (Amount, Receipt, IsVerified, UserID) VALUES (:amount, :receipt, :isVerified, :id)";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':amount', $amount);
            $stmt->bindParam(':receipt', $imageUrl);
            $stmt->bindValue(':isVerified', false, PDO::PARAM_BOOL);
            $stmt->bindParam(':id', $id);

            if ($stmt->execute()) {
                $_SESSION['message'] = "Deposit information uploaded successfully.";
                $_SESSION['message_type'] = "success";
            } else {
                $_SESSION['message'] = "There was an error saving deposit info to the database.";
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
  background: white;
  box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
  padding: 1rem 2rem;
}

.navbar-brand {
  font-weight: 700;
  color: #007bff !important;
  font-size: 1.5rem;
}

.nav-link {
  color: #555 !important;
  font-weight: 500;
  margin-right: 1rem;
  transition: color 0.3s;
}

.nav-link:hover {
  color: #007bff !important;
}

/* ---- Sidebar Styles ---- */
.sidebar {
  position: fixed;
  top: 0;
  left: -260px;
  width: 260px;
  height: 100%;
  background: white;
  box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
  transition: left 0.3s ease;
  z-index: 1050;
  padding: 1.5rem;
}

.sidebar.active {
  left: 0;
}

.sidebar-header {
  text-align: center;
  margin-bottom: 2rem;
}

.sidebar-avatar {
  width: 70px;
  height: 70px;
  border-radius: 50%;
  background-color: #007bff;
  color: white;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  font-size: 1.5rem;
  margin: 0 auto 1rem;
}

.sidebar-header h5 {
  margin: 0;
  font-weight: 600;
}

.sidebar-header p {
  margin: 0;
  font-size: 0.9rem;
  color: #666;
}

.sidebar a {
  display: block;
  padding: 0.8rem 0;
  color: #333;
  text-decoration: none;
  font-weight: 500;
  border-bottom: 1px solid #eee;
  transition: color 0.3s;
}

.sidebar a:hover {
  color: #007bff;
}

.sidebar .logout {
  color: #dc3545;
  font-weight: 600;
  margin-top: 2rem;
}

/* Overlay when sidebar active */
.sidebar-overlay {
  display: none;
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0, 0, 0, 0.4);
  z-index: 1040;
}

.sidebar-overlay.active {
  display: block;
}

/* Sidebar toggle button (mobile only) */
.menu-btn {
  background: none;
  border: none;
  font-size: 1.5rem;
  color: #007bff;
  display: none;
}

@media (max-width: 992px) {
  .menu-btn {
    display: block;
    margin-right: 1rem;
  }

  .navbar-brand {
    margin-left: auto;
  }

  .navbar-nav {
    display: none !important;
  }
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

    /* Footer */
.footer {
  background: #007bff;
  color: white;
  text-align: center;
  padding: 2.5rem 1rem;
}

.footer a {
  color: white;
  text-decoration: none;
  margin: 0 10px;
  opacity: 0.9;
  transition: opacity 0.3s;
}

.footer a:hover {
  opacity: 1;
}

.footer p {
  margin-top: 1rem;
  font-size: 0.9rem;
  opacity: 0.8;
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
  <!-- Sidebar (Mobile) -->
  <div class="sidebar" id="sidebar">
    <div class="sidebar-header">
      <div class="sidebar-avatar"><?php echo htmlspecialchars($initials); ?></div>
      <h5><?php echo htmlspecialchars($username ?? 'User'); ?></h5>
      <p>Balance: <?php echo htmlspecialchars($deposit); ?> ETB</p>
    </div>
    <a href="homeloggedin.php">Home</a>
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
        <li class="nav-item"><a class="nav-link" href="homeloggedin.php">Home</a></li>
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

