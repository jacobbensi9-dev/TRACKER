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

if (isset($_GET['delete_section']) && !empty($_GET['delete_section'])) {
    $sec_to_delete = mysqli_real_escape_string($conn, $_GET['delete_section']);
    mysqli_query($conn, "DELETE FROM section WHERE section_name = '$sec_to_delete' AND adviser_id = $current_adviser_id");
    
    if (isset($_SESSION['section']) && $_SESSION['section'] === $sec_to_delete) {
        unset($_SESSION['section']);
    }
    header("Location: dashboard.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_section'])) {
    $new_sec_name = mysqli_real_escape_string($conn, trim($_POST['new_section_name']));
    if (!empty($new_sec_name)) {
        @mysqli_query($conn, "INSERT IGNORE INTO section (section_name, adviser_id) VALUES ('$new_sec_name', $current_adviser_id)");
        $_SESSION['section'] = $new_sec_name;
        header("Location: dashboard.php");
        exit();
    }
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

$current_admin   = mysqli_real_escape_string($conn, $_SESSION['admin']);
$current_section = isset($_SESSION['section']) ? mysqli_real_escape_string($conn, $_SESSION['section']) : '';

// --- 1. DD/MM/YYYY DATE INTERPRETATION ENGINE ---
$raw_date = isset($_GET['view_date']) ? trim($_GET['view_date']) : '';

if (!empty($raw_date)) {
    $clean_date = str_replace('-', '/', $raw_date);
    $date_object = DateTime::createFromFormat('d/m/Y', $clean_date);
    $timestamp_parsed = $date_object ? $date_object->getTimestamp() : strtotime($raw_date);
} else {
    $timestamp_parsed = time(); 
}

$selected_date = date('Y-m-d', $timestamp_parsed);
$day   = date('d', $timestamp_parsed);
$month = date('m', $timestamp_parsed);
$year  = date('Y', $timestamp_parsed);
$header_formatted_date = date('d/m/Y', $timestamp_parsed);

// --- 2. MONTH CARD NAVIGATION ENGINE ---
$nav_month = isset($_GET['month']) ? (int)$_GET['month'] : (int)$month;
$nav_year  = isset($_GET['year']) ? (int)$_GET['year'] : (int)$year;

$current = strtotime("$nav_year-$nav_month-01");
$prev = strtotime("-1 month", $current);
$next = strtotime("+1 month", $current);

$prevMonth = date("m", $prev);
$prevYear  = date("Y", $prev);
$nextMonth = date("m", $next);
$nextYear  = date("Y", $next);

// --- 3. COUNTER QUERIES (Updated with adviser_id isolation) ---
$totalToday = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(a.id) AS total 
    FROM attendance a 
    JOIN student s ON a.student_id = s.id 
    WHERE a.date = '$selected_date' AND s.section = '$current_section' AND s.adviser_id = $current_adviser_id
"));

$totalMonth = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(a.id) AS total 
    FROM attendance a 
    JOIN student s ON a.student_id = s.id 
    WHERE MONTH(a.date) = $nav_month AND YEAR(a.date) = $nav_year AND s.section = '$current_section' AND s.adviser_id = $current_adviser_id
"));

// --- 4. SEVEN-DAY WEEK ISO TRACKER ---
$monday_date    = date('Y-m-d', strtotime('monday this week', $timestamp_parsed));
$tuesday_date   = date('Y-m-d', strtotime('tuesday this week', $timestamp_parsed));
$wednesday_date = date('Y-m-d', strtotime('wednesday this week', $timestamp_parsed));
$thursday_date  = date('Y-m-d', strtotime('thursday this week', $timestamp_parsed));
$friday_date    = date('Y-m-d', strtotime('friday this week', $timestamp_parsed));
$saturday_date  = date('Y-m-d', strtotime('saturday this week', $timestamp_parsed));
$sunday_date    = date('Y-m-d', strtotime('sunday this week', $timestamp_parsed));

function getDayCount($conn, $date, $section, $adviser_id) {
    $safedate = mysqli_real_escape_string($conn, $date);
    $q = mysqli_query($conn, "
        SELECT COUNT(a.id) AS total 
        FROM attendance a
        JOIN student s ON a.student_id = s.id
        WHERE a.date = '$safedate' AND s.section = '$section' AND s.adviser_id = $adviser_id
    ");
    $r = mysqli_fetch_assoc($q);
    return $r['total'];
}

$mon_count = getDayCount($conn, $monday_date, $current_section, $current_adviser_id);
$tue_count = getDayCount($conn, $tuesday_date, $current_section, $current_adviser_id);
$wed_count = getDayCount($conn, $wednesday_date, $current_section, $current_adviser_id);
$thu_count = getDayCount($conn, $thursday_date, $current_section, $current_adviser_id);
$fri_count = getDayCount($conn, $friday_date, $current_section, $current_adviser_id);
$sat_count = getDayCount($conn, $saturday_date, $current_section, $current_adviser_id);
$sun_count = getDayCount($conn, $sunday_date, $current_section, $current_adviser_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Dashboard</title>
    <link rel="stylesheet" href="dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        /* Theme Custom Properties */
        :root {
          --bg-main: #0b132b;
          --bg-sidebar: #121a2f;
          --bg-card: rgba(30, 41, 59, 0.4);
          --bg-card-solid: #1e293b;
          --text-main: #ffffff;
          --text-muted: rgba(255, 255, 255, 0.6);
          --border-color: rgba(255, 255, 255, 0.08);
          --nav-bg: #0f172a;
        }

        [data-theme="light"] {
          --bg-main: #f1f5f9;
          --bg-sidebar: #ffffff;
          --bg-card: rgba(255, 255, 255, 0.85);
          --bg-card-solid: #ffffff;
          --text-main: #0f172a;
          --text-muted: rgba(15, 23, 42, 0.6);
          --border-color: rgba(0, 0, 0, 0.08);
          --nav-bg: #e2e8f0;
        }

        body { display: flex; margin: 0; background-color: var(--bg-main); color: var(--text-main); font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; overflow-x: hidden; transition: background-color 0.3s ease, color 0.3s ease; }
        
        /* APP COLLAPSIBLE SIDEBAR */
        .app-sidebar {
            width: 280px;
            background: var(--bg-sidebar);
            border-right: 1px solid var(--border-color);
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
            transition: transform 0.3s ease, width 0.3s ease, padding 0.3s ease, background 0.3s ease;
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
        .sidebar-brand p { color: var(--text-muted); margin: 0; font-size: 0.75rem; }
        
        .toggle-sidebar-btn {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border-color);
            color: var(--text-main);
            padding: 6px 10px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.9rem;
            transition: background 0.2s;
        }
        .toggle-sidebar-btn:hover { background: rgba(56, 189, 248, 0.2); color: #38bdf8; }

        .sidebar-school-info {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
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
            border: 1px solid var(--border-color);
        }
        .sidebar-school-info h4 { color: var(--text-main); margin: 0 0 4px 0; font-size: 0.9rem; }
        .sidebar-school-info p { color: var(--text-muted); margin: 0; font-size: 0.75rem; line-height: 1.4; }

        /* Theme Toggle Switch UI */
        .theme-switch-wrapper {
          display: flex;
          align-items: center;
          justify-content: space-between;
          padding: 10px 14px;
          background: rgba(128, 128, 128, 0.05);
          border: 1px solid var(--border-color);
          border-radius: 10px;
          margin-top: 15px;
        }
        .theme-switch-wrapper span {
          font-size: 0.85rem;
          font-weight: 600;
          color: var(--text-muted);
        }
        .theme-switch {
          position: relative;
          display: inline-block;
          width: 44px;
          height: 22px;
        }
        .theme-switch input { 
          opacity: 0;
          width: 0;
          height: 0;
        }
        .theme-slider {
          position: absolute;
          cursor: pointer;
          top: 0; left: 0; right: 0; bottom: 0;
          background-color: #334155;
          transition: .3s;
          border-radius: 22px;
        }
        .theme-slider:before {
          position: absolute;
          content: "";
          height: 16px;
          width: 16px;
          left: 3px;
          bottom: 3px;
          background-color: white;
          transition: .3s;
          border-radius: 50%;
        }
        input:checked + .theme-slider {
          background-color: #0ea5e9;
        }
        input:checked + .theme-slider:before {
          transform: translateX(22px);
        }

        .main-wrapper {
            flex-grow: 1;
            margin-left: 280px;
            transition: margin-left 0.3s ease;
            padding: 20px;
            box-sizing: border-box;
            width: calc(100% - 280px);
        }
        .app-sidebar.collapsed ~ .main-wrapper {
            margin-left: 0;
            width: 100%;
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

        #qrReader button { padding: 8px 16px; background-color: #0284c7; color: #ffffff; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; margin-top: 10px; }
        #qrReader select { padding: 8px; background-color: var(--nav-bg); color: var(--text-main); border: 1px solid var(--border-color); border-radius: 6px; margin: 10px 0; max-width: 100%; }
        #qrReader video { width: 100%; border-radius: 8px; }
        .scan-toast { position: fixed; top: -100px; left: 50%; transform: translateX(-50%); background: #10b981; color: white; padding: 16px 32px; border-radius: 50px; font-weight: bold; box-shadow: 0 10px 25px rgba(16, 185, 129, 0.4); z-index: 100000; transition: top 0.4s; display: flex; align-items: center; gap: 10px; font-size: 1.1rem; }
        .scan-toast.show { top: 30px; }
        .scan-toast.error-toast { background: #ef4444; box-shadow: 0 10px 25px rgba(239, 68, 68, 0.4); }
        
        .weekly-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 10px; margin-bottom: 25px; width: 100%; }
        .day-link { text-decoration: none; display: block; transition: transform 0.2s; }
        .day-link:hover { transform: translateY(-2px); }
        .day-card { background: var(--bg-card); border: 1px solid var(--border-color); padding: 12px; border-radius: 8px; text-align: center; color: var(--text-main); }
        .day-card h4 { margin: 0 0 5px 0; font-size: 0.9rem; color: #38bdf8; }
        .day-card p { margin: 0; font-size: 1.4rem; font-weight: bold; }
        .day-card.active-day { background: rgba(2, 132, 199, 0.4); border: 2px solid #00bfff; box-shadow: 0 0 15px rgba(0, 191, 255, 0.2); }
        
        .badge { padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: bold; display: inline-block; text-transform: uppercase; }
        .badge.present { background: rgba(16, 185, 129, 0.2); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.4); }
        .badge.absent { background: rgba(239, 68, 68, 0.2); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.4); }
        .badge.late { background: rgba(245, 158, 11, 0.2); color: #f59e0b; border: 1px solid rgba(245, 158, 11, 0.4); }

        .calendar-picker-btn { padding: 10px 20px; background: linear-gradient(135deg, #a855f7, #6366f1); border: none; border-radius: 20px; color: white; font-weight: bold; cursor: pointer; display: flex; align-items: center; gap: 8px; box-shadow: 0 4px 15px rgba(99, 102, 241, 0.35); transition: opacity 0.2s; }
        .calendar-picker-btn:hover { opacity: 0.9; }
        
        .cal-modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); justify-content: center; align-items: center; z-index: 99999; }
        .cal-box { background: var(--bg-card-solid); padding: 25px; border-radius: 12px; text-align: center; max-width: 350px; width: 90%; border: 1px solid var(--border-color); box-shadow: 0 20px 25px -5px rgba(0,0,0,0.5); color: var(--text-main); }
        .cal-input { width: 100%; padding: 12px; border-radius: 6px; border: 1px solid var(--border-color); background: var(--nav-bg); color: var(--text-main); font-size: 1rem; text-align: center; margin-bottom: 20px; outline: none; }
        
        .custom-sec-dropdown { position: relative; display: inline-block; }
        .sec-dropdown-btn { padding: 10px 15px; background: var(--nav-bg); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.4); border-radius: 20px; font-weight: bold; cursor: pointer; outline: none; display: flex; align-items: center; gap: 8px; }
        .sec-dropdown-menu { display: none; position: absolute; top: 110%; left: 0; min-width: 200px; background: var(--nav-bg); border: 1px solid rgba(56, 189, 248, 0.3); border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.5); z-index: 1000; overflow: hidden; }
        .sec-dropdown-menu.show { display: block; }
        .sec-dropdown-item { display: flex; justify-content: space-between; align-items: center; padding: 10px 14px; border-bottom: 1px solid var(--border-color); transition: background 0.2s; }
        .sec-dropdown-item:hover { background: rgba(56, 189, 248, 0.1); }
        .sec-dropdown-item .sec-title { color: var(--text-main); text-decoration: none; font-weight: 500; font-size: 0.9rem; flex-grow: 1; cursor: pointer; }
        .sec-dropdown-item .sec-title.active { color: #38bdf8; font-weight: bold; }
        .sec-delete-btn { background: rgba(239, 68, 68, 0.15); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.3); border-radius: 6px; padding: 3px 8px; font-size: 0.75rem; cursor: pointer; transition: all 0.2s; }
        .sec-delete-btn:hover { background: #ef4444; color: white; }

        .dashboard { display: flex; gap: 20px; align-items: flex-start; }
        .log-display-container { flex: 1; background: var(--bg-card); padding: 20px; border-radius: 12px; border: 1px solid var(--border-color); min-height: 450px; position: relative; overflow: hidden; }
        
        .view-pane { display: none; opacity: 0; transform: translateY(10px); transition: opacity 0.35s ease, transform 0.35s ease; }
        .view-pane.active-pane { display: block; }
        .view-pane.fade-in { opacity: 1; transform: translateY(0); }

        .views-navigation-bar { display: flex; gap: 8px; margin-top: 10px; align-self: flex-end; }
        .nav-view-btn { background: var(--nav-bg); border: 1px solid var(--border-color); color: var(--text-muted); padding: 10px; font-weight: 600; font-size: 0.85rem; border-radius: 10px; cursor: pointer; transition: all 0.2s ease; text-decoration: none; text-align: left; display: block; }
        .nav-view-btn:hover { border-color: rgba(56, 189, 248, 0.5); color: var(--text-main); }
        .nav-view-btn.active-nav-btn { background: linear-gradient(135deg, #00bfff, #0284c7); color: white; border-color: transparent; box-shadow: 0 2px 8px rgba(0, 191, 255, 0.3); }

        .scanner-loading { color: var(--text-muted); padding: 20px; text-align: center; }
        .scanner-loading .spinner { display: inline-block; width: 30px; height: 30px; border: 3px solid var(--border-color); border-top-color: #38bdf8; border-radius: 50%; animation: spin 1s linear infinite; margin-bottom: 10px; }
        @keyframes spin { to { transform: rotate(360deg); } }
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
            <a href="dashboard.php" class="nav-view-btn active-nav-btn"> Main Dashboard</a>
            <a href="student_status.php" class="nav-view-btn"> Student Status</a>
            <a href="logout.php" class="nav-view-btn" style="color: #ef4444; border-color: rgba(239,68,68,0.3);"> Logout</a>
        </div>

        <!-- Theme Switcher Toggle Component -->
      
        <!-- School Information & Pictures Card Inside Sidebar -->
       
    </div>
    
    <div style="font-size: 0.75rem; color: var(--text-muted); text-align: center; margin-top: 15px;">
        Asian School &copy; 2026
    </div>
</div>

<!-- Button to reopen sidebar when closed -->
<button type="button" class="toggle-sidebar-btn external-open-sidebar" id="openSidebarBtn" title="Open Sidebar">☰ Menu</button>

<div class="main-wrapper">
<div class="container" style="width: 100%; max-width: 100%;">
<div class="top" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; width: 100%;">
    <h1 style="color: var(--text-main); margin: 0; font-size: 1.6rem;">Attendance Dashboard - <span style="color: #38bdf8;"><?php echo $header_formatted_date; ?></span></h1>
    
    <div class="top-controls-column" style="display: flex; flex-direction: column; align-items: flex-end; gap: 6px;">
        <div class="top-buttons" style="display: flex; align-items: center; gap: 10px;">
            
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
                            <button type="button" class="sec-delete-btn" onclick="promptDeleteSection('<?php echo htmlspecialchars($sec_val, ENT_QUOTES); ?>')">
                                🗑️ Delete
                            </button>
                        </div>
                    <?php endwhile; else: ?>
                        <div class="sec-dropdown-item">
                            <span style="color: var(--text-muted); font-size: 0.85rem; padding: 5px;">No sections created yet.</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Calendar Button -->
            <button id="openCalBtn" class="calendar-picker-btn">📅 Calendar</button>

            <!-- 3-Dot Menu Button & Dropdown -->
            <div class="three-dots-wrapper" style="position: relative; display: inline-block;">
                <button type="button" class="three-dots-btn" id="threeDotsBtn">⋮</button>
                
                <div class="three-dots-dropdown" id="threeDotsDropdown">
                    <button type="button" onclick="document.getElementById('addSectionModal').style.display='flex'; closeThreeDots();">
                        ➕ Add Section
                    </button>
                    <button type="button" onclick="document.getElementById('startScanBtn').click(); closeThreeDots();">
                        📷 Scan QR
                    </button>
                    <button type="button" onclick="document.getElementById('openModalBtn').click(); closeThreeDots();">
                        👤 Add Student
                    </button>
                </div>
            </div>

            <button id="startScanBtn" style="display: none;"></button>
            <button id="openModalBtn" style="display: none;"></button>

        </div>
        
        <!-- Independent Separate View Navigation Buttons -->
        <div class="views-navigation-bar">
            <button id="toggleAttendanceView" class="nav-view-btn active-nav-btn" onclick="switchView('attendance')">Daily Log</button>
            <button id="toggleRosterView" class="nav-view-btn" onclick="switchView('roster')">Roster</button>
        </div>
    </div>
</div>

    <div class="weekly-grid">
        <a href="?view_date=<?php echo date('d/m/Y', strtotime($monday_date)); ?>" class="day-link">
            <div class="day-card <?php echo ($selected_date == $monday_date) ? 'active-day' : ''; ?>">
                <h4>Monday</h4>
                <p><?php echo $mon_count; ?></p>
            </div>
        </a>
        <a href="?view_date=<?php echo date('d/m/Y', strtotime($tuesday_date)); ?>" class="day-link">
            <div class="day-card <?php echo ($selected_date == $tuesday_date) ? 'active-day' : ''; ?>">
                <h4>Tuesday</h4>
                <p><?php echo $tue_count; ?></p>
            </div>
        </a>
        <a href="?view_date=<?php echo date('d/m/Y', strtotime($wednesday_date)); ?>" class="day-link">
            <div class="day-card <?php echo ($selected_date == $wednesday_date) ? 'active-day' : ''; ?>">
                <h4>Wednesday</h4>
                <p><?php echo $wed_count; ?></p>
            </div>
        </a>
        <a href="?view_date=<?php echo date('d/m/Y', strtotime($thursday_date)); ?>" class="day-link">
            <div class="day-card <?php echo ($selected_date == $thursday_date) ? 'active-day' : ''; ?>">
                <h4>Thursday</h4>
                <p><?php echo $thu_count; ?></p>
            </div>
        </a>
        <a href="?view_date=<?php echo date('d/m/Y', strtotime($friday_date)); ?>" class="day-link">
            <div class="day-card <?php echo ($selected_date == $friday_date) ? 'active-day' : ''; ?>">
                <h4>Friday</h4>
                <p><?php echo $fri_count; ?></p>
            </div>
        </a>
        <a href="?view_date=<?php echo date('d/m/Y', strtotime($saturday_date)); ?>" class="day-link">
            <div class="day-card <?php echo ($selected_date == $saturday_date) ? 'active-day' : ''; ?>">
                <h4>Saturday</h4>
                <p><?php echo $sat_count; ?></p>
            </div>
        </a>
        <a href="?view_date=<?php echo date('d/m/Y', strtotime($sunday_date)); ?>" class="day-link">
            <div class="day-card <?php echo ($selected_date == $sunday_date) ? 'active-day' : ''; ?>">
                <h4>Sunday</h4>
                <p><?php echo $sun_count; ?></p>
            </div>
        </a>
    </div>

    <div class="dashboard">
        <div class="log-display-container" style="width: 100%;">
            <!-- PANE 1: DAILY ATTENDANCE (CHECKED IN) -->
            <div id="attendancePane" class="view-pane active-pane fade-in">
                <h2 style="color: var(--text-main);">Attendances</h2>
                <p style="color: var(--text-muted); font-size: 0.85rem; margin-bottom: 5px;">Section: <strong><?php echo htmlspecialchars($current_section); ?></strong></p>
                <p style="color: #38bdf8; font-size: 0.95rem; margin-bottom: 20px; font-weight: 600;">📅 Viewing Checked-in List For: <span style="color: var(--text-main); background: rgba(56, 189, 248, 0.2); padding: 2px 8px; border-radius: 4px;"><?php echo date('l, d F Y', $timestamp_parsed); ?></span></p>
                
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="border-bottom: 2px solid var(--border-color); color: #38bdf8; text-align: left;">
                            <th style="padding: 10px 5px;">Student Name</th>
                            <th style="padding: 10px 5px; text-align: center;">Checked Status</th>
                            <th style="padding: 10px 5px; text-align: center;">Timestamp</th>
                            <th style="padding: 10px 5px; text-align: center;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $attendance_list = mysqli_query($conn, "
                            SELECT a.*, s.first_name, s.last_name 
                            FROM attendance a 
                            JOIN student s ON a.student_id = s.id 
                            WHERE a.date = '$selected_date' 
                              AND s.section = '$current_section'
                              AND s.adviser_id = $current_adviser_id
                            ORDER BY a.id DESC
                        ");
                        if(mysqli_num_rows($attendance_list) > 0) {
                            while($row = mysqli_fetch_assoc($attendance_list)){ 
                                $fullName = htmlspecialchars($row['last_name']) . ", " . htmlspecialchars($row['first_name']);
                        ?>
                        <tr style="border-bottom: 1px solid var(--border-color); color: var(--text-main);">
                            <td style="font-weight: 500; padding: 12px 5px;"><?php echo $fullName; ?></td>
                            <td style="text-align: center; padding: 12px 5px;">
                                <span class="badge present"><?php echo $row['status']; ?></span>
                            </td>
                            <td style="text-align: center; padding: 12px 5px; color: var(--text-muted);"><?php echo date('h:i A', strtotime($row['timestamp'])); ?></td>
                            <td style="text-align: center; padding: 12px 5px;">
                                <a href="delete_attendance.php?id=<?php echo $row['id']; ?>" onclick="return confirm('Are you sure you want to delete this attendance entry?');" style="background: rgba(239, 68, 68, 0.15); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.3); border-radius: 6px; padding: 4px 10px; font-size: 0.75rem; text-decoration: none; font-weight: bold;">🗑️ Delete</a>
                            </td> 
                        </tr>
                        <?php 
                            } 
                        } else { 
                            echo "<tr><td colspan='4' style='text-align:center; padding: 30px; color: var(--text-muted);'>No students logged present today.</td></tr>"; 
                        } 
                        ?>
                    </tbody>
                </table>
            </div>

            <!-- PANE 2: PERMANENT ROSTER -->
            <div id="rosterPane" class="view-pane">
                <h2 style="color: var(--text-main);">📋 Permanent List</h2>
                <p style="color: var(--text-muted); font-size: 0.85rem; margin-bottom: 5px;">Section Group Config: <strong><?php echo htmlspecialchars($current_section); ?></strong></p>
                <p style="color: #a855f7; font-size: 0.95rem; margin-bottom: 20px; font-weight: 600;">Stored Profiles Records Index</p>
                
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="border-bottom: 2px solid var(--border-color); color: #38bdf8; text-align: left;">
                            <th style="padding: 10px 5px;">Student Name</th>
                            <th style="padding: 10px 5px; text-align: center;">Permanent ID</th>
                            <th style="padding: 10px 5px; text-align: center;">Badges</th>
                            <th style="padding: 10px 5px; text-align: center;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    $master_roster_query = mysqli_query($conn, "
                        SELECT DISTINCT last_name, first_name, id 
                        FROM student 
                        WHERE section = '$current_section' 
                          AND adviser_id = $current_adviser_id
                        ORDER BY last_name ASC
                    ");
                    if (mysqli_num_rows($master_roster_query) > 0) {
                        while ($master_row = mysqli_fetch_assoc($master_roster_query)) {
                            $master_id = $master_row['id'];
                            $master_name = htmlspecialchars($master_row['last_name']) . ", " . htmlspecialchars($master_row['first_name']);
                    ?>
                        <tr style="border-bottom: 1px solid var(--border-color); color: var(--text-main);">
                            <td style="font-weight: 500; padding: 12px 5px;"><?php echo $master_name; ?></td>
                            <td style="text-align: center; padding: 12px 5px; color: #38bdf8; font-family: monospace; font-weight: bold;">#<?php echo $master_id; ?></td>
                            <td style="text-align: center; padding: 12px 5px;">
                                <a href="#" class="view-qr-btn" data-id="<?php echo $master_id; ?>" data-name="<?php echo $master_name; ?>" style="color: #a855f7; text-decoration: none; font-weight: bold; font-size: 0.85rem;">🔍 View QR</a>
                            </td>
                            <td style="text-align: center; padding: 12px 5px; font-size: 0.85rem;">
                                <a href="edit.php?id=<?php echo $master_id; ?>" style="color: #38bdf8; text-decoration: none; font-weight: bold; margin-right: 10px;">✏️ Edit</a>
                                <a href="delete.php?id=<?php echo $master_id; ?>" onclick="return confirm('Are you sure you want to permanently delete this student record?');" style="color: #ef4444; text-decoration: none; font-weight: bold;">❌ Delete</a>
                            </td>
                        </tr>
                        <?php
                            }
                        } else {
                            echo "<tr><td colspan='4' style='text-align: center; color: var(--text-muted); padding: 30px; font-style: italic;'>No permanent student records linked to this section.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</div>

<!-- YES/NO DELETE CONFIRMATION MODAL -->
<div id="deleteConfirmModal" class="cal-modal">
    <div class="cal-box" style="border: 1px solid rgba(239, 68, 68, 0.4);">
        <h3 style="color: #ef4444; margin-bottom: 10px;">Confirm Deletion</h3>
        <p style="color: var(--text-main); margin-bottom: 20px; font-size: 0.95rem;">Are you sure you want to delete section <strong id="deleteSectionTarget" style="color: #38bdf8;"></strong>?</p>
        <div style="display: flex; gap: 10px; justify-content: center;">
            <button type="button" onclick="closeDeleteModal()" style="padding: 8px 18px; background: rgba(128,128,128,0.2); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-main); cursor: pointer; font-weight: 600;">No, Cancel</button>
            <a id="btnConfirmDelete" href="#" style="padding: 8px 18px; background: #ef4444; border: none; border-radius: 6px; color: white; font-weight: bold; text-decoration: none; display: inline-block;">Yes, Delete</a>
        </div>
    </div>
</div>

<!-- ADD SECTION MODAL -->
<div id="addSectionModal" class="cal-modal">
    <div class="cal-box">
        <h3 style="color: var(--text-main); margin-bottom: 15px;">Add New Section</h3>
        <form method="POST" action="dashboard.php">
            <input type="text" name="new_section_name" class="cal-input" placeholder="e.g. BSIT-3A" required autofocus>
            <div style="display: flex; gap: 10px; justify-content: center;">
                <button type="button" onclick="document.getElementById('addSectionModal').style.display='none'" style="padding: 8px 16px; background: rgba(128,128,128,0.2); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-main); cursor: pointer;">Cancel</button>
                <button type="submit" name="save_section" style="padding: 8px 16px; background: #10b981; border: none; border-radius: 6px; color: white; font-weight: bold; cursor: pointer;">Create Section</button>
            </div>
        </form>
    </div>
</div>

<div id="calModal" class="cal-modal">
    <div class="cal-box">
        <h3 style="color: var(--text-main); margin-bottom: 15px;">Select Tracking Date</h3>
        <input type="date" id="calInput" class="cal-input" value="<?php echo $selected_date; ?>">
        <div style="display: flex; gap: 10px; justify-content: center;">
            <button id="closeCalBtn" style="padding: 8px 16px; background: rgba(128,128,128,0.2); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-main); cursor: pointer;">Cancel</button>
            <button id="confirmCalBtn" style="padding: 8px 16px; background: #0284c7; border: none; border-radius: 6px; color: white; font-weight: bold; cursor: pointer;">Filter View</button>
        </div>
    </div>
</div>

<!-- QR SCANNER MODAL -->
<div id="qrScannerModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.85); justify-content: center; align-items: center; z-index: 99999;">
    <div class="cal-box" style="max-width: 480px; text-align: center; position: relative;">
        <span id="closeScannerModalBtn" style="position: absolute; top: 10px; right: 15px; color: var(--text-main); font-size: 28px; cursor: pointer;">&times;</span>
        <h3 style="color: var(--text-main); margin-bottom: 10px;">Scan Student QR Code</h3>
        <p style="color: var(--text-muted); font-size: 0.8rem; margin-bottom: 15px;">Hold the QR code in front of the camera</p>
        <div id="qrReader" style="width: 100%; background: var(--nav-bg); border-radius: 8px; padding: 10px; box-sizing: border-box; min-height: 300px;">
            <div class="scanner-loading">
                <div class="spinner"></div>
                <p>Loading camera...</p>
            </div>
        </div>
    </div>
</div>

<div id="studentModal" class="modal-overlay">
    <div class="modal-content" style="background: var(--bg-card-solid); color: var(--text-main); border: 1px solid var(--border-color);">
        <span class="close-modal" id="closeModalBtn">&times;</span>
        <h2 style="color: var(--text-main); margin-bottom: 20px;">Add New Student</h2>
        <form action="add.php" method="POST">
            <div class="input-box" style="margin-bottom: 15px;"><input type="text" name="first_name" placeholder="First Name" required style="width: 100%; padding: 12px; background: var(--nav-bg); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-main);"></div>
            <div class="input-box" style="margin-bottom: 15px;"><input type="text" name="last_name" placeholder="Last Name" required style="width: 100%; padding: 12px; background: var(--nav-bg); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-main);"></div>
            <div class="input-box" style="margin-bottom: 15px;"><input type="text" name="middle_initial" placeholder="M.I. (Optional)" maxlength="2" style="width: 100%; padding: 12px; background: var(--nav-bg); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-main);"></div>
            <div class="input-box" style="margin-bottom: 20px;"><input type="text" name="section" value="<?php echo htmlspecialchars($current_section); ?>" readonly style="width: 100%; padding: 12px; background: var(--nav-bg); border: 1px solid var(--border-color); border-radius: 8px; color: #38bdf8;"></div>
            <button type="submit" name="save_student" style="width: 100%; padding: 14px; background: #0284c7; color: white; border: none; border-radius: 8px; font-weight:600; cursor: pointer;">Save Student</button>
        </form>
    </div>
</div>

<div id="qrDisplayModal" style="display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); justify-content: center; align-items: center; z-index: 99999;">
    <div class="cal-box" style="max-width: 320px; text-align: center; position: relative;">
        <span id="closeQrModal" style="position: absolute; top: 10px; right: 15px; color: var(--text-main); font-size: 28px; cursor: pointer;">&times;</span>
        <h3 id="qrModalName" style="color: var(--text-main); margin-bottom: 20px;">Student Name</h3>
        <div id="qrcode" style="background: white; padding: 15px; display: inline-block; border-radius: 8px; margin-bottom: 20px;"></div>
        <button onclick="window.print()" style="width: 100%; padding: 12px; background: #0284c7; color: white; border: none; border-radius: 6px; font-weight: bold;">🖨️ Print Badge</button>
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

    const secBtn = document.getElementById('secDropdownBtn');
    const secMenu = document.getElementById('secDropdownMenu');

    secBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        secMenu.classList.toggle('show');
    });

    function promptDeleteSection(secName) {
        document.getElementById('deleteSectionTarget').innerText = secName;
        document.getElementById('btnConfirmDelete').href = '?delete_section=' + encodeURIComponent(secName);
        document.getElementById('deleteConfirmModal').style.display = 'flex';
    }

    function closeDeleteModal() {
        document.getElementById('deleteConfirmModal').style.display = 'none';
    }

    function switchView(viewName) {
        const attendancePane = document.getElementById('attendancePane');
        const rosterPane = document.getElementById('rosterPane');
        
        const attendanceBtn = document.getElementById('toggleAttendanceView');
        const rosterBtn = document.getElementById('toggleRosterView');

        [attendancePane, rosterPane].forEach(pane => pane.classList.remove('fade-in'));
        
        attendanceBtn.classList.remove('active-nav-btn');
        rosterBtn.classList.remove('active-nav-btn');

        setTimeout(() => {
            [attendancePane, rosterPane].forEach(pane => pane.classList.remove('active-pane'));

            if (viewName === 'attendance') {
                attendanceBtn.classList.add('active-nav-btn');
                attendancePane.classList.add('active-pane');
                attendancePane.offsetWidth; 
                attendancePane.classList.add('fade-in');
            } else if (viewName === 'roster') {
                rosterBtn.classList.add('active-nav-btn');
                rosterPane.classList.add('active-pane');
                rosterPane.offsetWidth; 
                rosterPane.classList.add('fade-in');
            }
        }, 150);
    }

    window.addEventListener('DOMContentLoaded', () => {
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('view') === 'roster') {
            switchView('roster');
        }
    });

    const calModal = document.getElementById('calModal');
    document.getElementById('openCalBtn').addEventListener('click', () => calModal.style.display = 'flex');
    document.getElementById('closeCalBtn').addEventListener('click', () => calModal.style.display = 'none');
    
    document.getElementById('confirmCalBtn').addEventListener('click', () => {
        const pickedDate = document.getElementById('calInput').value; 
        if(pickedDate) {
            const parts = pickedDate.split("-"); 
            const dayStr = parts[2];
            const monthStr = parts[1];
            const yearStr = parts[0];
            window.location.href = `?view_date=${dayStr}/${monthStr}/${yearStr}`;
        }
    });

    const modal = document.getElementById('studentModal');
    const openBtn = document.getElementById('openModalBtn');
    const closeBtn = document.getElementById('closeModalBtn');

    openBtn.addEventListener('click', () => modal.classList.add('show'));
    closeBtn.addEventListener('click', () => modal.classList.remove('show'));

    const qrDisplayModal = document.getElementById('qrDisplayModal');
    const qrContainer = document.getElementById('qrcode');

    document.body.addEventListener('click', function(e) {
        if (e.target && e.target.classList.contains('view-qr-btn')) {
            e.preventDefault();
            const studentId = e.target.getAttribute('data-id');
            const studentName = e.target.getAttribute('data-name');
            document.getElementById('qrModalName').innerText = studentName;
            qrContainer.innerHTML = ""; 
            new QRCode(qrContainer, { text: studentName, width: 180, height: 180 });
            qrDisplayModal.style.display = 'flex';
        }
    });

    document.getElementById('closeQrModal').addEventListener('click', () => { qrDisplayModal.style.display = 'none'; });

    let qrScannerInstance = null;
    let isScannerRunning = false;
    const scannerModal = document.getElementById('qrScannerModal');
    const qrReaderDiv = document.getElementById('qrReader');

    function isQRLibraryLoaded() {
        return typeof Html5QrcodeScanner !== 'undefined';
    }

    function showScannerError(message) {
        qrReaderDiv.innerHTML = `
            <div style="padding: 40px 20px; color: #ef4444; text-align: center;">
                <div style="font-size: 48px; margin-bottom: 10px;">❌</div>
                <p style="font-size: 1rem; margin: 10px 0;">${message}</p>
                <button onclick="retryScanner()" style="padding: 8px 20px; background: #0284c7; color: white; border: none; border-radius: 6px; cursor: pointer; margin-top: 10px;">
                    🔄 Retry
                </button>
            </div>
        `;
    }

    function showScannerLoading() {
        qrReaderDiv.innerHTML = `
            <div class="scanner-loading">
                <div class="spinner"></div>
                <p>Loading camera...</p>
            </div>
        `;
    }

    function retryScanner() {
        document.getElementById('startScanBtn').click();
    }

    document.getElementById('startScanBtn').addEventListener('click', function() {
        if (isScannerRunning) {
            return;
        }
        
        showScannerLoading();
        scannerModal.style.display = 'flex';
        isScannerRunning = true;
        
        if (!isQRLibraryLoaded()) {
            showScannerError('QR Scanner library not loaded. Please check your internet connection and refresh the page.');
            isScannerRunning = false;
            return;
        }

        if (qrScannerInstance) {
            try {
                qrScannerInstance.clear();
            } catch(e) {}
            qrScannerInstance = null;
        }

        setTimeout(function() {
            try {
                qrScannerInstance = new Html5QrcodeScanner(
                    "qrReader", 
                    {
                        fps: 15,
                        qrbox: { width: 250, height: 250 },
                        aspectRatio: 1.0,
                        formatsToSupport: [ Html5QrcodeSupportedFormats.QR_CODE ],
                        showTorchButtonIfSupported: true,
                        hideDetails: true
                    },
                    false
                );
                
                qrScannerInstance.render(
                    function(decodedText, decodedResult) {
                        isScannerRunning = false;
                        
                        if (qrScannerInstance) {
                            try {
                                qrScannerInstance.clear();
                            } catch(e) {}
                            qrScannerInstance = null;
                        }
                        
                        scannerModal.style.display = 'none';
                        sendCheckInRequest(decodedText.trim());
                    },
                    function(error) {
                        if (error && error.includes && error.includes('NotFoundError')) {
                            showScannerError('No camera found. Please allow camera access and try again.');
                            isScannerRunning = false;
                        }
                    }
                );
            } catch (e) {
                showScannerError('Failed to start scanner: ' + e.message);
                isScannerRunning = false;
            }
        }, 300);
    });

    document.getElementById('closeScannerModalBtn').addEventListener('click', function() {
        if (qrScannerInstance) {
            try {
                qrScannerInstance.clear();
            } catch(e) {}
            qrScannerInstance = null;
        }
        isScannerRunning = false;
        scannerModal.style.display = 'none';
        qrReaderDiv.innerHTML = `
            <div class="scanner-loading">
                <div class="spinner"></div>
                <p>Ready to scan</p>
            </div>
        `;
    });

    scannerModal.addEventListener('click', function(e) {
        if (e.target === scannerModal) {
            document.getElementById('closeScannerModalBtn').click();
        }
    });

    function showNotification(message, isError = false) {
        const toast = document.getElementById('scanToast');
        document.getElementById('toastMessage').innerText = message;
        document.getElementById('toastIcon').innerText = isError ? "❌" : "✅";
        if (isError) {
            toast.classList.add('error-toast');
        } else {
            toast.classList.remove('error-toast');
        }
        toast.classList.add('show');
        
        setTimeout(() => { 
            toast.classList.remove('show'); 
            if (!isError) {
                setTimeout(() => {
                    window.location.reload();
                }, 500);
            }
        }, 2000);
    }

    function sendCheckInRequest(idString) {
        fetch('process_qr.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'student_id=' + encodeURIComponent(idString)
        })
        .then(res => {
            if (!res.ok) {
                throw new Error('Network response was not ok');
            }
            return res.json();
        })
        .then(data => {
            if (data.status === 'success') {
                showNotification(data.message, false);
            } else if (data.status === 'warning') {
                showNotification(data.message, false);
            } else {
                showNotification(data.message, true);
            }
        })
        .catch(error => {
            showNotification('Network Error or Script Crash', true);
        });
    }

    const threeDotsBtn = document.getElementById('threeDotsBtn');
    const threeDotsDropdown = document.getElementById('threeDotsDropdown');

    threeDotsBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        threeDotsDropdown.classList.toggle('show-menu');
    });

    function closeThreeDots() {
        threeDotsDropdown.classList.remove('show-menu');
    }

    document.addEventListener('click', () => {
        closeThreeDots();
        secMenu.classList.remove('show');
    });
</script>

<!-- SCAN NOTIFICATION TOAST ELEMENT -->
<div id="scanToast" class="scan-toast">
    <span id="toastIcon">✅</span>
    <span id="toastMessage">Success</span>
</div>

</body>
</html>