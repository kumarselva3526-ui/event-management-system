<?php
session_start();
include "config.php";
if(!isset($_SESSION["role"]) || $_SESSION["role"]!="admin"){ header("Location: login.php"); exit(); }

$ev  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM events"))["c"];
$reg = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM registrations"))["c"];
$up  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM events WHERE event_date >= CURDATE()"))["c"];

$recent      = mysqli_query($conn,"SELECT * FROM events ORDER BY id DESC LIMIT 5");
$recent_regs = mysqli_query($conn,"SELECT r.*, u.username, e.event_name FROM registrations r JOIN users u ON r.user_id=u.id JOIN events e ON r.event_id=e.id ORDER BY r.id DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<link rel="stylesheet" href="style.css">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard</title>

</head>
<body>

<!-- Topbar -->
<div class="topbar">
    <div class="topbar-left">
       <a href="logout.php"class="action-btn secondary" style="margin-left:auto;color:#ef4444;border-color:#fecaca;">🚪 Logout</a>
        Event Management System
    </div>
    <span class="topbar-right">👤 Admin Panel</span>
</div>

<div class="page">

    <!-- Welcome -->
    <div class="welcome-box">
        <div>
            <h2>Welcome, Admin! 👋</h2>
            <p>Logged in as: <strong><?php echo htmlspecialchars($_SESSION["username"]); ?></strong></p>
        </div>
        <div class="date-badge">
            <strong><?php echo date('d M Y'); ?></strong>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="quick-actions">
        <a href="add_event.php"           class="action-btn primary">➕ Add New Event</a>
        <a href="admin_view_events.php"   class="action-btn secondary">🗂 Manage Events</a>
        <a href="admin_registrations.php" class="action-btn secondary">👥 Registrations</a>
        <a href="revenue_chart.php"       class="action-btn secondary">📊 Revenue</a>
    </div>

    <!-- Stat Cards -->
    <div class="cardrow">
        <div class="card blue">
            <div class="card-icon">📅</div>
            <div class="card-info">
                <div class="num"><?php echo $ev; ?></div>
                <div class="label">Total Events</div>
            </div>
        </div>
        <div class="card green">
            <div class="card-icon">👥</div>
            <div class="card-info">
                <div class="num"><?php echo $reg; ?></div>
                <div class="label">Total Registrations</div>
            </div>
        </div>
        <div class="card orange">
            <div class="card-icon">🗓️</div>
            <div class="card-info">
                <div class="num"><?php echo $up; ?></div>
                <div class="label">Upcoming Events</div>
            </div>
        </div>
    </div>

    <!-- Tables -->
    <div class="tables-row">

        <!-- Recent Events -->
        <div class="table-card">
            <div class="table-card-header">
                <h3>📅 Recent Events</h3>
                <a href="admin_view_events.php">View All →</a>
            </div>
            <table>
                <thead><tr><th>Event Name</th><th>Date</th><th>Fee</th></tr></thead>
                <tbody>
                <?php if(mysqli_num_rows($recent) > 0):
                      while($e = mysqli_fetch_assoc($recent)): ?>
                <tr>
                    <td><?php echo htmlspecialchars($e['event_name']); ?></td>
                    <td style="color:#6b7280;font-size:12px;"><?php echo date('d M Y',strtotime($e['event_date'])); ?></td>
                    <td style="color:#10b981;font-weight:600;"><?php echo $e['fee']>0 ? '₹'.$e['fee'] : 'Free'; ?></td>
                </tr>
                <?php endwhile; else: ?>
                <tr class="empty-row"><td colspan="3">No events yet</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Recent Registrations -->
        <div class="table-card">
            <div class="table-card-header">
                <h3>👥 Recent Registrations</h3>
                <a href="admin_registrations.php">View All →</a>
            </div>
            <table>
                <thead><tr><th>Student</th><th>Event</th><th>Payment</th></tr></thead>
                <tbody>
                <?php if(mysqli_num_rows($recent_regs) > 0):
                      while($r = mysqli_fetch_assoc($recent_regs)): ?>
                <tr>
                    <td><?php echo htmlspecialchars($r['username']); ?></td>
                    <td style="font-size:12px;color:#6b7280;"><?php echo htmlspecialchars(substr($r['event_name'],0,22)); ?>...</td>
                    <td>
                        <?php $ps=strtolower($r['pay_status']); $cls=$ps==='paid'?'paid':($ps==='free'?'free':'pending'); ?>
                        <span class="badge <?php echo $cls; ?>"><?php echo ucfirst($r['pay_status']); ?></span>
                    </td>
                </tr>
                <?php endwhile; else: ?>
                <tr class="empty-row"><td colspan="3">No registrations yet</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>

</body>
</html>