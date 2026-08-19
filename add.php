<?php
session_start();
include 'connection.php'; // Updated to match your connection file name

// Ensure the user is logged in as an adviser/admin
if (!isset($_SESSION['admin']) || !isset($_SESSION['adviser_id'])) {
    header("Location: index.php");
    exit();
}

$current_adviser_id = (int)$_SESSION['adviser_id'];

if(isset($_POST['save_student']))
{
    // Capture input fields safely
    $last_name      = mysqli_real_escape_string($conn, $_POST['last_name']);
    $first_name     = mysqli_real_escape_string($conn, $_POST['first_name']);
    $middle_initial = mysqli_real_escape_string($conn, $_POST['middle_initial']);
    $section        = mysqli_real_escape_string($conn, $_POST['section']);

    // INSERT query including adviser_id to isolate students per user account
    $query = "INSERT INTO student (last_name, first_name, middle_initial, section, adviser_id, status, time_in) 
              VALUES ('$last_name', '$first_name', '$middle_initial', '$section', $current_adviser_id, 'Present', NOW())";

    if(mysqli_query($conn, $query)) {
        // Redirect back to the roster view cleanly
        header("Location: dashboard.php?view=roster");
        exit();
    } else {
        echo "Database Insertion Error: " . mysqli_error($conn);
    }
} else {
    header("Location: dashboard.php");
    exit();
}
?>