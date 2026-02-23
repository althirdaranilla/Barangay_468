<?php
require "../database/connection.php";
require "../database/log_activity.php";
require "./components/getIcon.php";

require "./components/auth.php";
$adminName = $_SESSION['user_name'];
log_activity($_SESSION['user_position'], "Viewed", "Edit Certificate", $conn);
// Navigation menu items

$id = $_SESSION['current_data'];
$certificate = [];
$current_data = $_SESSION['current_data'];
try {
    $sql = "SELECT * FROM certificate_requests WHERE id='" . $id . "'";
    $result_cert = $conn->query($sql);
    $certificate = $result_cert->fetch_assoc();
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $error = "Failed to load officials data.";
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $first_name = $_POST['first_name'];
        $middle_name = $_POST['middle_name'];
        $last_name = $_POST['last_name'];
        $email = $_POST['email'];
        $cellphone = $_POST['cellphone'];
        $address = $_POST['address'];
        $household_number = $_POST['household_number'];
        $purpose = $_POST['purpose'];
        $certificate_type = $_POST['certificate_type'];

        $sql = "UPDATE certificate_requests SET
                first_name=?, 
                middle_name=?, 
                last_name=?, 
                email=?, 
                cellphone=?, 
                address=?, 
                household_number=?, 
                purpose=?, 
                certificate_type=? 
            WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssssssss",
            $first_name, $middle_name, $last_name, $email, $cellphone, 
            $address, $household_number, $purpose, $certificate_type, $id
    );
    if ($stmt->execute()) {
        log_activity($_SESSION["user_position"], "Updated", "a Certificate Request", $conn);
        header('Location: CertificateRequest.php');
        die;
    } else {
        $stmt->close();
        echo "<script>console.log('Failed to create announcement.');</script>";
    }

}


// Common purposes for clearance
$purposes = [
    'Employment',
    'Business Permit',
    'School Requirement',
    'Visa Application',
    'Travel Abroad',
    'Government Transaction',
    'Bank Requirement',
    'Loan Application',
    'NBI Clearance',
    'Police Clearance',
    'Other'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Walk-in Clearance Request</title>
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
        }

        

        .admin-main-content {
            flex: 1;
            margin-left: 280px;
            padding: 20px;
            width: 100%;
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
            margin-bottom: 30px;
        }

        .admin-section-header {
            margin-bottom: 25px;
        }

        .admin-section-title {
            font-size: 22px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 10px;
        }

        .admin-section-subtitle {
            font-size: 16px;
            color: #7f8c8d;
        }

        .admin-form-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        .admin-form-group {
            margin-bottom: 20px;
        }

        .admin-form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
        }

        .admin-form-input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }

        .admin-form-input:focus {
            outline: none;
            border-color: #3498db;
        }

        .admin-form-select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            background-color: white;
            transition: border-color 0.3s ease;
        }

        .admin-form-select:focus {
            outline: none;
            border-color: #3498db;
        }

        .admin-form-textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            resize: vertical;
            min-height: 100px;
            transition: border-color 0.3s ease;
        }

        .admin-form-textarea:focus {
            outline: none;
            border-color: #3498db;
        }

        .admin-form-fullwidth {
            grid-column: 1 / -1;
        }

        .admin-form-actions {
            grid-column: 1 / -1;
            display: flex;
            justify-content: flex-end;
            margin-top: 20px;
        }

        .admin-btn-submit {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .admin-btn-submit:hover {
            background: linear-gradient(135deg, #2980b9, #3498db);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .admin-search-results {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-top: 20px;
            border: 2px dashed #e0e0e0;
        }

        .admin-search-results h4 {
            margin-bottom: 15px;
            color: #2c3e50;
        }

        .admin-resident-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .admin-info-item {
            display: flex;
            flex-direction: column;
        }

        .admin-info-label {
            font-size: 12px;
            color: #7f8c8d;
            margin-bottom: 5px;
        }

        .admin-info-value {
            font-weight: 600;
            color: #2c3e50;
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

        @media (max-width: 1024px) {
            .admin-form-container {
                grid-template-columns: 1fr;
            }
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
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <?php require "./components/sidebar.php" ?>
        
        <!-- Main Content -->
        <div class="admin-main-content">
            <div class="admin-header">
                <h1 class="admin-welcome-text">Welcome, <?php echo $adminName; ?></h1>
                <div class="admin-header-right">
                    <div class="admin-avatar">A</div>
                </div>
            </div>

            <div class="admin-dashboard-section">
                <div class="admin-section-header">
                    <h2 class="admin-section-title">Edit Certificate Request</h2>
                </div>

                <form id="certificateForm" class="admin-form-container" method="POST">
                    <!-- Search Resident Section -->
                    <div class="admin-form-fullwidth">
                        <h3 style="margin-bottom: 20px; color: #2c3e50; padding-bottom: 10px; border-bottom: 2px solid #f0f0f0;">Resident Details</h3>
                    </div>

                    <div class="admin-form-group">
                        <label class="admin-form-label">First Name</label>
                        <input type="text" name="first_name" class="admin-form-input" placeholder="Enter first name" value="<?php echo $certificate['first_name'] ?>">
                    </div>

                    <div class="admin-form-group">
                        <label class="admin-form-label">Middle Name</label>
                        <input type="text" name="middle_name" class="admin-form-input" placeholder="Enter middle name" value="<?php echo $certificate['middle_name'] ?>">
                    </div>

                    <div class="admin-form-group">
                        <label class="admin-form-label">Last Name</label>
                        <input type="text" name="last_name" class="admin-form-input" placeholder="Enter last name" value="<?php echo $certificate['last_name'] ?>">
                    </div>

                    <div class="admin-form-group">
                        <label class="admin-form-label">Email</label>
                        <input type="email" name="email" class="admin-form-input" placeholder="sample@gmail.com" value="<?php echo $certificate['email'] ?>">
                    </div>

                    <div class="admin-form-group">
                        <label class="admin-form-label">Cellphone No.</label>
                        <input type="tel" name="cellphone" class="admin-form-input" placeholder="Enter phone number" value="<?php echo $certificate['cellphone'] ?>">
                    </div>

                    <div class="admin-form-group">
                        <label class="admin-form-label">Address</label>
                        <input type="text" name="address" class="admin-form-input" placeholder="Enter address" value="<?php echo $certificate['address'] ?>">
                    </div>

                    <div class="admin-form-group">
                        <label class="admin-form-label">Household No.</label>
                        <input type="text" name="household_number" class="admin-form-input" placeholder="Enter address" value="<?php echo $certificate['household_number'] ?>">
                    </div>

                    <!-- Clearance Details Section -->
                    <div class="admin-form-fullwidth">
                        <h3 style="margin-bottom: 20px; color: #2c3e50; padding-bottom: 10px; border-bottom: 2px solid #f0f0f0;">Certificate Details</h3>
                    </div>

                    <div class="admin-form-group">
                        <label class="admin-form-label">Purpose</label>
                        <input type="text" name="purpose" class="admin-form-input" placeholder="Enter address" value="<?php echo $certificate['purpose'] ?>">
                    </div>
                    
                    <div class="admin-form-group">
                        <label class="admin-form-label">Type of Certificate</label>
                        <select name="certificate_type" class="admin-form-select" required>
                              <option value="" disabled>Select an option</option>
                              <option value="Certificate of Good Moral Character" <?php echo $certificate['certificate_type']=="Certificate of Good Moral Character" ? "selected" : ""?>>Certificate of Good Moral Character</option>
                              <option value="Residency Certificate" <?php echo $certificate['certificate_type'] == "Residency Certificate" ? "selected" : "" ?>>Residency Certificate</option>
                              <option value="Indigency Certificate" <?php echo $certificate['certificate_type'] == "Indigency Certificate" ? "selected" : "" ?>>Indigency Certificate</option>
                              <option value="Employment Certificate" <?php echo $certificate['certificate_type'] == "Employment Certificate" ? "selected" : "" ?>>Employment Certificate</option>
                        </select>
                    </div>

                    <div class="admin-form-actions">
                        <button type="submit" class="admin-btn-submit">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/>
                            </svg>
                            Save Certificate Request
                        </button>
                    </div>
                </form>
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

        // Form submission handling

        // Simulate resident search functionality
        const searchInputs = document.querySelectorAll('.admin-form-input');
        
        searchInputs.forEach(input => {
            input.addEventListener('input', function() {
                // In a real application, this would search for residents based on input
                console.log('Searching for resident with: ' + this.value);
            });
        });
    </script>
</body>
</html>