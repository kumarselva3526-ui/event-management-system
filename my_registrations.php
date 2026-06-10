<?php
session_start();
include "config.php";
if(!isset($_SESSION["role"]) || $_SESSION["role"]!="student"){ header("Location: login.php"); exit(); }

$user    = $_SESSION["username"];
$uQ      = mysqli_query($conn,"SELECT id FROM users WHERE username='$user' LIMIT 1");
$u       = mysqli_fetch_assoc($uQ);
$user_id = (int)$u["id"];

$res = mysqli_query($conn,"
  SELECT r.id AS rid, e.event_name, e.event_date, e.event_time, e.venue, e.fee, r.pay_status
  FROM registrations r
  JOIN events e ON e.id = r.event_id
  WHERE r.user_id = $user_id
  ORDER BY e.event_date ASC
");
$total   = mysqli_num_rows($res);
$rows    = [];
$paid_c  = 0; $pending_c = 0;
while($row = mysqli_fetch_assoc($res)){
  $rows[] = $row;
  if(strtolower($row["pay_status"])=="paid") $paid_c++;
  else $pending_c++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<link rel="stylesheet" href="style.css">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Registrations</title>

</head>
<body>

<div class="topbar">
  <div class="topbar-left">
    <a href="student_dashboard.php" class="back-btn">&#8592; Back</a>
    College Event Management
  </div>
  <span class="topbar-right">👤 <?php echo htmlspecialchars($_SESSION["username"]); ?></span>
</div>

<div class="page">

  <div class="page-header">
    <div>
      <h1>📋 My Registrations</h1>
      <p>All events you have registered for</p>
    </div>
    </div>

  <!-- Stat Cards -->
  <div class="cardrow">
    <div class="card blue">
      <div class="card-icon">📋</div>
      <div class="card-info">
        <div class="num"><?php echo $total; ?></div>
        <div class="label">Total Registered</div>
      </div>
    </div>
    <div class="card green">
      <div class="card-icon">✅</div>
      <div class="card-info">
        <div class="num"><?php echo $paid_c; ?></div>
        <div class="label">Paid</div>
      </div>
    </div>
    <div class="card yellow">
      <div class="card-icon">⏳</div>
      <div class="card-info">
        <div class="num"><?php echo $pending_c; ?></div>
        <div class="label">Pending Payment</div>
      </div>
    </div>
  </div>

  <!-- Table -->
  <div class="table-card">
    <div class="table-card-header">
      <h3>📋 Registration List</h3>
      <span class="total-badge"><?php echo $total; ?> total</span>
    </div>
    <table>
      <thead>
        <tr><th>#</th><th>Event</th><th>Date</th><th>Time</th><th>Venue</th><th>Fee</th><th>Status</th><th>Action</th></tr>
      </thead>
      <tbody>
      <?php if(empty($rows)): ?>
      <tr class="empty-row">
        <td colspan="8">No registrations yet. <a href="view_events.php" style="color:#4f46e5;">Browse events!</a></td>
      </tr>
      <?php else: ?>
      <?php foreach($rows as $i => $row):
        $ps  = strtolower($row["pay_status"]);
        $cls = $ps==="paid" ? "paid" : "pending";
      ?>
      <tr>
        <td style="color:#9ca3af;font-size:12px;"><?php echo $i+1; ?></td>
        <td><span class="event-name"><?php echo htmlspecialchars($row["event_name"]); ?></span></td>
        <td><?php echo date('d M Y',strtotime($row["event_date"])); ?></td>
        <td style="color:#6b7280;"><?php echo substr($row["event_time"],0,5); ?></td>
        <td style="color:#6b7280;"><?php echo htmlspecialchars($row["venue"]); ?></td>
        <td>
          <?php if($row["fee"]==0): ?>
          <span class="fee-free">Free</span>
          <?php else: ?>
          <span class="fee-val">₹<?php echo $row["fee"]; ?></span>
          <?php endif; ?>
        </td>
        <td><span class="badge <?php echo $cls; ?>"><?php echo ucfirst($row["pay_status"]); ?></span></td>
        <td>
          <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
          <?php if(strtolower($row["pay_status"])!="paid" && $row["fee"]>0): ?>
            <a href="pay_now.php?rid=<?php echo $row["rid"]; ?>" class="btn-pay">💳 Pay Now</a>
          <?php else: ?>
            <span class="paid-done">✅ Paid</span>
          <?php endif; ?>
            <a href="ticket.php?rid=<?php echo $row["rid"]; ?>"
               style="display:inline-flex;align-items:center;gap:4px;padding:6px 10px;border-radius:8px;background:#ede9fe;color:#4f46e5;border:1px solid #c4b5fd;font-size:12px;font-weight:600;text-decoration:none;">
              🎫 Ticket
            </a>
            <a href="certificate.php?rid=<?php echo $row["rid"]; ?>"
               style="display:inline-flex;align-items:center;gap:4px;padding:6px 10px;border-radius:8px;background:#fef3c7;color:#92400e;border:1px solid #fcd34d;font-size:12px;font-weight:600;text-decoration:none;">
              📜 Cert
            </a>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>
  </div>

</div>
</body>
</html>