<?php
if(!isset($_SESSION['logged_in'])){
    header('Location: ../logout.php');
    exit();
}
if(isset($_SESSION['is_admin']) && !$_SESSION['is_admin']){
    header('Location: ../resident/Dashboard.php');
    exit();
}