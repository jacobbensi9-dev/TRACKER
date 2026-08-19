<?php
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);

session_start();
header('Content-Type: application/json');

function send_json_response($status, $message) {
    ob_clean();
    echo json_encode(['status' => $status, 'message' => $message]);
    exit();
}

if (!isset($_SESSION['admin'])) {
    send_json_response('error', 'Unauthorized access. Please log in again.');
}

include 'connection.php';

if (!$conn) {
    send_json_response('error', 'Database connection failed.');
}

$current_section = isset($_SESSION['section']) ? mysqli_real_escape_string($conn, $_SESSION['section']) : '';

if (empty($current_section)) {
    send_json_response('error', 'No active section set in session.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['student_id'])) {
    send_json_response('error', 'Invalid request. No student ID provided.');
}

$raw_scanned = trim($_POST['student_id']);
$raw_scanned = str_replace('#', '', $raw_scanned);
$scanned_data = mysqli_real_escape_string($conn, $raw_scanned);

$student_found = null;
$section_filter = "LOWER(section) = LOWER('$current_section')";

if (is_numeric($scanned_data)) {
    $query = "SELECT id, first_name, last_name FROM student WHERE id = '$scanned_data' AND $section_filter LIMIT 1";
    $result = mysqli_query($conn, $query);
    if ($result && mysqli_num_rows($result) > 0) {
        $student_found = mysqli_fetch_assoc($result);
    }
}

if ($student_found === null && strpos($raw_scanned, ',') !== false) {
    $parts = explode(',', $raw_scanned);
    $last_name = mysqli_real_escape_string($conn, trim($parts[0]));
    $first_name = isset($parts[1]) ? mysqli_real_escape_string($conn, trim($parts[1])) : '';
    
    $query = "SELECT id, first_name, last_name FROM student WHERE last_name = '$last_name' AND first_name = '$first_name' AND $section_filter LIMIT 1";
    $result = mysqli_query($conn, $query);
    if ($result && mysqli_num_rows($result) > 0) {
        $student_found = mysqli_fetch_assoc($result);
    }
}

if ($student_found === null) {
    $name_parts = explode(' ', $raw_scanned);
    if (count($name_parts) >= 2) {
        $first_name = mysqli_real_escape_string($conn, $name_parts[0]);
        $last_name = mysqli_real_escape_string($conn, end($name_parts));
        
        $query = "SELECT id, first_name, last_name FROM student WHERE first_name = '$first_name' AND last_name = '$last_name' AND $section_filter LIMIT 1";
        $result = mysqli_query($conn, $query);
        if ($result && mysqli_num_rows($result) > 0) {
            $student_found = mysqli_fetch_assoc($result);
        }
    }
}

if ($student_found === null) {
    $query = "SELECT id, first_name, last_name FROM student WHERE (last_name LIKE '%$scanned_data%' OR first_name LIKE '%$scanned_data%') AND $section_filter LIMIT 1";
    $result = mysqli_query($conn, $query);
    if ($result && mysqli_num_rows($result) > 0) {
        $student_found = mysqli_fetch_assoc($result);
    }
}

if ($student_found === null) {
    send_json_response('error', 'Student not found in section "' . $current_section . '" for: ' . $raw_scanned);
}

$student_id = (int)$student_found['id'];
$student_name = $student_found['first_name'] . ' ' . $student_found['last_name'];
$today_date = date('Y-m-d');
$current_time = date('Y-m-d H:i:s');

// --- DUPLICATE SCAN CHECK ---
$duplicate_check = mysqli_query($conn, "SELECT id FROM attendance WHERE student_id = $student_id AND date = '$today_date' LIMIT 1");
if ($duplicate_check && mysqli_num_rows($duplicate_check) > 0) {
    send_json_response('warning', '⚠️ Student is already in the list!');
}

$insert_query = "INSERT INTO attendance (student_id, status, date) VALUES ($student_id, 'Present', '$today_date')";

if (mysqli_query($conn, $insert_query)) {
    mysqli_query($conn, "UPDATE student SET status = 'Present', time_in = '$current_time' WHERE id = $student_id");
    mysqli_query($conn, "INSERT INTO attendance_log (student_id, attendance_date, status) VALUES ($student_id, '$today_date', 'Present')");

    send_json_response('success', '✅ ' . $student_name . ' scanned successfully!');
} else {
    send_json_response('error', 'Database error: ' . mysqli_error($conn));
}
?>