<?php
session_start();
include "config.php";
if(!isset($_SESSION["role"]) || $_SESSION["role"]!="admin"){ header("Location: login.php"); exit(); }

if(isset($_GET["delete"])){
  $id=(int)$_GET["delete"];
  mysqli_query($conn,"DELETE FROM events WHERE id=$id");
  header("Location: admin_view_events.php?msg=deleted"); exit();
}

$success     = (isset($_GET["msg"]) && $_GET["msg"]=="deleted") ? "Event deleted successfully!" : "";
$q           = isset($_GET["q"]) ? trim($_GET["q"]) : "";
$q_safe      = mysqli_real_escape_string($conn,$q);
$where       = ($q_safe!="") ? "WHERE event_name LIKE '%$q_safe%' OR venue LIKE '%$q_safe%'" : "";
$res         = mysqli_query($conn,"SELECT * FROM events $where ORDER BY event_date ASC");
$total_count = mysqli_num_rows($res);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<link rel="stylesheet" href="style.css">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Events</title>

</head>
<body>

<div class="topbar">
  <div class="topbar-left">
    <a href="admin_dashboard.php" class="back-btn">&#8592; Back</a>
    Manage Events
  </div>
  <span class="topbar-right">👤 Admin Panel</span>
</div>

<div class="page">

  <!-- ✅ FIXED: page-header properly closed -->
  <div class="page-header">
    <div>
      <h1>☠️ Manage Events</h1>
      <p>Edit or delete events</p>
    </div>
</div>

  <!-- ✅ FIXED: alert outside page-header -->
  <?php if($success): ?>
  <div class="alert-success">✅ <?php echo htmlspecialchars($success); ?></div>
  <?php endif; ?>

  <!-- Search -->
  <div class="search-card">
    <form method="get" style="display:contents;">
      <div class="search-wrap">
        <span style="font-size:16px;">🔍</span>
        <input type="text" name="q" placeholder="Search by event name or venue..."
               value="<?php echo htmlspecialchars($q); ?>">
      </div>
      <button type="submit" class="btn-search">Search</button>
      <?php if($q): ?><a href="admin_view_events.php" class="btn-clear">Clear</a><?php endif; ?>
    </form>
    <div class="result-count"><strong><?php echo $total_count; ?></strong> event(s) found</div>
  </div>

  <!-- Table -->
  <div class="table-card">
    <div class="table-card-header">
      <h3>📋 Events List</h3>
      <span class="total-badge"><?php echo $total_count; ?> total</span>
    </div>
    <table>
      <thead>
        <tr>
          <th>Image</th><th>Event Name</th><th>Category</th><th>Date</th>
          <th>Time</th><th>Venue</th><th>Fee</th><th>Seats</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php while($row=mysqli_fetch_assoc($res)):
        $eid=(int)$row["id"];
        $img=$row["image_path"];
        if($img && strpos($img,"uploads/")!==0) $img="uploads/".$img;
        $ename=addslashes(htmlspecialchars($row["event_name"]));
      ?>
      <tr>
        <td>
          <?php if($img): ?>
          <img src="<?php echo htmlspecialchars($img); ?>" class="event-img" alt="">
          <?php else: ?>
          <div class="no-img">📷</div>
          <?php endif; ?>
        </td>
        <td><span class="event-name"><?php echo htmlspecialchars($row["event_name"]); ?></span></td>
        <td>
          <?php if($row["category"]): ?>
          <span style="background:#ede9fe;color:#4c1d95;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600;"><?php echo htmlspecialchars($row["category"]); ?></span>
          <?php else: ?>
          <span style="color:#9ca3af;font-size:12px;">—</span>
          <?php endif; ?>
        </td>
        <td><?php echo date('d M Y',strtotime($row["event_date"])); ?></td>
        <td style="color:#6b7280;"><?php echo date('h:i A',strtotime($row["event_time"])); ?></td>
        <td style="color:#6b7280;"><?php echo htmlspecialchars($row["venue"]); ?></td>
        <td>
          <?php if($row["fee"]==0): ?>
          <span class="fee-badge fee-free">Free</span>
          <?php else: ?>
          <span class="fee-badge fee-paid">₹<?php echo $row["fee"]; ?></span>
          <?php endif; ?>
        </td>
        <td style="font-weight:600;"><?php echo $row["max_seats"]; ?></td>
        <td>
          <div class="action-wrap">
            <a href="edit_event.php?id=<?php echo $eid; ?>" class="btn-edit">✏️ Edit</a>
            <!-- ✅ Custom confirm box instead of browser alert -->
            <button class="btn-delete" onclick="showConfirm(<?php echo $eid; ?>,'<?php echo $ename; ?>')">🗑️ Delete</button>
          </div>
        </td>
      </tr>
      <?php endwhile; ?>
      <?php if($total_count==0): ?>
      <tr class="empty-row">
        <td colspan="8">
          <?php if($q): ?>No events found for "<?php echo htmlspecialchars($q); ?>"
          <?php else: ?>No events yet. <a href="add_event.php" style="color:#4f46e5;">Add one!</a><?php endif; ?>
        </td>
      </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- ✅ Custom Confirm Modal -->
<div class="modal-overlay" id="confirmModal">
  <div class="modal-box">
    <div class="modal-icon">🗑️</div>
    <div class="modal-title">Delete Event?</div>
    <div class="modal-sub" id="modalSubText">This action cannot be undone.</div>
    <div class="modal-actions">
      <button class="modal-cancel" onclick="closeConfirm()">Cancel</button>
      <a class="modal-confirm" id="confirmBtn" href="#">Yes, Delete</a>
    </div>
  </div>
</div>

<script>
function showConfirm(id, name) {
  document.getElementById('modalSubText').textContent = '"' + name + '" will be permanently deleted.';
  document.getElementById('confirmBtn').href = 'admin_view_events.php?delete=' + id;
  document.getElementById('confirmModal').classList.add('show');
}
function closeConfirm() {
  document.getElementById('confirmModal').classList.remove('show');
}
document.getElementById('confirmModal').addEventListener('click', function(e) {
  if(e.target === this) closeConfirm();
});
</script>
</body>
</html>