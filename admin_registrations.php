<?php
session_start();
include "config.php";
if(!isset($_SESSION["role"]) || $_SESSION["role"]!="admin"){ header("Location: login.php"); exit(); }

// Handle Mark as Paid
if(isset($_GET["markpaid"])){
    $rid = (int)$_GET["markpaid"];
    mysqli_query($conn,"UPDATE registrations SET pay_status='Paid' WHERE id=$rid");
    $paid_msg = "Payment marked as Paid!";
}

// Handle Mark as Pending
if(isset($_GET["markpending"])){
    $rid = (int)$_GET["markpending"];
    mysqli_query($conn,"UPDATE registrations SET pay_status='Pending' WHERE id=$rid");
    $paid_msg = "Payment marked as Pending!";
}

$event_id = isset($_GET["event_id"]) ? (int)$_GET["event_id"] : 0;
$search   = isset($_GET["search"]) ? trim(mysqli_real_escape_string($conn, $_GET["search"])) : "";

$where = "WHERE 1=1";
if($event_id > 0) $where .= " AND r.event_id = $event_id";
if($search) $where .= " AND (u.roll_number LIKE '%$search%' OR u.username LIKE '%$search%')";

$title = "All Registrations";
if($event_id > 0){
    $evQ = mysqli_query($conn,"SELECT event_name FROM events WHERE id=$event_id LIMIT 1");
    if($evQ && mysqli_num_rows($evQ)==1)
        $title = "Registrations — " . mysqli_fetch_assoc($evQ)["event_name"];
}

$sql = "SELECT r.id AS rid, u.username, u.roll_number, e.event_name, e.event_date, e.event_time, e.venue, e.fee, r.pay_status
        FROM registrations r
        JOIN users u ON u.id = r.user_id
        JOIN events e ON e.id = r.event_id
        $where
        ORDER BY e.event_date ASC, u.username ASC";
$res         = mysqli_query($conn,$sql);
$total_count = mysqli_num_rows($res);

// Stats
$paid_count    = 0; $pending_count = 0; $free_count = 0;
$rows_cache    = [];
while($row = mysqli_fetch_assoc($res)){
    $rows_cache[] = $row;
    $ps = strtolower($row["pay_status"]);
    if($ps=="paid")         $paid_count++;
    elseif($ps=="pending")  $pending_count++;
    else                    $free_count++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<link rel="stylesheet" href="style.css">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>View Registrations</title>

</head>
<body>

<div class="topbar">
  <div class="topbar-left">
    <a href="admin_dashboard.php" class="back-btn">&#8592; Back</a>
    View Registrations
  </div>
  <span class="topbar-right">👤 Admin Panel</span>
</div>

<div class="page">

  <div class="page-header">
    <div>
      <h1>👥 <?php echo htmlspecialchars($title); ?></h1>
      <p>All student registrations<?php echo $event_id>0 ? ' for this event' : ' across all events'; ?></p>
    </div>
    <a href="export_csv.php<?php echo ($event_id>0 ? '?event_id='.$event_id : ''); ?>" class="btn-export">
      📥 Export CSV
    </a>
  </div>

  <!-- Search by Roll Number / Name -->
  <div class="search-card" style="margin-bottom:20px;">
    <form method="GET" style="display:contents;">
      <?php if($event_id > 0): ?>
      <input type="hidden" name="event_id" value="<?php echo $event_id; ?>">
      <?php endif; ?>
      <div class="search-wrap">
        <span style="font-size:16px;">🔍</span>
        <input type="text" name="search"
               placeholder="Search by Roll Number or Student Name..."
               value="<?php echo htmlspecialchars($search); ?>"
               style="flex:1;padding:11px 0;border:none;background:transparent;font-size:14px;color:#111827;outline:none;font-family:inherit;">
      </div>
      <button type="submit" class="btn-search">Search</button>
      <?php if($search): ?>
      <a href="admin_registrations.php<?php echo $event_id>0?'?event_id='.$event_id:''; ?>" class="btn-clear">✕ Clear</a>
      <?php endif; ?>
    </form>
    <div style="font-size:13px;color:#6b7280;">
      <strong style="color:#4f46e5;"><?php echo $total_count; ?></strong> result(s)
    </div>
  </div>

  <!-- Stat Cards -->
  <div class="cardrow">
    <div class="card blue">
      <div class="card-icon">📋</div>
      <div class="card-info">
        <div class="num"><?php echo $total_count; ?></div>
        <div class="label">Total Registrations</div>
      </div>
    </div>
    <div class="card green">
      <div class="card-icon">✅</div>
      <div class="card-info">
        <div class="num"><?php echo $paid_count; ?></div>
        <div class="label">Paid</div>
      </div>
    </div>
    <div class="card yellow">
      <div class="card-icon">⏳</div>
      <div class="card-info">
        <div class="num"><?php echo $pending_count; ?></div>
        <div class="label">Pending</div>
      </div>
    </div>
    <div class="card orange">
      <div class="card-icon">🆓</div>
      <div class="card-info">
        <div class="num"><?php echo $free_count; ?></div>
        <div class="label">Free</div>
      </div>
    </div>
  </div>

  <!-- Table -->
  <div class="table-card">
    <div class="table-card-header">
      <h3>📋 Registration List</h3>
      <span class="total-badge"><?php echo $total_count; ?> total</span>
    </div>

    <?php if(isset($paid_msg)): ?>
    <div style="margin:12px 16px;padding:10px 16px;background:#d1fae5;border:1px solid #a7f3d0;border-radius:8px;font-size:13px;color:#065f46;">
      ✅ <?php echo $paid_msg; ?>
    </div>
    <?php endif; ?>

    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Roll No</th>
          <th>Student</th>
          <th>Event</th>
          <th>Date</th>
          <th>Time</th>
          <th>Venue</th>
          <th>Fee</th>
          <th>Status</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
      <?php if(empty($rows_cache)): ?>
      <tr class="empty-row"><td colspan="9">No registrations found.</td></tr>
      <?php else: ?>
      <?php foreach($rows_cache as $i => $row):
        $ps  = strtolower($row["pay_status"]);
        $cls = $ps==="paid" ? "paid" : ($ps==="pending" ? "pending" : "free");
        $back = $event_id > 0 ? "&event_id=$event_id" : "";
        $row_bg = $ps==='paid' ? 'background:#f0fdf4;' : ($ps==='pending' ? 'background:#fffbeb;' : '');
      ?>
      <tr style="<?php echo $row_bg; ?>">
        <td style="color:#9ca3af;font-size:12px;"><?php echo $i+1; ?></td>
        <td><span style="background:#ede9fe;color:#4c1d95;padding:2px 8px;border-radius:6px;font-size:11px;font-weight:600;font-family:monospace;"><?php echo htmlspecialchars($row["roll_number"] ?? '—'); ?></span></td>
        <td><span class="username"><?php echo htmlspecialchars($row["username"]); ?></span></td>
        <td style="font-weight:500;"><?php echo htmlspecialchars($row["event_name"]); ?></td>
        <td><?php echo date('d M Y',strtotime($row["event_date"])); ?></td>
        <td style="color:#6b7280;"><?php echo substr($row["event_time"],0,5); ?></td>
        <td style="color:#6b7280;"><?php echo htmlspecialchars($row["venue"]); ?></td>
        <td>
          <?php if($row["fee"]==0): ?>
          <span class="fee-free">Free</span>
          <?php else: ?>
          <span class="fee-green">₹<?php echo $row["fee"]; ?></span>
          <?php endif; ?>
        </td>
        <td><span class="badge <?php echo $cls; ?>"><?php echo ucfirst($row["pay_status"]); ?></span></td>
        <td>
          <?php if($ps === "pending"): ?>
          <a href="admin_registrations.php?markpaid=<?php echo $row["rid"].$back; ?>"
             style="display:inline-flex;align-items:center;gap:4px;padding:6px 12px;border-radius:8px;background:#d1fae5;color:#065f46;border:1px solid #a7f3d0;font-size:12px;font-weight:600;text-decoration:none;"
             onclick="return confirm('Mark as Paid?')">
            ✅ Mark Paid
          </a>
          <?php else: ?>
          <span style="font-size:12px;color:#9ca3af;">—</span>
          <?php endif; ?>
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