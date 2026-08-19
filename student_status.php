<?php
session_start();

if(!isset($_SESSION['admin']) || !isset($_SESSION['adviser_id'])){
    header("Location: index.php");
    exit();
}

include 'connection.php';

$current_adviser_id = (int)$_SESSION['adviser_id'];

// --- SECTION HANDLING ENGINE ---
if (isset($_GET['section']) && !empty($_GET['section'])) {
    $_SESSION['section'] = mysqli_real_escape_string($conn, $_GET['section']);
}

$section_result = mysqli_query($conn, "
    SELECT section_name FROM section WHERE adviser_id = $current_adviser_id ORDER BY section_name ASC
");

if (!isset($_SESSION['section']) || empty($_SESSION['section'])) {
    $first_sec = mysqli_query($conn, "SELECT section_name FROM section WHERE adviser_id = $current_adviser_id ORDER BY section_name ASC LIMIT 1");
    if ($first_sec && mysqli_num_rows($first_sec) > 0) {
        $row = mysqli_fetch_assoc($first_sec);
        $_SESSION['section'] = $row['section_name'];
    } else {
        $_SESSION['section'] = '';
    }
}

$current_section = isset($_SESSION['section']) ? mysqli_real_escape_string($conn, $_SESSION['section']) : '';

// Fetch all recorded dates to compute absences accurately
$all_dates_result = mysqli_query($conn, "SELECT DISTINCT date FROM attendance");
$recorded_dates = [];
while ($d_row = mysqli_fetch_assoc($all_dates_result)) {
    $recorded_dates[] = $d_row['date'];
}
$total_school_days = count($recorded_dates);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Status - Absentees</title>
    <link rel="stylesheet" href="dashboard.css">
    <style>
        body { display: flex; margin: 0; background-color: #0b132b; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; overflow-x: hidden; }
        
        /* APP COLLAPSIBLE SIDEBAR */
        .app-sidebar {
            width: 280px;
            background: #121a2f;
            border-right: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 20px;
            box-sizing: border-box;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1000;
            transition: transform 0.3s ease, width 0.3s ease, padding 0.3s ease;
            overflow-y: auto;
        }
        .app-sidebar.collapsed {
            transform: translateX(-100%);
            width: 0;
            padding: 0;
            border-right: none;
            overflow: hidden;
        }
        .sidebar-top-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }
        .sidebar-brand h3 { color: #38bdf8; margin: 0; font-size: 1.2rem; }
        .sidebar-brand p { color: rgba(255,255,255,0.4); margin: 0; font-size: 0.75rem; }
        
        .toggle-sidebar-btn {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: white;
            padding: 6px 10px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.9rem;
            transition: background 0.2s;
        }
        .toggle-sidebar-btn:hover { background: rgba(56, 189, 248, 0.2); color: #38bdf8; }

        .sidebar-school-info {
            background: rgba(30, 41, 59, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            padding: 12px;
            margin-top: 15px;
            text-align: center;
        }
        .sidebar-school-info img {
            width: 100%;
            height: 120px;
            object-fit: cover;
            border-radius: 6px;
            margin-bottom: 8px;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar-school-info h4 { color: white; margin: 0 0 4px 0; font-size: 0.9rem; }
        .sidebar-school-info p { color: rgba(255,255,255,0.6); margin: 0; font-size: 0.75rem; line-height: 1.4; }

        /* Smooth Page Transition Animation */
        .main-wrapper {
            flex-grow: 1;
            margin-left: 280px;
            transition: margin-left 0.3s ease;
            padding: 24px;
            box-sizing: border-box;
            width: calc(100% - 280px);
            min-height: 100vh;
            animation: pageSlideUp 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
        .app-sidebar.collapsed ~ .main-wrapper {
            margin-left: 0;
            width: 100%;
        }

        @keyframes pageSlideUp {
            from {
                opacity: 0;
                transform: translateY(15px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .external-open-sidebar {
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 999;
            display: none;
        }
        .app-sidebar.collapsed ~ .external-open-sidebar {
            display: block;
        }

        .nav-view-btn { background: #0f172a; border: 1px solid rgba(255,255,255,0.12); color: rgba(255,255,255,0.6); padding: 10px; font-weight: 600; font-size: 0.85rem; border-radius: 10px; cursor: pointer; transition: all 0.2s ease; text-decoration: none; text-align: left; display: block; }
        .nav-view-btn:hover { border-color: rgba(56, 189, 248, 0.5); color: #ffffff; }
        .nav-view-btn.active-nav-btn { background: linear-gradient(135deg, #00bfff, #0284c7); color: white; border-color: transparent; box-shadow: 0 2px 8px rgba(0, 191, 255, 0.3); }

        .custom-sec-dropdown { position: relative; display: inline-block; }
        .sec-dropdown-btn { padding: 10px 15px; background: #0f172a; color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.4); border-radius: 20px; font-weight: bold; cursor: pointer; outline: none; display: flex; align-items: center; gap: 8px; }
        .sec-dropdown-menu { display: none; position: absolute; top: 110%; right: 0; min-width: 200px; background: #0f172a; border: 1px solid rgba(56, 189, 248, 0.3); border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.5); z-index: 1000; overflow: hidden; }
        .sec-dropdown-menu.show { display: block; }
        .sec-dropdown-item { display: flex; justify-content: space-between; align-items: center; padding: 10px 14px; border-bottom: 1px solid rgba(255,255,255,0.05); transition: background 0.2s; }
        .sec-dropdown-item:hover { background: rgba(56, 189, 248, 0.1); }
        .sec-dropdown-item .sec-title { color: #ffffff; text-decoration: none; font-weight: 500; font-size: 0.9rem; flex-grow: 1; cursor: pointer; }
        .sec-dropdown-item .sec-title.active { color: #38bdf8; font-weight: bold; }

        /* Full width content box */
        .page-content-box {
            width: 100% !important;
            background: rgba(30, 41, 59, 0.4);
            padding: 30px;
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.06);
            box-sizing: border-box;
            backdrop-filter: blur(12px);
        }

        /* View Graph Action Button Styles */
        .view-graph-btn {
            background: rgba(56, 189, 248, 0.15);
            color: #38bdf8;
            border: 1px solid rgba(56, 189, 248, 0.3);
            padding: 6px 14px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.2s ease;
        }
        .view-graph-btn:hover {
            background: rgba(56, 189, 248, 0.3);
            color: #ffffff;
            border-color: #38bdf8;
        }
    </style>
</head>
<body>

<!-- LEFT COLLAPSIBLE SIDEBAR -->
<div class="app-sidebar" id="appSidebar">
    <div>
        <div class="sidebar-top-header">
            <div class="sidebar-brand">
                <h3>Asian School</h3>
                <p>Attendance Portal</p>
            </div>
            <button type="button" class="toggle-sidebar-btn" id="closeSidebarBtn" title="Close Sidebar">✕</button>
        </div>

        <div style="display: flex; flex-direction: column; gap: 8px; margin-top: 15px;">
            <a href="attendance_graph.php" class="nav-view-btn"> Monthly Record</a>
            <a href="dashboard.php" class="nav-view-btn">Main Dashboard</a>
            <a href="student_status.php" class="nav-view-btn active-nav-btn">Student Status</a>
            <a href="logout.php" class="nav-view-btn" style="color: #ef4444; border-color: rgba(239,68,68,0.3);">Logout</a>
        </div>

        <!-- School Information Card Inside Sidebar -->

    </div>
    
    <div style="font-size: 0.75rem; color: rgba(255,255,255,0.3); text-align: center; margin-top: 15px;">
        Asian School &copy; 2026
    </div>
</div>

<!-- Button to reopen sidebar when closed -->
<button type="button" class="toggle-sidebar-btn external-open-sidebar" id="openSidebarBtn" title="Open Sidebar">☰ Menu</button>

<div class="main-wrapper">
    
    <!-- Top Header Bar -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; width: 100%;">
        <h1 style="color: white; margin: 0; font-size: 1.8rem; font-weight: 800;">Student Status - <span style="color: #38bdf8;">Absentees Record</span></h1>
        
        <!-- Custom Section Dropdown -->
        <div class="custom-sec-dropdown">
            <button type="button" class="sec-dropdown-btn" id="secDropdownBtn">
                <span><?php echo !empty($current_section) ? 'Section: ' . htmlspecialchars($current_section) : '-- Select Section --'; ?></span> ▾
            </button>
            <div class="sec-dropdown-menu" id="secDropdownMenu">
                <?php if($section_result && mysqli_num_rows($section_result) > 0): while($sec = mysqli_fetch_array($section_result)): 
                    $sec_val = $sec[0];
                    if(empty($sec_val)) continue;
                    $is_active = ($sec_val == $current_section);
                ?>
                    <div class="sec-dropdown-item">
                        <span class="sec-title <?php echo $is_active ? 'active' : ''; ?>" onclick="window.location.href='?section=<?php echo urlencode($sec_val); ?>';">
                            Section: <?php echo htmlspecialchars($sec_val); ?>
                        </span>
                    </div>
                <?php endwhile; else: ?>
                    <div class="sec-dropdown-item">
                        <span style="color: rgba(255,255,255,0.5); font-size: 0.85rem; padding: 5px;">No sections created yet.</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Full-Width Content Box -->
    <div class="page-content-box">
        <h3 style="color: #ef4444; margin-top: 0; margin-bottom: 5px; font-size: 1.2rem;">Whole School Year Absentee Record</h3>
        <p style="color: rgba(255,255,255,0.5); font-size: 0.85rem; margin: 0 0 8px 0;">Section: <?php echo htmlspecialchars($current_section); ?></p>
        <p style="color: #f59e0b; font-size: 0.8rem; margin-bottom: 25px; display: flex; align-items: center; gap: 5px;">
            ⚠️ Accumulated Absences Across All Recorded School Days
        </p>

        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="border-bottom: 2px solid rgba(255,255,255,0.1); color: #38bdf8; text-align: left; font-size: 0.8rem;">
                    <th style="padding: 12px 10px;">STUDENT NAME</th>
                    <th style="padding: 12px 10px; text-align: center;">PERMANENT ID</th>
                    <th style="padding: 12px 10px; text-align: center;">STATUS</th>
                    <th style="padding: 12px 10px; text-align: center;">TOTAL SCHOOL YEAR ABSENCES</th>
                    <th style="padding: 12px 10px; text-align: center;">ACTIONS</th> <!-- Added Actions Header -->
                </tr>
            </thead>
            <tbody>
                <?php
                $students_query = mysqli_query($conn, "
                    SELECT id, first_name, last_name 
                    FROM student 
                    WHERE section = '$current_section' AND adviser_id = $current_adviser_id 
                    ORDER BY last_name ASC
                ");

                if (mysqli_num_rows($students_query) > 0) {
                    while ($student = mysqli_fetch_assoc($students_query)) {
                        $s_id = $student['id'];
                        $s_name = htmlspecialchars($student['last_name']) . ", " . htmlspecialchars($student['first_name']);

                        // Count how many days this student was present
                        $present_count = 0;
                        if ($total_school_days > 0) {
                            $p_q = mysqli_query($conn, "SELECT COUNT(id) as cnt FROM attendance WHERE student_id = $s_id");
                            $p_r = mysqli_fetch_assoc($p_q);
                            $present_count = (int)$p_r['cnt'];
                        }

                        // Total Absences = Total Recorded School Days minus Present Days (ensuring it doesn't go below 0)
                        $total_absences = $total_school_days - $present_count;
                        if ($total_absences < 0) { $total_absences = 0; }
                ?>
                <tr style="border-bottom: 1px solid rgba(255,255,255,0.05); color: white; font-size: 0.9rem;">
                    <td style="padding: 14px 10px; font-weight: 500;"><?php echo $s_name; ?></td>
                    <td style="padding: 14px 10px; text-align: center; color: #38bdf8; font-family: monospace;">#<?php echo $s_id; ?></td>
                    <td style="padding: 14px 10px; text-align: center;">
                        <span style="background: rgba(239, 68, 68, 0.15); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.3); padding: 4px 12px; border-radius: 4px; font-size: 0.75rem; font-weight: bold;">RECORD</span>
                    </td>
                    <td style="padding: 14px 10px; text-align: center; color: #ef4444; font-weight: bold; font-size: 1rem;">
                        <?php echo $total_absences; ?> <span style="font-size: 0.75rem; display: inline; font-weight: normal; margin-left: 3px;">Absences</span>
                    </td>
                    <!-- Added View Graph Action Button Cell -->
                    <td style="padding: 14px 10px; text-align: center;">
                        <a href="student_graph.php?student_id=<?php echo $s_id; ?>" class="view-graph-btn">
                            View Status
                        </a>
                    </td>
                </tr>
                <?php
                    }
                } else {
                    echo "<tr><td colspan='5' style='text-align: center; padding: 30px; color: rgba(255,255,255,0.4); font-size: 0.9rem;'>No students found in this section.</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>

</div>

<script>
    // Collapsible Sidebar Toggle Script
    const appSidebar = document.getElementById('appSidebar');
    const closeSidebarBtn = document.getElementById('closeSidebarBtn');
    const openSidebarBtn = document.getElementById('openSidebarBtn');

    closeSidebarBtn.addEventListener('click', () => {
        appSidebar.classList.add('collapsed');
    });

    openSidebarBtn.addEventListener('click', () => {
        appSidebar.classList.remove('collapsed');
    });

    // Custom Section Dropdown toggle
    const secBtn = document.getElementById('secDropdownBtn');
    const secMenu = document.getElementById('secDropdownMenu');

    secBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        secMenu.classList.toggle('show');
    });

    window.addEventListener('click', () => {
        secMenu.classList.remove('show');
    });
</script>

</body>
</html>