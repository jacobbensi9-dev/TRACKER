<?php
session_start();

if(!isset($_SESSION['admin']) || !isset($_SESSION['adviser_id'])){
    header("Location: index.php");
    exit();
}

include 'connection.php';

$current_adviser_id = (int)$_SESSION['adviser_id'];
$student_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;

// Fetch student details & ensure they belong to an authorized section/adviser
$student_query = mysqli_query($conn, "
    SELECT * FROM student 
    WHERE id = $student_id AND adviser_id = $current_adviser_id
");

if (!$student_query || mysqli_num_rows($student_query) == 0) {
    echo "<script>alert('Student not found or unauthorized.'); window.location.href='student_status.php';</script>";
    exit();
}

$student = mysqli_fetch_assoc($student_query);
$student_name = htmlspecialchars($student['last_name']) . ", " . htmlspecialchars($student['first_name']);
$student_section = htmlspecialchars($student['section']);

// Fetch all unique recorded school dates
$all_dates_result = mysqli_query($conn, "SELECT DISTINCT date FROM attendance ORDER BY date ASC");
$recorded_dates = [];
$total_present = 0;

while ($d_row = mysqli_fetch_assoc($all_dates_result)) {
    $date = $d_row['date'];
    $recorded_dates[] = $date;
    
    // Check if student was present on this specific date
    $check_present = mysqli_query($conn, "SELECT id FROM attendance WHERE student_id = $student_id AND date = '$date'");
    if (mysqli_num_rows($check_present) > 0) {
        $total_present++;
    }
}

$total_school_days = count($recorded_dates);
$total_absent = $total_school_days - $total_present;
if ($total_absent < 0) { $total_absent = 0; }
$attendance_rate = $total_school_days > 0 ? round(($total_present / $total_school_days) * 100, 1) : 0;
$absence_rate = $total_school_days > 0 ? round(($total_absent / $total_school_days) * 100, 1) : 0;

// Determine Monthly Remark and status color based on attendance rate
if ($attendance_rate >= 95) {
    $monthly_remark = "Excellent";
    $remark_color = "#22c55e";
} elseif ($attendance_rate >= 90) {
    $monthly_remark = "Good";
    $remark_color = "#38bdf8";
} elseif ($attendance_rate >= 85) {
    $monthly_remark = "Fair";
    $remark_color = "#f59e0b";
} else {
    $monthly_remark = "Needs Improvement";
    $remark_color = "#ef4444";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Individual Attendance Graph - <?php echo $student_name; ?></title>
    <link rel="stylesheet" href="dashboard.css">
    <!-- Include Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { 
            display: flex; 
            margin: 0; 
            background: linear-gradient(135deg, #090d16 0%, #0b132b 100%); 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            overflow-x: hidden; 
            color: white; 
            min-height: 100vh;
        }
        
        .main-wrapper {
            flex-grow: 1;
            padding: 35px;
            box-sizing: border-box;
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
        }

        /* Glassmorphic Container Cards */
        .page-content-box {
            width: 100%;
            background: rgba(30, 41, 59, 0.35);
            padding: 35px;
            border-radius: 20px;
            border: 1px solid rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(16px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .back-btn {
            background: linear-gradient(135deg, rgba(56, 189, 248, 0.2), rgba(2, 132, 199, 0.2));
            color: #38bdf8;
            border: 1px solid rgba(56, 189, 248, 0.4);
            padding: 10px 18px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }
        .back-btn:hover { 
            background: linear-gradient(135deg, #00bfff, #0284c7);
            color: white; 
            border-color: transparent;
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(0, 191, 255, 0.35);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: rgba(15, 23, 42, 0.7);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 22px;
            text-align: center;
            box-shadow: 0 8px 20px rgba(0,0,0,0.3);
            transition: transform 0.2s ease, border-color 0.2s ease;
        }
        .stat-card:hover {
            transform: translateY(-3px);
            border-color: rgba(56, 189, 248, 0.3);
        }
        .stat-card h4 { margin: 0 0 8px 0; color: rgba(255, 255, 255, 0.5); font-size: 0.8rem; letter-spacing: 0.5px; text-transform: uppercase; }
        .stat-card p { margin: 0; font-size: 1.8rem; font-weight: 800; }

        /* Side-by-side layout container */
        .content-split-layout {
            display: flex;
            gap: 40px;
            width: 100%;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
        }

        .graph-side {
            display: flex;
            flex-direction: column;
            align-items: center;
            flex: 1;
            min-width: 300px;
        }

        /* Monthly Remark Side Box Styles */
        .remarks-side {
            flex: 1;
            min-width: 280px;
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 25px;
            box-shadow: inset 0 2px 6px rgba(0,0,0,0.3);
        }

        .remarks-side h4 {
            margin: 0 0 15px 0;
            font-size: 1.1rem;
            color: #ffffff;
            display: flex;
            align-items: center;
            gap: 8px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            padding-bottom: 10px;
        }

        .remark-list {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .remark-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.7);
            padding: 8px 12px;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid transparent;
            transition: all 0.2s ease;
        }

        .remark-item.active {
            background: rgba(56, 189, 248, 0.1);
            border-color: rgba(56, 189, 248, 0.3);
            color: #ffffff;
            font-weight: 600;
        }

        /* Custom Modern Legend Layout */
        .chart-legend-box {
            display: flex;
            gap: 25px;
            margin-bottom: 20px;
            background: rgba(15, 23, 42, 0.6);
            padding: 10px 20px;
            border-radius: 30px;
            border: 1px solid rgba(255,255,255,0.06);
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.3);
        }
        .legend-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            font-size: 0.85rem;
        }
        .legend-color {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            box-shadow: 0 0 8px currentColor;
        }
    </style>
</head>
<body>

<div class="main-wrapper">
    
    <!-- Top Nav Header -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <div>
            <h1 style="margin: 0; font-size: 2rem; font-weight: 800; letter-spacing: -0.5px;"><?php echo $student_name; ?></h1>
            <p style="margin: 6px 0 0 0; color: #38bdf8; font-size: 0.9rem; font-weight: 500;">Permanent ID: #<?php echo $student_id; ?> &bull; Section: <?php echo $student_section; ?></p>
        </div>
        <a href="student_status.php" class="back-btn">&larr; Back to Absentees</a>
    </div>

    <!-- Metrics Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <h4>Total School Days</h4>
            <p style="color: #38bdf8;"><?php echo $total_school_days; ?></p>
        </div>
        <div class="stat-card">
            <h4>Days Present</h4>
            <p style="color: #22c55e;"><?php echo $total_present; ?></p>
        </div>
        <div class="stat-card">
            <h4>Total Absences</h4>
            <p style="color: #ef4444;"><?php echo $total_absent; ?></p>
        </div>
        <div class="stat-card">
            <h4>Attendance Rate</h4>
            <p style="color: #f59e0b;"><?php echo $attendance_rate; ?>%</p>
        </div>
    </div>

    <!-- Graph Container Box -->
    <div class="page-content-box">
        <h3 style="margin-top: 0; margin-bottom: 25px; font-size: 1.2rem; font-weight: 700; color: #ffffff; text-align: center; letter-spacing: 0.5px;">Attendance Ratio Breakdown</h3>
        
        <div class="content-split-layout">
            <!-- Left Side: Graph & Legend -->
            <div class="graph-side">
                <div class="chart-legend-box">
                    <div class="legend-item" style="color: #22c55e;">
                        <div class="legend-color" style="background: #22c55e; color: #22c55e;"></div>
                        <?php echo $attendance_rate; ?>% present
                    </div>
                    <div class="legend-item" style="color: #ef4444;">
                        <div class="legend-color" style="background: #ef4444; color: #ef4444;"></div>
                        <?php echo $absence_rate; ?>% absent
                    </div>
                </div>

                <div style="position: relative; height: 280px; width: 100%; max-width: 320px;">
                    <canvas id="studentDoughnutChart"></canvas>
                </div>
            </div>

            <!-- Right Side: Monthly Remark Breakdown Box -->
            <div class="remarks-side">
                <h4>🏆 Monthly Remark</h4>
                <ul class="remark-list">
                    <li class="remark-item <?php echo ($monthly_remark === 'Excellent') ? 'active' : ''; ?>">
                        <span>Excellent</span>
                        <span style="font-size: 0.8rem; opacity: 0.8;">(95–100%)</span>
                    </li>
                    <li class="remark-item <?php echo ($monthly_remark === 'Good') ? 'active' : ''; ?>">
                        <span>Good</span>
                        <span style="font-size: 0.8rem; opacity: 0.8;">(90–94%)</span>
                    </li>
                    <li class="remark-item <?php echo ($monthly_remark === 'Fair') ? 'active' : ''; ?>">
                        <span>Fair</span>
                        <span style="font-size: 0.8rem; opacity: 0.8;">(85–89%)</span>
                    </li>
                    <li class="remark-item <?php echo ($monthly_remark === 'Needs Improvement') ? 'active' : ''; ?>">
                        <span>Needs Improvement</span>
                        <span style="font-size: 0.8rem; opacity: 0.8;">(Below 85%)</span>
                    </li>
                </ul>
                <div style="margin-top: 18px; text-align: center; font-size: 0.85rem; color: rgba(255,255,255,0.6);">
                    Current Status: <strong style="color: <?php echo $remark_color; ?>;"><?php echo $monthly_remark; ?></strong>
                </div>
            </div>
        </div>

    </div>

</div>

<script>
    const ctx = document.getElementById('studentDoughnutChart').getContext('2d');
    
    // Green gradient for Present
    const presentGradient = ctx.createLinearGradient(0, 0, 0, 400);
    presentGradient.addColorStop(0, '#22c55e');
    presentGradient.addColorStop(1, '#4ade80');

    // Red gradient for Absent
    const absentGradient = ctx.createLinearGradient(0, 0, 0, 400);
    absentGradient.addColorStop(0, '#ef4444');
    absentGradient.addColorStop(1, '#f87171');

    const studentDoughnutChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Present', 'Absent'],
            datasets: [{
                data: [<?php echo $total_present; ?>, <?php echo $total_absent; ?>],
                backgroundColor: [presentGradient, absentGradient],
                borderWidth: 4,
                borderColor: '#1e293b',
                borderRadius: 8,
                hoverOffset: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '75%',
            animation: {
                animateScale: true,
                animateRotate: true,
                duration: 1200
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: 'rgba(15, 23, 42, 0.95)',
                    titleFont: { size: 14, weight: 'bold' },
                    bodyFont: { size: 13 },
                    padding: 14,
                    cornerRadius: 10,
                    borderColor: 'rgba(255, 255, 255, 0.1)',
                    borderWidth: 1,
                    callbacks: {
                        label: function(context) {
                            let label = context.label || '';
                            let value = context.raw || 0;
                            let total = <?php echo $total_school_days > 0 ? $total_school_days : 1; ?>;
                            let percentage = Math.round((value / total) * 100);
                            return ` ${label}: ${value} days (${percentage}%)`;
                        }
                    }
                }
            }
        }
    });
</script>

</body>
</html>