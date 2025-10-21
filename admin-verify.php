<?php
session_start();

if (!isset($_SESSION['id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

$id = $_SESSION["id"];
require_once './database/database.php';

// Create an instance of the Database class
$database = new Database();
$conn = $database->conn;

// Get admin user
$stmt = $conn->prepare("SELECT * FROM Users WHERE UserID = :userid");
$stmt->bindParam(':userid', $id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$username = $user['Username'];
$initials = strtoupper(substr($username, 0, 2));

$verificationMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['verify'])) {
        $depositId = $_POST['deposit_id'];

        $conn->beginTransaction();
        try {
            // Verify deposit
            $stmt = $conn->prepare("UPDATE Deposit SET isVerified = 1 WHERE DepositID = :deposit_id");
            $stmt->bindParam(':deposit_id', $depositId);
            $stmt->execute();

            // Get deposit details
            $stmt = $conn->prepare("SELECT Amount, UserID FROM Deposit WHERE DepositID = :deposit_id");
            $stmt->bindParam(':deposit_id', $depositId);
            $stmt->execute();
            $deposit = $stmt->fetch(PDO::FETCH_ASSOC);

            $amount = $deposit['Amount'];
            $userId = $deposit['UserID'];

            // Add to user balance
            $stmt = $conn->prepare("UPDATE Users SET Deposit = Deposit + :amount WHERE UserID = :userid");
            $stmt->bindParam(':amount', $amount);
            $stmt->bindParam(':userid', $userId);
            $stmt->execute();

            $conn->commit();
            $verificationMessage = 'Deposit verified successfully!';
        } catch (Exception $e) {
            $conn->rollBack();
            $verificationMessage = 'Failed to verify deposit: ' . $e->getMessage();
        }
    } elseif (isset($_POST['decline'])) {
        $depositId = $_POST['deposit_id'];
        try {
            $stmt = $conn->prepare("DELETE FROM Deposit WHERE DepositID = :deposit_id");
            $stmt->bindParam(':deposit_id', $depositId);
            $stmt->execute();
            $verificationMessage = 'Deposit request declined and deleted successfully.';
        } catch (Exception $e) {
            $verificationMessage = 'Failed to decline deposit: ' . $e->getMessage();
        }
    }
}

// Get unverified deposits
$stmt = $conn->prepare("SELECT Deposit.DepositID, Deposit.Amount, Deposit.Receipt, Users.Username 
                        FROM Deposit
                        JOIN Users ON Deposit.UserID = Users.UserID 
                        WHERE Deposit.isVerified = 0");
$stmt->execute();
$deposits = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Travel Express</title>
    <link rel="stylesheet" href="./css/admin-footer.css">
    <link rel="stylesheet" href="./css/admin-verify.css">
    <style>
        .deposit-details { display: none; }
        .deposit-item { margin-bottom: 20px; }
        .deposit-item button { width: 100%; padding: 10px; text-align: left; }
        .deposit-details img { max-width: 50%; border-radius: 10px; margin-top: 10px; }
        .loading-spinner {
            display: none;
            border: 8px solid #f3f3f3;
            border-radius: 50%;
            border-top: 8px solid #3498db;
            width: 50px; height: 50px;
            animation: spin 2s linear infinite;
            margin: auto; margin-top: 20px;
        }
        #decline { background-color: red; color: white; width: 30%; display: flex; align-items: center; justify-content: center; }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        .message { text-align: center; margin: 20px 0; }
        .success { color: green; }
        .error { color: red; }
    </style>
    <script>
        function toggleDetails(depositId) {
            var details = document.getElementById('details-' + depositId);
            details.style.display = (details.style.display === 'block') ? 'none' : 'block';
        }
        function showSpinner() {
            document.getElementById('loading-spinner').style.display = 'block';
        }
    </script>
</head>
<body>
<header>
    <div class="navBar">
        <div class="logo">Travel Express Admin</div>
        <nav>
            <a href="admin-home.php">Dashboard</a>
            <a href="admin-bookings.php">Check Booking</a>
            <a href="admin-verify.php">Verify Deposit</a>
            <a href="admin-cancell.php">Cancel Ticket</a>
            <a href="admin-routes.php">Manage Route</a>
            <a href="admin-add.php">Change Tables</a>              
            <a href="logout.php">Logout</a>
            <div class="profile-pic"><?php echo htmlspecialchars($initials); ?></div>
        </nav>
    </div>        
</header>

<main>
    <div class="container">
        <div id="loading-spinner" class="loading-spinner"></div>

        <?php if ($verificationMessage): ?>
            <div class="message <?php echo strpos($verificationMessage, 'Failed') === false ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($verificationMessage); ?>
            </div>
        <?php endif; ?>

        <div class="search-container">
            <h1>Unverified Deposit Requests</h1>
            <div class="order-list">
                <?php if (empty($deposits)): ?>
                    <p>No unverified deposits found</p>
                <?php else: ?>
                    <?php foreach ($deposits as $deposit): ?>
                        <div class="deposit-item">
                            <button onclick="toggleDetails(<?php echo htmlspecialchars($deposit['DepositID']); ?>)">
                                <p><?php echo htmlspecialchars($deposit['Username']); ?></p> -
                                <p>#<?php echo htmlspecialchars($deposit['DepositID']); ?></p>
                            </button>

                            <div id="details-<?php echo htmlspecialchars($deposit['DepositID']); ?>" class="deposit-details">
                                <p>Deposit ID: #<span><?php echo htmlspecialchars($deposit['DepositID']); ?></span></p>
                                <p>Username: <span><?php echo htmlspecialchars($deposit['Username']); ?></span></p>
                                <p>Amount: ETB <span><?php echo htmlspecialchars($deposit['Amount']); ?></span></p>
                                <div>
                                    <?php if (!empty($deposit['Receipt'])): ?>
                                        <!-- Use direct URL from ImgBB -->
                                        <a href="<?php echo htmlspecialchars($deposit['Receipt']); ?>" target="_blank">
                                            <img src="<?php echo htmlspecialchars($deposit['Receipt']); ?>" alt="Receipt Image">
                                        </a>
                                    <?php else: ?>
                                        <p>No receipt available</p>
                                    <?php endif; ?>
                                </div>

                                <form method="post" action="" onsubmit="showSpinner()">
                                    <input type="hidden" name="deposit_id" value="<?php echo htmlspecialchars($deposit['DepositID']); ?>">
                                    <button type="submit" name="verify" id="verify">Verify</button>
                                    <button type="submit" name="decline" id="decline">Decline</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<footer>
    <div id="terms">
        <a href="#">Privacy Policy</a>
        <a href="#">Terms of Service</a>
    </div>
    <div id="socialMediaIcons">
        <!-- (icons unchanged for brevity) -->
    </div>
    <h2>&copy;2024 Travel Express Admin</h2>
</footer>
</body>
</html>
