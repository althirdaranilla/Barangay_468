<?php
// Simulating user authentication - in a real application, this would come from session
require "../database/connection.php";
require "../database/log_activity.php";
require "./components/getIcon.php";
$isAdmin = true;
$admin_name = $_SESSION['user_name'];
$user_role = $_SESSION['user_position'];

log_activity($_SESSION["user_position"], "Viewed", "Permit Requests", $conn);

$sql_permit = "SELECT * FROM permit_requests ORDER BY date_requested DESC";
$result_permit = $conn->query($sql_permit);
if ($result_permit === false) {
    die("Error retrieving announcements: " . $conn->error);
}

$permitRequests = [];
while ($row = $result_permit->fetch_assoc()) {
    $permitRequests[] = $row;
}
// Navigation menu items
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['approve']) || isset($_POST['reject'])) {
        $status = 'Rejected';
        if (isset($_POST['approve'])) {
            $status = 'Approved';
        } else if (isset($_POST['reject'])) {
            $status = 'Rejected';
        }
        $id = $_POST['id'];
        try {
            $stmt = $conn->prepare("UPDATE permit_requests SET status=? WHERE id=?");
            $stmt->bind_param("ss", $status, $id);
            $stmt->execute();
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit();
        } catch (Exception $e) {
            echo "<script>";
            echo "console.log('" . $e . "');";
            echo "</script>";
        }
    }
    if (isset($_POST['edit'])) {
        $_SESSION['current_data'] = $_POST['id'];
        header('Location: EditPermit.php');
        exit();
    }
    if (isset($_POST['delete'])) {
        $id = $_POST['id'];
        try {
            $stmt = $conn->prepare("DELETE FROM permit_requests WHERE id=?");
            $stmt->bind_param("s", $id);
            $stmt->execute();
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit();
        } catch (Exception $e) {
            echo "<script>";
            echo "console.log('" . $e . "');";
            echo "</script>";
        }
    }
}
// Status colorsiuuuuuuuuuuuuuuuuuuuuuuuuuuuuuuuuu
$statusColors = [
    'Printing' => '#17a2b8',
    'Approved' => '#28a745',
    'Rejected' => '#dc3545',
    'Pending' => '#ffc107'
];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Manage Permit Requests</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
            min-height: 100vh;
            display: flex;
            overflow-x: hidden; /* ✅ Prevent horizontal overflow */
        }

        .admin-sidebar {
            width: 280px;
            background: linear-gradient(135deg, #2980b9 0%, #6dd5fa 100%);
            padding: 20px 0;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            position: fixed;
            overflow-y: auto;
            height: 100vh;
            z-index: 1000;
        }

        .admin-logo {
            display: flex;
            align-items: center;
            padding: 0 20px;
            margin-bottom: 30px;
        }

        .admin-logo-icon {
            width: 50px;
            height: 50px;
            background: #fff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .admin-logo-text {
            color: white;
            font-size: 14px;
            font-weight: 600;
            text-transform: uppercase;
            line-height: 1.2;
        }

        .admin-nav-menu {
            list-style: none;
        }

        .admin-nav-item {
            margin-bottom: 2px;
        }

        .admin-nav-link {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            color: rgba(255,255,255,0.9);
            text-decoration: none;
            transition: all 0.3s ease;
            position: relative;
            border-left: 3px solid transparent;
            font-size: 14px;
            cursor: pointer;
        }

        .admin-nav-link:hover, .admin-nav-link.active {
            background: rgba(255,255,255,0.1);
            border-left-color: #fff;
            color: #fff;
        }

        .admin-nav-link.expandable {
            justify-content: space-between;
        }

        .admin-nav-link-content {
            display: flex;
            align-items: center;
            flex: 1;
        }

        .admin-nav-icon {
            width: 20px;
            height: 20px;
            margin-right: 15px;
            color: rgba(255,255,255,0.9);
            flex-shrink: 0;
        }

        .admin-nav-icon svg {
            width: 100%;
            height: 100%;
        }

        .admin-dropdown-icon {
            width: 16px;
            height: 16px;
            color: rgba(255,255,255,0.7);
            transition: transform 0.3s ease;
        }

        .admin-nav-link.expanded .admin-dropdown-icon {
            transform: rotate(180deg);
        }

        .admin-submenu {
            max-height: 0;
            overflow: hidden;
            background: rgba(0,0,0,0.1);
            transition: max-height 0.3s ease;
        }

        .admin-submenu.expanded {
            max-height: 1000px;
        }

        .admin-submenu-item {
            display: flex;
            align-items: center;
            padding: 12px 20px 12px 60px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            font-size: 13px;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }

        .admin-submenu-item:hover, .admin-submenu-item.active {
            background: rgba(255,255,255,0.1);
            border-left-color: rgba(255,255,255,0.5);
            color: #fff;
        }

        .admin-submenu-icon {
            width: 12px;
            height: 12px;
            margin-right: 12px;
            color: rgba(255,255,255,0.6);
        }

        .admin-logout-section {
            margin-top: 30px;
        }

        .admin-main-content {
            flex: 1;
            margin-left: 280px;
            padding: 20px;
            width: calc(100% - 280px);
            overflow-x: hidden; 
            height: 100vh; 
            overflow-y: auto; 
            box-sizing: border-box;
        }

        .admin-main-content::-webkit-scrollbar {
            width: 8px;
        }

        .admin-main-content::-webkit-scrollbar-thumb {
            background-color: rgba(0, 0, 0, 0.2);
            border-radius: 10px;
        }

        .admin-header {
            background: #fff;
            padding: 20px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .admin-welcome-text {
            font-size: 24px;
            font-weight: 600;
            color: #333;
        }

        .admin-header-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .admin-search-container {
            position: relative;
        }

        .admin-search-input {
            padding: 10px 15px 10px 40px;
            border: 2px solid #e0e0e0;
            border-radius: 25px;
            width: 250px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }

        .admin-search-input:focus {
            outline: none;
            border-color: #4a90e2;
        }

        .admin-search-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            width: 18px;
            height: 18px;
            color: #999;
        }

        .admin-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #4a90e2, #357abd);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 16px;
        }

        .admin-dashboard-section {
            background: #fff;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .admin-section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .admin-section-title {
            font-size: 18px;
            font-weight: 600;
            color: #333;
        }

        .admin-table-controls {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .admin-entries-control {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .admin-entries-select {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }

        .admin-table-container {
            overflow-x: hidden;
            overflow-y: auto; 
            max-height: 60vh; 
            margin-bottom: 20px;
        }

        .admin-table-container::-webkit-scrollbar {
            width: 8px;
        }

        .admin-table-container::-webkit-scrollbar-thumb {
            background-color: rgba(0, 0, 0, 0.2);
            border-radius: 10px;
        }

        .admin-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
        }

        .admin-table th, .admin-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        .admin-table th {
            background-color: #f8f9fa;
            font-weight: 600;
            color: #495057;
            position: sticky;
            top: 0;
        }

        .admin-table tr:hover {
            background-color: #f8f9fa;
        }

        .admin-status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
            text-align: center;
            min-width: 80px;
        }

        .admin-action-buttons {
            display: flex;
            gap: 10px;
        }

        .admin-btn-action {
            background: none;
            border: none;
            cursor: pointer;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .admin-btn-edit {
            color: #3498db;
        }

        .admin-btn-edit:hover {
            background-color: rgba(52, 152, 219, 0.1);
        }

        .admin-btn-delete, .admin-btn-reject{
            color: #e74c3c;
        }

        .admin-btn-delete:hover, .admin-btn-reject:hover{
            background-color: rgba(231, 76, 60, 0.1);
        }
        .admin-btn-approve {
            color: #00ff2aff;
        }

        .admin-btn-approve:hover {
            background-color: rgba(46, 228, 36, 0.1);
        }

        .admin-btn-print {
            color: #17a2b8;
        }

        .admin-btn-print:hover {
            background-color: rgba(23, 162, 184, 0.1);
        }

        .admin-action-icon {
            width: 16px;
            height: 16px;
        }

        .admin-table-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
        }

        .admin-entries-info {
            color: #6c757d;
        }

        .admin-pagination {
            margin: 0;
        }

        .admin-page-link {
            color: #3498db;
            border: 1px solid #dee2e6;
            padding: 0.5rem 0.75rem;
            text-decoration: none;
            display: inline-block;
        }

        .admin-page-item.active .admin-page-link {
            background-color: #3498db;
            border-color: #3498db;
            color: white;
        }

        .admin-mobile-menu {
            display: none;
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1000;
            background: rgba(255,255,255,0.9);
            border: none;
            border-radius: 8px;
            padding: 10px;
            cursor: pointer;
        }

        @media (max-width: 768px) {
            .admin-sidebar {
                position: fixed;
                left: -280px;
                top: 0;
                bottom: 0;
                transition: left 0.3s ease;
            }

            .admin-sidebar.active {
                left: 0;
            }

            .admin-mobile-menu {
                display: block;
            }

            .admin-main-content {
                margin-left: 0;
                width: 100%;
            }

            .admin-header {
                flex-direction: column;
                gap: 15px;
            }

            .admin-search-input {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <?php require "./components/sidebar.php"?>

        <!-- Main Content -->
        <div class="admin-main-content">
            <div class="admin-header">
                <h1 class="admin-welcome-text">Welcome, <?php echo $admin_name; ?></h1>
                <div class="admin-header-right">
                    <div class="admin-search-container">
                        <div class="admin-search-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/>
                            </svg>
                        </div>
                        <input type="text" class="admin-search-input" placeholder="Search permit requests...">
                    </div>
                    <div class="admin-avatar">A</div>
                </div>
            </div>

            <div class="admin-dashboard-section">
                <div class="admin-section-header">
                    <h2 class="admin-section-title">List of Permit Request</h2>
                    <div class="admin-table-controls">
                        <div class="admin-entries-control">
                            <span>Show</span>
                            <select class="admin-entries-select">
                                <option value="5" selected>5</option>
                                <option value="10">10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                            </select>
                            <span>entries</span>
                        </div>
                    </div>
                </div>

                <div class="admin-table-container">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Permit ID</th>
                                <th>Fullname</th>
                                <th>Email</th>
                                <th>Purpose</th>
                                <th>Permit Type</th>
                                <th>Date Requested</th>
                                <th>Date Issued</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($permitRequests as $request): ?>
                            <tr>
                                <td><?php echo $request['id']; ?></td>
                                <td><?php echo $request['first_name'] . " " . $request['middle_name'] . " " . $request['last_name']; ?></td>
                                <td><?php echo $request['email']; ?></td>
                                <td><?php echo $request['purpose']; ?></td>
                                <td><?php echo $request['permit_type']; ?></td>
                                <td><?php echo $request['date_requested']; ?></td>
                                <td><?php echo $request['date_issued']; ?></td>
                                <td>
                                    <span class="admin-status-badge" style="background-color: <?php echo $statusColors[$request['status']]; ?>; color: white;">
                                        <?php echo $request['status']; ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="POST">
                                        <div class="admin-action-buttons">
                                            <input type="hidden" name="id" value="<?php echo $request['id'] ?>">
                                            <?php if ($request['status'] == 'Pending'): ?>
                                                <button class="admin-btn-action admin-btn-approve" title="Approve" type="submit" name="approve">
                                                    <?php echo getIcon('approve'); ?>
                                                </button>
                                                <button class="admin-btn-action admin-btn-reject" title="Reject" type="submit" name="reject">
                                                    <?php echo getIcon('reject'); ?>
                                                </button>
                                                <button class="admin-btn-action admin-btn-edit" title="Edit" type="submit" name="edit">
                                                    <?php echo getIcon('edit'); ?>
                                                </button>
                                            <?php elseif ($request['status'] == 'Approved'): ?>
                                                <button class="admin-btn-action admin-btn-edit" title="Edit" type="submit" name="edit">
                                                    <?php echo getIcon('edit'); ?>
                                                </button>
                                            <?php endif; ?>
                                            <button class="admin-btn-action admin-btn-delete" title="Delete" type="submit" name="delete">
                                                <?php echo getIcon('delete'); ?>
                                            </button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="admin-table-footer">
                    <div class="admin-entries-info">
                        Showing 1 to <?php echo count($permitRequests); ?> of <?php echo count($permitRequests); ?> entries
                    </div>
                    <nav class="admin-pagination">
                        <ul style="display: flex; list-style: none; gap: 5px;">
                            <li><a href="#" class="admin-page-link">Previous</a></li>
                            <li class="admin-page-item active"><a href="#" class="admin-page-link">1</a></li>
                            <li><a href="#" class="admin-page-link">Next</a></li>
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <button class="admin-mobile-menu">
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="currentColor">
            <path d="M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z"/>
        </svg>
    </button>

    <script>
        // JavaScript to handle submenu toggling
        document.querySelectorAll('.admin-nav-link.expandable').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const submenu = this.nextElementSibling;
                if (submenu && submenu.classList.contains('admin-submenu')) {
                    submenu.classList.toggle('expanded');
                    this.classList.toggle('expanded');
                }
            });
        });

        // Mobile menu toggle
        const mobileMenuButton = document.querySelector('.admin-mobile-menu');
        const sidebar = document.querySelector('.admin-sidebar');

        mobileMenuButton.addEventListener('click', function() {
            sidebar.classList.toggle('active');
        });

        // Search functionality
        const searchInput = document.querySelector('.admin-search-input');
        const tableRows = document.querySelectorAll('.admin-table tbody tr');

        searchInput.addEventListener('input', function() {
            const searchText = this.value.toLowerCase();
            
            tableRows.forEach(row => {
                const rowText = row.textContent.toLowerCase();
                if (rowText.includes(searchText)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });

        // Entries select functionality
        const entriesSelect = document.querySelector('.admin-entries-select');
        
        entriesSelect.addEventListener('change', function() {
            // In a real application, this would reload the table with the selected number of entries
            console.log('Show ' + this.value + ' entries');
        });
    </script>
</body>
</html>