<?php
session_start();

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once './database/database.php';

$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $fname = $_POST['fname'];
    $email = $_POST['email'];
    $uname = $_POST['uname'];
    $phone = $_POST['phone'];
    $password = $_POST['password'];
    $cpassword = $_POST['cpassword'];
    $role = "user";

    if (empty($fname) || empty($email) || empty($uname) || empty($phone) || empty($password) || empty($cpassword)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif ($password !== $cpassword) {
        $error = "Passwords do not match.";
    } else {

        $database = new Database();
        $conn = $database->conn;

        // Check if username already exists
        $stmt = $conn->prepare("SELECT * FROM Users WHERE Username = :uname");
        $stmt->bindParam(':uname', $uname);
        $stmt->execute();
        if ($stmt->rowCount() > 0) {
            $error = "Username already exists.";
        } else {
            // Insert new user into database
            $stmt = $conn->prepare("INSERT INTO Users (Username, Password, Name, Phone, Email, role) VALUES (:uname, :password, :fname, :phone, :email, :role)");
            $stmt->bindParam(':uname', $uname);
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt->bindParam(':password', $hashed_password);
            $stmt->bindParam(':fname', $fname);
            $stmt->bindParam(':phone', $phone);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':role', $role);

            if ($stmt->execute()) {
                // Get the user ID of the newly registered user
                $user_id = $conn->lastInsertId();

                // Store the user ID in session and redirect to booking page
                $_SESSION['id'] = $user_id;
                header("Location: homeloggedin.php");
                exit();
            } else {
                $error = "Failed to register. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Express Travel | Register</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet" />

  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: "Poppins", sans-serif;
    }

    body {
  background: linear-gradient(135deg, #00c6ff, #007bff);
  display: flex;
  align-items: center;
  justify-content: center;
  min-height: 100vh;
  overflow-x: hidden; /* ✅ only hide horizontal scroll */
  overflow-y: auto;   /* ✅ allow vertical scroll */
}


    .register-container {
      background: #ffffff;
      width: 90%;
      max-width: 950px;
      display: flex;
      border-radius: 20px;
      box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
      overflow: hidden;
      animation: fadeIn 0.8s ease;
    }

    .register-image {
      flex: 1;
      background: url("https://static.vecteezy.com/system/resources/previews/026/977/278/large_2x/bus-of-a-beautiful-transportation-with-futuristic-design-ai-generated-photo.jpg")
        center/cover no-repeat;
      position: relative;
    }

    .overlay {
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 123, 255, 0.45);
    }

    .register-form {
      flex: 1;
      padding: 3rem 2.5rem;
      display: flex;
      flex-direction: column;
      justify-content: center;
    }

    .brand {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
      margin-bottom: 1rem;
    }

    .brand img {
      width: 45px;
      height: 45px;
      border-radius: 10px;
    }

    .register-form h2 {
      color: #007bff;
      font-weight: 700;
      text-align: center;
      margin-bottom: 0.5rem;
    }

    .register-form p {
      color: #666;
      text-align: center;
      margin-bottom: 2rem;
    }

    form {
      width: 100%;
    }

    label {
      display: block;
      font-weight: 500;
      color: #333;
      margin-bottom: 0.5rem;
    }

    input[type="text"],
    input[type="email"],
    input[type="password"],
    input[type="tel"] {
      width: 100%;
      padding: 0.8rem 1rem;
      border: 1px solid #ccc;
      border-radius: 10px;
      outline: none;
      font-size: 1rem;
      margin-bottom: 1.2rem;
      transition: border 0.3s ease;
    }

    input:focus {
      border-color: #007bff;
    }

    .terms {
      display: flex;
      align-items: center;
      gap: 10px;
      margin-bottom: 1.5rem;
      font-size: 0.9rem;
    }

    .terms input {
      width: 18px;
      height: 18px;
    }

    button {
      width: 100%;
      background: linear-gradient(120deg, #007bff, #00c6ff);
      color: #fff;
      border: none;
      padding: 0.9rem;
      border-radius: 10px;
      font-weight: 600;
      font-size: 1rem;
      cursor: pointer;
      transition: background 0.3s ease, transform 0.2s;
    }

    button:hover {
      transform: translateY(-2px);
      background: linear-gradient(120deg, #006ae6, #00b5f5);
    }

    .bottom-text {
      text-align: center;
      margin-top: 1.5rem;
      font-size: 0.95rem;
    }

    .bottom-text a {
      color: #007bff;
      text-decoration: none;
      font-weight: 600;
    }

    .bottom-text a:hover {
      text-decoration: underline;
    }

    @keyframes fadeIn {
      from {
        opacity: 0;
        transform: translateY(20px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    /* Responsive */
    @media (max-width: 768px) {
      .register-container {
        flex-direction: column;
        max-width: 500px;
      }
      .register-image {
        height: 200px;
      }
      .register-form {
        padding: 2rem 1.5rem;
      }
    }
  </style>
</head>

<body>
  <div class="register-container">
    <div class="register-image">
      <div class="overlay"></div>
    </div>

    <div class="register-form">
      <div class="brand">
        <img src="https://www.shutterstock.com/image-vector/bus-icon-vector-template-flat-260nw-1413254132.jpg" alt="bus logo" />
        <h2>Travel Express</h2>
      </div>
      <p>Create your account and start your journey.</p>

      <?php if (isset($error) && $error): ?>
      <p style="background: #f2dede; color: #a94442; padding: 10px; border-radius: 5px; text-align:center;">
        <?php echo $error; ?>
      </p>
      <?php endif; ?>

      <?php if (isset($success) && $success): ?>
      <p style="background: #bfeccb; color: #38a66f; padding: 10px; border-radius: 5px; text-align:center;">
        <?php echo $success; ?>
      </p>
      <?php endif; ?>

      <form method="POST" action="register.php">
        <label for="fname">Full Name</label>
        <input name="fname" type="text" placeholder="Enter your full name" required />

        <label for="email">Email</label>
        <input name="email" type="email" placeholder="Enter your email address" required />

        <label for="uname">Username</label>
        <input name="uname" type="text" placeholder="Create your username" required />

        <label for="phone">Phone Number</label>
        <input name="phone" type="tel" placeholder="Enter your phone number" required />

        <label for="password">Create Password</label>
        <input name="password" type="password" placeholder="Enter your password" required />

        <label for="cpassword">Confirm Password</label>
        <input name="cpassword" type="password" placeholder="Confirm your password" required />

        <div class="terms">
          <input type="checkbox" required />
          <label>By signing up, you agree to our terms and conditions.</label>
        </div>

        <button type="submit" name="signup_button">Sign Up</button>
      </form>

      <div class="bottom-text">
        Already have an account? <a href="login.php">Log in</a>
      </div>
    </div>
  </div>
</body>
</html>

