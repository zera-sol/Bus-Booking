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

// Create an instance of the Database class
$database = new Database();
$conn = $database->conn;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['first-name']);
    $email = trim($_POST['email']);
    $username = trim($_POST['username']);
    $phone = trim($_POST['phone']);
    $oldPasswordInput = trim($_POST['old-password']);
    $newPassword = trim($_POST['new-password']);
    $confirmPassword = trim($_POST['confirm-password']);
    
    // Fetch current user data
    $stmt = $conn->prepare("SELECT * FROM Users WHERE UserID = :userid");
    $stmt->bindParam(':userid', $id);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        $error = 'User not found.';
    } else {
        // Verify if the new username or email is already taken by another user
        $stmt = $conn->prepare("SELECT * FROM Users WHERE (Username = :username OR Email = :email) AND UserID != :userid");
        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':userid', $id);
        $stmt->execute();
        $existingUser = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existingUser) {
            if ($existingUser['Username'] == $username) {
                $error = 'The username is already taken.';
            } elseif ($existingUser['Email'] == $email) {
                $error = 'The email is already in use.';
            }
        } else {
            // Verify old password if a new password is provided
            if (!empty($newPassword) || !empty($confirmPassword)) {
                if (password_verify($oldPasswordInput, $user['Password'])) {
                    if ($newPassword === $confirmPassword) {
                        // Hash the new password
                        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                    } else {
                        $error = 'New password and confirm password do not match.';
                    }
                } else {
                    $error = 'Old password is incorrect.';
                }
            } else {
                $hashedPassword = $user['Password'];
            }
            
            // Update user information if there are no errors
            if (empty($error)) {
                $stmt = $conn->prepare("UPDATE Users SET Name = :name, Email = :email, Username = :username, Phone = :phone, Password = :password WHERE UserID = :userid");
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':username', $username);
                $stmt->bindParam(':phone', $phone);
                $stmt->bindParam(':password', $hashedPassword);
                $stmt->bindParam(':userid', $id);
                
                if ($stmt->execute()) {
                    $success = 'Profile updated successfully.';
                } else {
                    $error = 'Failed to update profile.';
                }
            }
        }
    }
}

// Fetch updated user data for the form
$stmt = $conn->prepare("SELECT * FROM Users WHERE UserID = :userid");
$stmt->bindParam(':userid', $id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$username = $user['Username'];
$email = $user["Email"];
$phone = $user["Phone"];
$name = $user['Name'];
$role = $user["Role"];
$deposit = $user['Deposit'];

// Take username's first two letters, capitalize them, and store them in a variable called $initials
$initials = strtoupper(substr($username, 0, 2));

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Edit Profile | Travel Express</title>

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

    /* Profile card */
    .profile-card {
      background: white;
      border-radius: 16px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
      max-width: 850px;
      margin: 0 auto;
      padding: 40px;
    }
    .profile-header {
      text-align: center;
      margin-bottom: 30px;
    }
    .profile-header .icon {
      background-color: #007bff;
      color: white;
      font-size: 2.5rem;
      border-radius: 50%;
      width: 80px;
      height: 80px;
      display: flex;
      justify-content: center;
      align-items: center;
      margin: 0 auto 15px;
    }

    h2 {
      color: #007bff;
      font-weight: bold;
    }

    .form-control {
      border-radius: 8px;
    }

    .btn-save {
      background-color: #007bff;
      color: white;
      border: none;
      border-radius: 8px;
      padding: 10px 25px;
      font-weight: 500;
      transition: 0.3s;
    }
    .btn-save:hover {
      background-color: #0056b3;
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

  <!-- Main -->
  <main>
    <div class="container">
      <div class="profile-card">
        <div class="profile-header">
          <div class="icon"><i class="fa-solid fa-user"></i></div>
          <h2>Edit Profile</h2>
        </div>

        <?php if (!empty($error)): ?>
          <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php elseif (!empty($success)): ?>
          <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form action="edit-user.php" method="POST">
          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label>Name</label>
                <input
                  type="text"
                  name="first-name"
                  class="form-control"
                  value="<?php echo htmlspecialchars($name); ?>"
                  required
                />
              </div>

              <div class="form-group">
                <label>Email</label>
                <input
                  type="email"
                  name="email"
                  class="form-control"
                  value="<?php echo htmlspecialchars($email); ?>"
                  required
                />
              </div>

              <div class="form-group">
                <label>Role</label>
                <input
                  type="text"
                  name="role"
                  class="form-control"
                  value="<?php echo htmlspecialchars($role); ?>"
                  disabled
                />
              </div>

              <div class="form-group">
                <label>Old Password</label>
                <input
                  type="password"
                  name="old-password"
                  class="form-control"
                  placeholder="Enter current password"
                />
              </div>
            </div>

            <div class="col-md-6">
              <div class="form-group">
                <label>Username</label>
                <input
                  type="text"
                  name="username"
                  class="form-control"
                  value="<?php echo htmlspecialchars($username); ?>"
                  required
                />
              </div>

              <div class="form-group">
                <label>Phone Number</label>
                <input
                  type="tel"
                  name="phone"
                  class="form-control"
                  value="<?php echo htmlspecialchars($phone); ?>"
                />
              </div>

              <div class="form-group">
                <label>New Password</label>
                <input
                  type="password"
                  name="new-password"
                  class="form-control"
                  placeholder="Enter new password"
                />
              </div>

              <div class="form-group">
                <label>Confirm New Password</label>
                <input
                  type="password"
                  name="confirm-password"
                  class="form-control"
                  placeholder="Confirm new password"
                />
              </div>
            </div>
          </div>

          <div class="text-center mt-4">
            <button type="submit" class="btn-save">
              <i class="fa-solid fa-floppy-disk mr-2"></i> Save Changes
            </button>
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

