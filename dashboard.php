<?php
session_start();
require __DIR__ . '/config/db.php';

// Protect page: redirect to login if not signed in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];
$role = $_SESSION['role'];
$message = '';
$message_type = 'success';

// Handle New Appointment Booking with Double-Booking Prevention
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_appointment'])) {
    $service = trim($_POST['service_name']);
    $date = $_POST['appointment_date'];
    $time = $_POST['appointment_time'];
    $notes = trim($_POST['notes']);

    if (empty($service) || empty($date) || empty($time)) {
        $message = "Please fill in the service, date, and time.";
        $message_type = 'error';
    } else {
        $checkStmt = $pdo->prepare("
            SELECT COUNT(*) FROM appointments 
            WHERE service_name = ? 
              AND appointment_date = ? 
              AND appointment_time = ? 
              AND status != 'Cancelled'
        ");
        $checkStmt->execute([$service, $date, $time]);
        $conflictCount = $checkStmt->fetchColumn();

        if ($conflictCount > 0) {
            $message = "Sorry, $service is already booked on $date at " . substr($time, 0, 5) . ". Please choose another time.";
            $message_type = 'error';
        } else {
            $stmt = $pdo->prepare("INSERT INTO appointments (user_id, service_name, appointment_date, appointment_time, notes) VALUES (?, ?, ?, ?, ?)");
            if ($stmt->execute([$user_id, $service, $date, $time, $notes])) {
                $message = "Appointment booked successfully!";
                $message_type = 'success';
            } else {
                $message = "Could not book appointment. Try again.";
                $message_type = 'error';
            }
        }
    }
}

// Handle Cancel Appointment (Client or Admin)
if (isset($_GET['cancel_id'])) {
    $cancel_id = (int)$_GET['cancel_id'];
    if ($role === 'admin') {
        $stmt = $pdo->prepare("UPDATE appointments SET status = 'Cancelled' WHERE id = ?");
        $stmt->execute([$cancel_id]);
    } else {
        $stmt = $pdo->prepare("UPDATE appointments SET status = 'Cancelled' WHERE id = ? AND user_id = ?");
        $stmt->execute([$cancel_id, $user_id]);
    }
    header("Location: dashboard.php");
    exit;
}

// Handle Confirm / Complete Appointment (Admin only)
if ($role === 'admin' && isset($_GET['status_id']) && isset($_GET['new_status'])) {
    $status_id = (int)$_GET['status_id'];
    $new_status = $_GET['new_status'];
    if (in_array($new_status, ['Confirmed', 'Completed'])) {
        $stmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, $status_id]);
    }
    header("Location: dashboard.php");
    exit;
}

// Fetch Appointments (Admins see all with client names; Clients see only their own)
if ($role === 'admin') {
    $stmt = $pdo->query("SELECT a.*, u.full_name FROM appointments a JOIN users u ON a.user_id = u.id ORDER BY a.appointment_date ASC, a.appointment_time ASC");
} else {
    $stmt = $pdo->prepare("SELECT * FROM appointments WHERE user_id = ? ORDER BY appointment_date ASC, appointment_time ASC");
    $stmt->execute([$user_id]);
}
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Clinic Booking System</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f1f5f9; margin: 0; color: #1e293b; }
        .navbar { background: #1e293b; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .navbar a { color: #f87171; text-decoration: none; font-weight: bold; }
        .container { max-width: 960px; margin: 30px auto; padding: 0 20px; }
        .card { background: white; padding: 24px; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.06); margin-bottom: 24px; }
        h3 { margin-top: 0; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; }
        input, select { width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; }
        button { padding: 10px 18px; background: #10b981; color: white; border: none; border-radius: 6px; font-weight: bold; cursor: pointer; margin-top: 12px; }
        button:hover { background: #059669; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e2e8f0; font-size: 14px; }
        th { background: #f8fafc; }
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; }
        .Pending { background: #fef3c7; color: #b45309; }
        .Confirmed { background: #dbeafe; color: #1d4ed8; }
        .Completed { background: #dcfce7; color: #15803d; }
        .Cancelled { background: #fee2e2; color: #b91c1c; }
        .alert-success { background: #dcfce7; color: #15803d; padding: 12px; border-radius: 6px; margin-bottom: 16px; font-weight: 500; }
        .alert-error { background: #fee2e2; color: #b91c1c; padding: 12px; border-radius: 6px; margin-bottom: 16px; font-weight: 500; }
        .action-link { font-size: 13px; margin-right: 8px; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>

<div class="navbar">
    <div><strong>Clinic Booking Portal</strong> | Welcome, <?= htmlspecialchars($full_name) ?> (<?= ucfirst($role) ?>)</div>
    <a href="logout.php">Logout</a>
</div>

<div class="container">
    <?php if ($message): ?>
        <div class="<?= $message_type === 'error' ? 'alert-error' : 'alert-success' ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <h3>Book a New Appointment</h3>
        <form method="POST">
            <div class="form-grid">
                <div>
                    <label>Service</label>
                    <select name="service_name" required>
                        <option value="General Consultation">General Consultation</option>
                        <option value="Dental Checkup">Dental Checkup</option>
                        <option value="Eye Exam">Eye Exam</option>
                        <option value="Lab Test">Lab Test</option>
                    </select>
                </div>
                <div>
                    <label>Date</label>
                    <input type="date" name="appointment_date" min="<?= date('Y-m-d') ?>" required>
                </div>
                <div>
                    <label>Time</label>
                    <input type="time" name="appointment_time" required>
                </div>
                <div>
                    <label>Notes (Optional)</label>
                    <input type="text" name="notes" placeholder="e.g. Morning preferred">
                </div>
            </div>
            <button type="submit" name="book_appointment">Book Appointment</button>
        </form>
    </div>

    <div class="card">
        <h3><?= $role === 'admin' ? 'All Patient Appointments' : 'My Appointments' ?></h3>
        <?php if (empty($appointments)): ?>
            <p>No appointments scheduled yet.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <?php if ($role === 'admin'): ?><th>Client</th><?php endif; ?>
                        <th>Service</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Notes</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($appointments as $row): ?>
                        <tr>
                            <?php if ($role === 'admin'): ?>
                                <td><?= htmlspecialchars($row['full_name']) ?></td>
                            <?php endif; ?>
                            <td><?= htmlspecialchars($row['service_name']) ?></td>
                            <td><?= htmlspecialchars($row['appointment_date']) ?></td>
                            <td><?= htmlspecialchars(substr($row['appointment_time'], 0, 5)) ?></td>
                            <td><?= htmlspecialchars($row['notes']) ?></td>
                            <td><span class="badge <?= $row['status'] ?>"><?= $row['status'] ?></span></td>
                            <td>
                                <?php if ($role === 'admin' && $row['status'] === 'Pending'): ?>
                                    <a class="action-link" style="color:#2563eb;" href="?status_id=<?= $row['id'] ?>&new_status=Confirmed">Confirm</a>
                                <?php endif; ?>
                                <?php if ($role === 'admin' && $row['status'] === 'Confirmed'): ?>
                                    <a class="action-link" style="color:#059669;" href="?status_id=<?= $row['id'] ?>&new_status=Completed">Complete</a>
                                <?php endif; ?>
                                <?php if ($row['status'] !== 'Cancelled' && $row['status'] !== 'Completed'): ?>
                                    <a class="action-link" style="color:#dc2626;" href="?cancel_id=<?= $row['id'] ?>" onclick="return confirm('Cancel this appointment?')">Cancel</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
