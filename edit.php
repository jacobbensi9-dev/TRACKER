<?php
include 'connection.php';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if(isset($_POST['update_student'])) {
    $first = mysqli_real_escape_string($conn, $_POST['first_name']);
    $last = mysqli_real_escape_string($conn, $_POST['last_name']);
    mysqli_query($conn, "UPDATE student SET first_name='$first', last_name='$last' WHERE id=$id");
    header("Location: dashboard.php?view=roster");
    exit();
}

$result = mysqli_query($conn, "SELECT * FROM student WHERE id=$id");
$student = mysqli_fetch_assoc($result);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Student</title>
    <style>
        body { background: #0f172a; color: white; padding: 50px; font-family: sans-serif; }
        form { background: #1e293b; padding: 20px; border-radius: 8px; width: 300px; border: 1px solid rgba(255,255,255,0.1); }
        input { width: 100%; padding: 10px; margin: 10px 0; border-radius: 4px; border: 1px solid rgba(255,255,255,0.2); background: #0f172a; color: white; box-sizing: border-box; }
        button { width: 100%; padding: 10px; background: #0284c7; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; }
        button:hover { background: #0369a1; }
    </style>
</head>
<body>
<h2>Edit Student</h2>
<form method="POST">
    <label>First Name</label>
    <input type="text" name="first_name" value="<?php echo htmlspecialchars($student['first_name'] ?? ''); ?>" required>
    <label>Last Name</label>
    <input type="text" name="last_name" value="<?php echo htmlspecialchars($student['last_name'] ?? ''); ?>" required>
    <button type="submit" name="update_student">Save Changes</button>
</form>
</body>
</html>