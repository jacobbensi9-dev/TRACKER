<?php
session_start();
if (!isset($_SESSION['admin']) || !isset($_SESSION['adviser_id'])) {
    header("Location: index.php");
    exit();
}
include 'connection.php';

$current_adviser_id = (int)$_SESSION['adviser_id'];
$current_section = isset($_SESSION['section']) ? mysqli_real_escape_string($conn, $_SESSION['section']) : '';

$nav_year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
$prev_year = $nav_year - 1;
$next_year = $nav_year + 1;

// Fetch monthly attendance data for chart
$monthly_data = array_fill(1, 12, 0);
$query = mysqli_query($conn, "
    SELECT MONTH(a.date) as m_num, COUNT(DISTINCT a.student_id) as total_unique 
    FROM attendance a 
    JOIN student s ON a.student_id = s.id 
    WHERE YEAR(a.date) = $nav_year AND s.section = '$current_section' AND s.adviser_id = $current_adviser_id
    GROUP BY MONTH(a.date)
");
$total_yearly_attendance = 0;
if ($query) {
    while ($row = mysqli_fetch_assoc($query)) {
        $m = (int)$row['m_num'];
        $val = (int)$row['total_unique'];
        $monthly_data[$m] = $val;
        $total_yearly_attendance += $val;
    }
}
$chart_json = json_encode(array_values($monthly_data));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monthly Attendance Analytics</title>
    <link rel="stylesheet" href="dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

        .main-wrapper {
            flex-grow: 1;
            margin-left: 280px;
            transition: margin-left 0.3s ease;
            padding: 30px;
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

        .nav-view-btn { 
            background: #0f172a; 
            border: 1px solid rgba(255,255,255,0.12); 
            color: rgba(255,255,255,0.6); 
            padding: 10px; 
            font-weight: 600; 
            font-size: 0.85rem; 
            border-radius: 10px; 
            cursor: pointer; 
            transition: all 0.2s ease; 
            text-align: left;
            text-decoration: none;
            display: block;
        }
        .nav-view-btn:hover { border-color: rgba(56, 189, 248, 0.5); color: #ffffff; }
        .nav-view-btn.active-nav-btn { background: linear-gradient(135deg, #00bfff, #0284c7); color: white; border-color: transparent; box-shadow: 0 2px 8px rgba(0, 191, 255, 0.3); }

        .year-nav-container {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .year-btn {
            background: rgba(30, 41, 59, 0.8);
            border: 1px solid rgba(255,255,255,0.15);
            color: white;
            padding: 6px 14px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            transition: background 0.2s;
        }
        .year-btn:hover { background: rgba(56, 189, 248, 0.2); border-color: #38bdf8; }

        .analytics-card {
            background: rgba(30, 41, 59, 0.4);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 12px;
            padding: 25px;
            box-sizing: border-box;
            backdrop-filter: blur(10px);
            animation: fadeInCard 0.6s ease-out;
        }
        @keyframes fadeInCard {
            from { opacity: 0; transform: translateY(15px); }
            to { opacity: 1; transform: translateY(0); }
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
            <a href="attendance_graph.php" class="nav-view-btn active-nav-btn">Monthly Record</a>
            <a href="dashboard.php" class="nav-view-btn"> Main Dashboard</a>
            <a href="student_status.php" class="nav-view-btn"> Student Status</a>
            <a href="logout.php" class="nav-view-btn" style="color: #ef4444; border-color: rgba(239,68,68,0.3);">🚪 Logout</a>
        </div>

        
    </div>
    
    <div style="font-size: 0.75rem; color: rgba(255,255,255,0.3); text-align: center; margin-top: 15px;">
        Asian School &copy; 2026
    </div>
</div>

<!-- Button to reopen sidebar when closed -->
<button type="button" class="toggle-sidebar-btn external-open-sidebar" id="openSidebarBtn" title="Open Sidebar">☰ Menu</button>

<div class="main-wrapper">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 25px; flex-wrap: wrap; gap: 15px;">
        <div>
            <h1 style="color: white; margin: 0 0 5px 0; font-size: 1.8rem;">Monthly Attendance Analytics</h1>
            <p style="color: rgba(255,255,255,0.6); margin: 0; font-size: 0.9rem;">Track and detect trends in student attendance counts across months.</p>
            <p style="color: #38bdf8; margin: 8px 0 0 0; font-weight: 600; font-size: 0.95rem;">Current Section: <?php echo htmlspecialchars($current_section); ?></p>
        </div>
        
        <div class="year-nav-container">
            <a href="?year=<?php echo $prev_year; ?>" class="year-btn">Prev</a>
            <span style="color: white; font-weight: bold; font-size: 1.1rem; padding: 0 5px;"><?php echo $nav_year; ?></span>
            <a href="?year=<?php echo $next_year; ?>" class="year-btn">Next</a>
        </div>
    </div>

    <div class="analytics-card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
            <h3 style="color: white; margin: 0; font-size: 1.1rem;">Overview for <?php echo $nav_year; ?></h3>
            <span style="background: rgba(0, 191, 255, 0.1); color: #00bfff; padding: 4px 10px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; border: 1px solid rgba(0, 191, 255, 0.3);">
                Total Check-ins: <?php echo $total_yearly_attendance; ?>
            </span>
        </div>
        <!-- Reduced height container for a smaller graph layout -->
        <div style="position: relative; height: 260px; width: 100%;">
            <canvas id="attendanceChart"></canvas>
        </div>
    </div>
</div>

<script>
    const appSidebar = document.getElementById('appSidebar');
    const closeSidebarBtn = document.getElementById('closeSidebarBtn');
    const openSidebarBtn = document.getElementById('openSidebarBtn');

    closeSidebarBtn.addEventListener('click', () => {
        appSidebar.classList.add('collapsed');
    });

    openSidebarBtn.addEventListener('click', () => {
        appSidebar.classList.remove('collapsed');
    });

    // Chart Configuration with Advanced Fluid Animations
    const ctx = document.getElementById('attendanceChart').getContext('2d');
    
    // Dynamic Gradient Fill matching the adjusted height
    const gradientFill = ctx.createLinearGradient(0, 0, 0, 260);
    gradientFill.addColorStop(0, 'rgba(0, 191, 255, 0.4)');
    gradientFill.addColorStop(0.5, 'rgba(0, 191, 255, 0.1)');
    gradientFill.addColorStop(1, 'rgba(0, 191, 255, 0.0)');

    const monthlyCounts = <?php echo $chart_json; ?>;

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
            datasets: [{
                label: 'Unique Students (<?php echo $nav_year; ?>)',
                data: monthlyCounts,
                borderColor: '#00bfff',
                backgroundColor: gradientFill,
                borderWidth: 3.5,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#00bfff',
                pointBorderColor: '#ffffff',
                pointBorderWidth: 2,
                pointRadius: 5,
                pointHoverRadius: 9,
                pointHoverBackgroundColor: '#ffffff',
                pointHoverBorderColor: '#00bfff',
                pointHoverBorderWidth: 3
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: {
                duration: 2000,
                easing: 'easeInOutQuart'
            },
            transitions: {
                active: {
                    animation: {
                        duration: 400
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: 'rgba(15, 23, 42, 0.95)',
                    titleFont: { family: 'Segoe UI', size: 14, weight: 'bold' },
                    bodyFont: { family: 'Segoe UI', size: 13 },
                    padding: 14,
                    cornerRadius: 10,
                    borderColor: 'rgba(0, 191, 255, 0.3)',
                    borderWidth: 1,
                    displayColors: false,
                    callbacks: {
                        label: function(context) {
                            return ' Unique Students: ' + context.parsed.y;
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: { color: 'rgba(255, 255, 255, 0.04)', drawBorder: false },
                    ticks: { color: 'rgba(255, 255, 255, 0.6)', font: { family: 'Segoe UI' } }
                },
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(255, 255, 255, 0.04)', drawBorder: false },
                    ticks: { 
                        color: 'rgba(255, 255, 255, 0.6)', 
                        font: { family: 'Segoe UI' },
                        precision: 0,
                        stepSize: 1
                    }
                }
            }
        }
    });
</script>

</body>
</html>