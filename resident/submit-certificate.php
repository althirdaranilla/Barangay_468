<?php
session_start();
require_once('includes/db_connect.php');


if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $stmt = $pdo->prepare("INSERT INTO certificate_requests (number) VALUES (NULL) ");
    $datetime_now = new DateTime('now');
    $datetime_now->setTimezone(new DateTimeZone("Etc/GMT-8"));
    if($stmt->execute()){
        $last_id = $pdo->lastInsertId();;
        $hex_id = sprintf('%06X', $last_id);
        $year_now = $datetime_now->format('Y');
        $id = "CER-" . $year_now . "-" . $hex_id;
        $user_id = $_SESSION['user_id'];
        $first_name = $_POST['first_name'];
        $middle_name = $_POST['middle_name'];
        $last_name = $_POST['last_name'];
        $birthdate = $_POST['birthdate'];
        $email = $_POST['email'];
        $cellphone = $_POST['cellphone'];
        $address = $_POST['address'];
        $household_number = $_POST['household_number'];
        $purpose = $_POST['purpose'];
        $certificate_type = $_POST['certificate_type'];
        $date_requested = $datetime_now->format('Y-m-d');

        $sql = "UPDATE certificate_requests 
            SET id=:id,
                user_id=:user_id, 
                first_name=:first_name, 
                middle_name=:middle_name, 
                last_name=:last_name, 
                birthdate=:birthdate,
                email=:email, 
                cellphone=:cellphone, 
                address=:address, 
                household_number=:household_number, 
                purpose=:purpose, 
                certificate_type=:certificate_type, 
                date_requested=:date_requested,
                status=:status
            WHERE number=:number";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':id' => $id,
            ':user_id' => $user_id,
            ':first_name' => $first_name,
            ':middle_name' => $middle_name,
            ':last_name' => $last_name,
            ':birthdate' => $birthdate,
            ':email' => $email,
            ':cellphone' => $cellphone,
            ':address' => $address,
            ':household_number' => $household_number,
            ':purpose' => $purpose,
            ':certificate_type' => $certificate_type,
            ':date_requested' => $date_requested,
            ':number' => $last_id,
            ':status' => "Pending"
        ]);
    }


    
    echo "<script>alert('Certificate request submitted successfully!'); window.location='RequestDocuments.php';</script>";
}
?>
