<?php
session_start();
include "config.php";
if(!isset($_SESSION["role"]) || $_SESSION["role"]!="student"){ header("Location: login.php"); exit(); }

$user    = $_SESSION["username"];
$uQ      = mysqli_query($conn,"SELECT id FROM users WHERE username='$user' LIMIT 1");
$u       = mysqli_fetch_assoc($uQ);
$user_id = (int)$u["id"];

$myCount    = (int)mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) AS c FROM registrations WHERE user_id=$user_id"))["c"];
$paidCount  = (int)mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) AS c FROM registrations WHERE user_id=$user_id AND pay_status='Paid'"))["c"];
$upcomingQ  = mysqli_query($conn,"SELECT COUNT(*) AS c FROM registrations r JOIN events e ON r.event_id=e.id WHERE r.user_id=$user_id AND e.event_date >= CURDATE()");
$upCount    = (int)mysqli_fetch_assoc($upcomingQ)["c"];

// Recent registrations
$recentQ = mysqli_query($conn,"SELECT e.event_name, e.event_date, e.event_time, e.venue, e.fee, r.pay_status
    FROM registrations r JOIN events e ON r.event_id=e.id
    WHERE r.user_id=$user_id ORDER BY e.event_date ASC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<link rel="stylesheet" href="style.css">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Dashboard</title>

</head>
<body>

<div class="topbar">
  <div class="topbar-left">
    <a href="logout.php"            class="action-btn danger">🚪 Logout</a>
    College Event Management
  </div>
  <span class="topbar-right">👤 <?php echo htmlspecialchars($_SESSION["username"]); ?></span>
</div>

<div class="page">

  <!-- Welcome -->
  <div class="welcome-box">
    <div>
      <h2>Welcome, <?php echo htmlspecialchars($_SESSION["username"]); ?>! 👋</h2>
      <p>Here's your event activity overview</p>
    </div>
    <div class="date-badge">
      <strong><?php echo date('d M Y'); ?></strong>
    </div>
  </div>

  <!-- Quick Actions -->
  <div class="quick-actions">
    <a href="view_events.php"       class="action-btn primary">📅 View Events</a>
    <a href="my_registrations.php"  class="action-btn secondary">📋 My Registrations</a>
  </div>

  <!-- Stat Cards -->
  <div class="cardrow">
    <div class="card blue">
      <div class="card-icon">📋</div>
      <div class="card-info">
        <div class="num"><?php echo $myCount; ?></div>
        <div class="label">Registered Events</div>
      </div>
    </div>
    <div class="card green">
      <div class="card-icon">✅</div>
      <div class="card-info">
        <div class="num"><?php echo $paidCount; ?></div>
        <div class="label">Payments Done</div>
      </div>
    </div>
    <div class="card orange">
      <div class="card-icon">🗓️</div>
      <div class="card-info">
        <div class="num"><?php echo $upCount; ?></div>
        <div class="label">Upcoming Events</div>
      </div>
    </div>
  </div>

  <!-- Recent Registrations Table -->
  <div class="table-card">
    <div class="table-card-header">
      <h3>📋 My Recent Registrations</h3>
      <a href="my_registrations.php">View All →</a>
    </div>
    <table>
      <thead>
        <tr><th>Event</th><th>Date</th><th>Time</th><th>Venue</th><th>Fee</th><th>Status</th></tr>
      </thead>
      <tbody>
      <?php if(mysqli_num_rows($recentQ)==0): ?>
      <tr class="empty-row">
        <td colspan="6">No registrations yet. <a href="view_events.php" style="color:#4f46e5;">Browse events!</a></td>
      </tr>
      <?php else: while($row=mysqli_fetch_assoc($recentQ)):
        $ps  = strtolower($row["pay_status"]);
        $cls = $ps==="paid"?"paid":($ps==="pending"?"pending":"free");
      ?>
      <tr>
        <td style="font-weight:600;color:#1e1b4b;"><?php echo htmlspecialchars($row["event_name"]); ?></td>
        <td><?php echo date('d M Y',strtotime($row["event_date"])); ?></td>
        <td style="color:#6b7280;"><?php echo substr($row["event_time"],0,5); ?></td>
        <td style="color:#6b7280;"><?php echo htmlspecialchars($row["venue"]); ?></td>
        <td style="color:#10b981;font-weight:600;"><?php echo $row["fee"]>0 ? '₹'.$row["fee"] : 'Free'; ?></td>
        <td><span class="badge <?php echo $cls; ?>"><?php echo ucfirst($row["pay_status"]); ?></span></td>
      </tr>
      <?php endwhile; endif; ?>
      </tbody>
    </table>
  </div>

</div>
</body>
</html>