<?php
session_start();

require "../database/connection.php";
require "../database/log_activity.php";
require "./components/getIcon.php";
require "./components/auth.php";

$adminName = $_SESSION['user_name'] ?? 'Admin';

if (!isset($_SESSION['active_page']) || $_SESSION['active_page'] != 'staff') {
    log_activity($_SESSION['user_position'] ?? 'Admin', "Viewed", "Edit Staff", $conn);
    $_SESSION['active_page'] = 'staff';
}

// Validate current_data
if (!isset($_SESSION['current_data'])) {
    header('Location: ManageStaffs.php');
    exit;
}

$number = (int)$_SESSION['current_data'];
$staff = null;

// Fetch staff row (prepared)
$stmt = $conn->prepare("SELECT number, id, full_name, role, status FROM staff WHERE number = ?");
$stmt->bind_param("i", $number);
$stmt->execute();
$result = $stmt->get_result();
$staff = $result->fetch_assoc();
$stmt->close();

if (!$staff) {
    // If record not found
    header('Location: ManageStaffs.php');
    exit;
}

// Helper: split full_name to first/middle/last for display
// If your full_name format is "First M. Last" this will work decently.
// (Not perfect for multiple last names, but ok.)
$full = trim($staff['full_name'] ?? '');
$parts = preg_split('/\s+/', $full);

$first_name = $parts[0] ?? '';
$middle_name = '';
$last_name = '';

if (count($parts) === 2) {
    $last_name = $parts[1];
} elseif (count($parts) >= 3) {
    $middle_name = rtrim($parts[1], '.'); // remove dot if "M."
    $last_name = implode(' ', array_slice($parts, 2));
}

// Handle form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Cancel
    if (isset($_POST['cancel'])) {
        header('Location: ManageStaffs.php');
        exit;
    }

    // Edit / Save
    if (isset($_POST['edit'])) {
        $first_name_in  = trim($_POST['first_name'] ?? '');
        $middle_name_in = trim($_POST['middle_name'] ?? '');
        $last_name_in   = trim($_POST['last_name'] ?? '');
        $role           = trim($_POST['role'] ?? '');
        $status         = trim($_POST['status'] ?? '');

        // Build full_name again: "First M. Last"
        $middle_initial = '';
        if ($middle_name_in !== '') {
            $middle_initial = strtoupper(substr($middle_name_in, 0, 1)) . '.';
        }
        $full_name = trim($first_name_in . ' ' . $middle_initial . ' ' . $last_name_in);

        // Basic validation
        if ($first_name_in === '' || $last_name_in === '' || $role === '' || ($status !== 'active' && $status !== 'inactive')) {
            $error = "Please fill in required fields correctly.";
        } else {
            $stmt = $conn->prepare("UPDATE staff SET full_name = ?, role = ?, status = ? WHERE number = ?");
            $stmt->bind_param("sssi", $full_name, $role, $status, $number);

            if ($stmt->execute()) {
                log_activity($_SESSION["user_position"] ?? 'Admin', "Updated", "a Staff", $conn);
                $stmt->close();
                header('Location: ManageStaffs.php');
                exit;
            } else {
                $error = "Failed to update staff. Please try again.";
                $stmt->close();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Edit Staff</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f8f9fa; min-height: 100vh; display: flex; }

        .admin-sidebar {
            width: 280px;
            background: linear-gradient(135deg, #2980b9 0%, #6dd5fa 100%);
            padding: 20px 0;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
            position: fixed;
            overflow-y: auto;
            height: 100vh;
            z-index: 1000;
        }

        .admin-main-content { width: 100%; flex: 1; margin-left: 280px; padding: 20px; }

        .admin-header {
            background: #fff;
            padding: 20px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        .admin-welcome-text { font-size: 24px; font-weight: 600; color: #333; }
        .admin-avatar {
            width: 40px; height: 40px; border-radius: 50%;
            background: linear-gradient(135deg, #4a90e2, #357abd);
            display: flex; align-items: center; justify-content: center;
            color: white; font-weight: 600; font-size: 16px;
        }

        .admin-dashboard-section {
            background: #fff;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }

        .admin-section-title { font-size: 22px; font-weight: 600; color: #2c3e50; margin-bottom: 10px; }

        .admin-form-container { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; }
        .admin-form-group { margin-bottom: 20px; }
        .admin-form-label { display: block; margin-bottom: 8px; font-weight: 600; color: #2c3e50; }
        .admin-form-input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }
        .admin-form-input:focus { outline: none; border-color: #3498db; }

        .admin-form-fullwidth { grid-column: 1 / -1; }

        .admin-form-actions {
            grid-column: 1 / -1;
            display: flex;
            justify-content: flex-end;
            gap: 15px;
            margin-top: 30px;
        }

        .admin-form-select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            background-color: white;
        }

        .admin-btn-cancel {
            background: #6c757d;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
        }
        .admin-btn-submit {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }

        .alert-danger {
            padding: 12px 15px;
            border-radius: 8px;
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            margin-bottom: 15px;
        }

        @media (max-width: 1024px) { .admin-form-container { grid-template-columns: 1fr; } }
    </style>
</head>

<body>
    <div class="admin-container">
        <?php require "./components/sidebar.php"; ?>

        <div class="admin-main-content">
            <div class="admin-header">
                <h1 class="admin-welcome-text">Welcome, <?php echo htmlspecialchars($adminName); ?></h1>
                <div class="admin-header-right">
                    <div class="admin-avatar">A</div>
                </div>
            </div>

            <div class="admin-dashboard-section">
                <h2 class="admin-section-title">Edit Staff</h2>

                <?php if (!empty($error)): ?>
                    <div class="alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <form id="staffForm" method="POST" class="admin-form-container">

                    <div class="admin-form-group admin-form-fullwidth">
                        <label class="admin-form-label">First Name</label>
                        <input type="text" name="first_name" class="admin-form-input"
                               value="<?php echo htmlspecialchars($first_name); ?>" required>
                    </div>

                    <div class="admin-form-group admin-form-fullwidth">
                        <label class="admin-form-label">Middle Name</label>
                        <input type="text" name="middle_name" class="admin-form-input"
                               value="<?php echo htmlspecialchars($middle_name); ?>">
                    </div>

                    <div class="admin-form-group admin-form-fullwidth">
                        <label class="admin-form-label">Last Name</label>
                        <input type="text" name="last_name" class="admin-form-input"
                               value="<?php echo htmlspecialchars($last_name); ?>" required>
                    </div>

                    <div class="admin-form-group admin-form-fullwidth">
                        <label class="admin-form-label">Role</label>
                        <input type="text" name="role" class="admin-form-input"
                               value="<?php echo htmlspecialchars($staff['role']); ?>" required>
                    </div>

                    <div class="admin-form-group admin-form-fullwidth">
                        <label class="admin-form-label">Status</label>
                        <select name="status" class="admin-form-select" required>
                            <option value="active" <?php echo strtolower($staff['status']) === "active" ? "selected" : ""; ?>>Active</option>
                            <option value="inactive" <?php echo strtolower($staff['status']) === "inactive" ? "selected" : ""; ?>>Inactive</option>
                        </select>
                    </div>

                    <div class="admin-form-actions">
                        <!-- type button so it won't submit -->
                        <button type="button" class="admin-btn-cancel" id="cancelBtn">Cancel</button>

                        <button type="submit" class="admin-btn-submit" name="edit">
                            Save Staff
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('cancelBtn').addEventListener('click', function () {
            if (confirm('Are you sure you want to cancel? All unsaved changes will be lost.')) {
                const form = document.getElementById('staffForm');
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'cancel';
                input.value = '1';
                form.appendChild(input);
                form.submit();
            }
        });
    </script>
</body>
</html>
