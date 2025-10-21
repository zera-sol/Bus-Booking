<?php
session_start();

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Include the database.php file to access the Database class
require_once './database/database.php';

// Initialize error message
$error = '';

// Check if the form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Validate form data
    if (empty($email) || empty($password)) {
        $error = "Email and password are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        // Create an instance of the Database class
        $database = new Database();
        $conn = $database->conn;

        // Check if user exists in the database
        $stmt = $conn->prepare("SELECT * FROM Users WHERE Email = :email");
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        
        if ($user && password_verify($password, $user['Password'])) {
            if($user['Role'] == "user"){
                // Password is correct, start session and store user info
            $_SESSION['id'] = $user['UserID'];
            $_SESSION['role'] = $user['Role'];
            header("Location: homeloggedin.php");
            exit();
            }
            else if($user['Role'] == "admin"){
                $_SESSION['id'] = $user['UserID'];
                $_SESSION['role'] = $user['Role'];
                header("Location: admin-home.php");
                exit(); 
            }            
        } else {
            $error = "Invalid email or password.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Express Travel | Sign In</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">

  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: "Poppins", sans-serif;
    }

    body {
      background: linear-gradient(135deg, #007bff, #00c6ff);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      overflow: hidden;
    }

    .login-container {
      background: #fff;
      width: 90%;
      max-width: 950px;
      display: flex;
      border-radius: 20px;
      box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
      overflow: hidden;
      animation: fadeIn 0.8s ease;
    }

    .login-image {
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

    .login-form {
      flex: 1;
      padding: 3rem 2.5rem;
      display: flex;
      flex-direction: column;
      justify-content: center;
    }

    .login-form h2 {
      color: #007bff;
      font-weight: 700;
      margin-bottom: 1rem;
      text-align: center;
    }

    .login-form p {
      color: #666;
      text-align: center;
      margin-bottom: 2rem;
      font-size: 0.95rem;
    }

    label {
      font-weight: 500;
      color: #333;
      display: block;
      margin-bottom: 0.5rem;
    }

    input {
      width: 100%;
      padding: 0.8rem 1rem;
      border: 1px solid #ccc;
      border-radius: 10px;
      outline: none;
      font-size: 1rem;
      margin-bottom: 1.5rem;
      transition: border 0.3s;
    }

    input:focus {
      border-color: #007bff;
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

    .brand {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
      margin-bottom: 2rem;
    }

    .brand img {
      width: 45px;
      height: 45px;
      border-radius: 10px;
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
      .login-container {
        flex-direction: column;
        max-width: 500px;
      }
      .login-image {
        height: 200px;
      }
      .login-form {
        padding: 2rem 1.5rem;
      }
    }
  </style>
</head>

<body>

  <div class="login-container">
    <div class="login-image">
      <div class="overlay"></div>
    </div>

    <div class="login-form">
      <div class="brand">
        <img src="https://www.shutterstock.com/image-vector/bus-icon-vector-template-flat-260nw-1413254132.jpg" alt="bus logo" />
        <h2>Travel Express</h2>
      </div>

      <p>Welcome back! Please log in to your account.</p>

      <!-- Optional PHP error message section -->
      <?php if (isset($error) && $error): ?>
      <p style="background: #f2dede; color: #a94442; padding: 10px; border-radius: 5px; text-align:center;">
        <?php echo $error; ?>
      </p>
      <?php endif; ?>

      <form method="POST" action="login.php">
        <label for="email">Email</label>
        <input type="email" name="email" placeholder="Enter your email" required>

        <label for="password">Password</label>
        <input type="password" name="password" placeholder="Enter your password" required>

        <button type="submit">Log In</button>
      </form>

      <div class="bottom-text">
        <span>Don't have an account? </span><a href="register.php">Register here</a>
      </div>
    </div>
  </div>

</body>
</html>

