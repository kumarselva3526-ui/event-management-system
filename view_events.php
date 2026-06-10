<?php
session_start();
include "config.php";
if(!isset($_SESSION["role"]) || $_SESSION["role"]!="student"){ header("Location: login.php"); exit(); }

$user    = $_SESSION["username"];
$uQ      = mysqli_query($conn,"SELECT id FROM users WHERE username='$user' LIMIT 1");
$u       = mysqli_fetch_assoc($uQ);
$user_id = (int)$u["id"];

$success = ""; $error = "";

if(isset($_POST["register"])){
  $event_id = (int)$_POST["event_id"];

  $chk = mysqli_query($conn,"SELECT id FROM registrations WHERE user_id=$user_id AND event_id=$event_id");
  if(mysqli_num_rows($chk) > 0){
    // Already registered — if pay button clicked, go to pay_now
    $existing = mysqli_fetch_assoc($chk);
    if(isset($_POST["go_pay"]) && $_POST["go_pay"] == "1"){
      header("Location: pay_now.php?rid=".$existing["id"]); exit();
    }
    $error = "You have already registered for this event!";
  } else {
    $eQ  = mysqli_query($conn,"SELECT max_seats, fee FROM events WHERE id=$event_id");
    $e   = mysqli_fetch_assoc($eQ);
    $max = (int)$e["max_seats"];
    $fee = (float)$e["fee"];
    $cQ  = mysqli_query($conn,"SELECT COUNT(*) AS c FROM registrations WHERE event_id=$event_id");
    $c   = (int)mysqli_fetch_assoc($cQ)["c"];
    if($c >= $max){
      $error = "Sorry, this event is full!";
    } else {
      $status = ($fee == 0) ? "Paid" : "Pending";
      mysqli_query($conn,"INSERT INTO registrations(user_id,event_id,pay_status) VALUES($user_id,$event_id,'$status')");
      $new_rid = mysqli_insert_id($conn);

      if($fee > 0 && isset($_POST["go_pay"]) && $_POST["go_pay"] == "1"){
        // Pay button clicked — register + redirect to pay
        header("Location: pay_now.php?rid=$new_rid"); exit();
      } else {
        $success = $fee == 0 ? "Registered successfully! This is a free event." : "Registered! You can pay later from My Registrations.";
      }
    }
  }
}

$search   = isset($_GET["search"])   ? trim(mysqli_real_escape_string($conn,$_GET["search"])) : "";
$filter   = isset($_GET["filter"])   ? trim($_GET["filter"]) : "all";

$where = "WHERE 1=1";
if($search) $where .= " AND (event_name LIKE '%$search%' OR venue LIKE '%$search%' OR description LIKE '%$search%')";
if($filter === "free") $where .= " AND fee = 0";
if($filter === "paid") $where .= " AND fee > 0";

$events = mysqli_query($conn,"SELECT * FROM events $where ORDER BY event_date ASC");
$total_events = mysqli_num_rows($events);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<link rel="stylesheet" href="style.css">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>View Events</title>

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
      <h1>📅 Available Events</h1>
      <p>Browse and register for upcoming college events</p>
    </div>
    <div style="display:flex;align-items:center;gap:6px;background:#d1fae5;border:1px solid #a7f3d0;padding:6px 14px;border-radius:20px;">
      <span style="width:8px;height:8px;background:#10b981;border-radius:50%;display:inline-block;animation:pulse 1.5s infinite;"></span>
      <span style="font-size:12px;font-weight:600;color:#065f46;">Live Seats</span>
      <span style="font-size:10px;color:#6b7280;" id="live-timer"></span>
    </div>
  </div>

  <style>
  @keyframes pulse{0%,100%{opacity:1;}50%{opacity:0.3;}}
  </style>

  <!-- Search & Filter -->
  <div class="search-card" style="margin-bottom:20px;">
    <form method="GET" style="display:contents;">
      <div class="search-wrap">
        <span style="font-size:16px;">🔍</span>
        <input type="text" name="search"
               placeholder="Search events, venue..."
               value="<?php echo htmlspecialchars($search); ?>"
               style="flex:1;padding:11px 0;border:none;background:transparent;font-size:14px;color:#111827;outline:none;font-family:inherit;">
      </div>
      <!-- Filter buttons -->
      <div style="display:flex;gap:8px;">
        <button type="submit" name="filter" value="all"
          style="padding:10px 16px;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;font-family:inherit;border:1.5px solid <?php echo $filter==='all'?'#4f46e5':'#e5e7eb'; ?>;background:<?php echo $filter==='all'?'#4f46e5':'#fff'; ?>;color:<?php echo $filter==='all'?'#fff':'#6b7280'; ?>;">
          All
        </button>
        <button type="submit" name="filter" value="free"
          style="padding:10px 16px;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;font-family:inherit;border:1.5px solid <?php echo $filter==='free'?'#10b981':'#e5e7eb'; ?>;background:<?php echo $filter==='free'?'#10b981':'#fff'; ?>;color:<?php echo $filter==='free'?'#fff':'#6b7280'; ?>;">
          🆓 Free
        </button>
        <button type="submit" name="filter" value="paid"
          style="padding:10px 16px;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;font-family:inherit;border:1.5px solid <?php echo $filter==='paid'?'#4f46e5':'#e5e7eb'; ?>;background:<?php echo $filter==='paid'?'#ede9fe':'#fff'; ?>;color:<?php echo $filter==='paid'?'#4f46e5':'#6b7280'; ?>;">
          💰 Paid
        </button>
      </div>
      <?php if($search || $filter !== 'all'): ?>
      <a href="view_events.php"
         style="padding:10px 16px;border-radius:8px;background:#fff;color:#ef4444;border:1.5px solid #fecaca;font-size:12px;font-weight:600;text-decoration:none;white-space:nowrap;">
        ✕ Clear
      </a>
      <?php endif; ?>
    </form>
    <div style="font-size:13px;color:#6b7280;white-space:nowrap;">
      <strong style="color:#4f46e5;"><?php echo $total_events; ?></strong> event(s)
    </div>
  </div>

  <?php if($success): ?>
  <div class="alert success">✅ <?php echo htmlspecialchars($success); ?></div>
  <div id="toast" style="position:fixed;bottom:24px;right:24px;background:#1e1b4b;color:#fff;padding:16px 20px;border-radius:14px;box-shadow:0 8px 32px rgba(0,0,0,0.2);z-index:9999;display:flex;align-items:center;gap:12px;max-width:320px;animation:slideIn 0.4s ease;">
    <span style="font-size:28px;">🎓</span>
    <div>
      <div style="font-size:13px;font-weight:700;margin-bottom:3px;">Registration Successful!</div>
      <div style="font-size:11px;opacity:0.8;"><?php echo htmlspecialchars($success); ?></div>
      <a href="my_registrations.php" style="display:inline-block;margin-top:6px;background:#4f46e5;color:#fff;padding:4px 12px;border-radius:6px;font-size:11px;text-decoration:none;">🎫 View Ticket</a>
    </div>
    <span onclick="document.getElementById('toast').remove()" style="cursor:pointer;opacity:0.6;font-size:18px;margin-left:auto;">✕</span>
  </div>
  <style>
  @keyframes slideIn{from{transform:translateX(100px);opacity:0;}to{transform:translateX(0);opacity:1;}}
  </style>
  <script>
  setTimeout(function(){ var t=document.getElementById('toast'); if(t) t.remove(); }, 6000);
  </script>
  <?php endif; ?>
  <?php if($error): ?>
  <div class="alert error">⚠️ <?php echo htmlspecialchars($error); ?></div>
  <?php endif; ?>

  <?php
  $event_list = [];
  while($row = mysqli_fetch_assoc($events)) $event_list[] = $row;
  ?>

  <?php if(empty($event_list)): ?>
  <div class="empty-state">
    <div class="emoji">📭</div>
    <p>No events available right now. Check back later!</p>
  </div>
  <?php else: ?>

  <div class="events-grid">
  <?php foreach($event_list as $row):
    $eid = (int)$row["id"];
    $img = $row["image_path"];
    if($img && strpos($img,"uploads/")!==0) $img="uploads/".$img;

    $cQ  = mysqli_query($conn,"SELECT COUNT(*) AS c FROM registrations WHERE event_id=$eid");
    $reg = (int)mysqli_fetch_assoc($cQ)["c"];
    $rem = (int)$row["max_seats"] - $reg;
    $pct = $row["max_seats"] > 0 ? min(100, round(($reg/$row["max_seats"])*100)) : 100;

    $seat_cls = $rem <= 0 ? "full" : ($rem <= 3 ? "low" : "ok");
    $seat_txt = $rem <= 0 ? "Full" : ($rem <= 3 ? "Only $rem left!" : "$rem / {$row['max_seats']}");

    // Check already registered
    $isReg = mysqli_num_rows(mysqli_query($conn,"SELECT id FROM registrations WHERE user_id=$user_id AND event_id=$eid")) > 0;
  ?>
  <div class="event-card">

    <?php if($img): ?>
    <img src="<?php echo htmlspecialchars($img); ?>" class="event-card-img" alt="">
    <?php else: ?>
    <div class="event-card-no-img">🎓</div>
    <?php endif; ?>

    <div class="event-card-body">
      <div class="event-card-title"><?php echo htmlspecialchars($row["event_name"]); ?></div>
      <?php if($row["description"]): ?>
      <div class="event-card-desc"><?php echo htmlspecialchars($row["description"]); ?></div>
      <?php endif; ?>

      <div class="info-row">
        <span class="info-pill">📅 <?php echo date('d M Y',strtotime($row["event_date"])); ?></span>
        <span class="info-pill">🕐 <?php echo substr($row["event_time"],0,5); ?></span>
        <span class="info-pill">📍 <?php echo htmlspecialchars($row["venue"]); ?></span>
        <?php if($row["coordinator"]): ?>
        <span class="info-pill">👤 <?php echo htmlspecialchars($row["coordinator"]); ?></span>
        <?php endif; ?>
      </div>

      <div class="seats-wrap">
        <div class="seats-header">
          <span class="seats-label">Seats</span>
          <span class="seats-count <?php echo $seat_cls; ?>" id="seat-txt-<?php echo $eid; ?>"><?php echo $seat_txt; ?></span>
        </div>
        <div class="seats-bar">
          <div class="seats-fill <?php echo $seat_cls; ?>" id="seat-bar-<?php echo $eid; ?>" style="width:<?php echo $pct; ?>%"></div>
        </div>
      </div>
    </div>

    <div class="event-card-footer" style="flex-wrap:wrap;gap:10px;">
      <div>
        <?php if($row["fee"] > 0): ?>
        <div style="font-size:11px;color:#6b7280;margin-bottom:3px;">Registration Fee</div>
        <span class="fee-tag">₹<?php echo $row["fee"]; ?></span>
        <?php else: ?>
        <div style="font-size:11px;color:#6b7280;margin-bottom:3px;">Registration Fee</div>
        <span class="fee-tag free">🆓 Free</span>
        <?php endif; ?>
      </div>

      <?php if($isReg): ?>
        <?php if($row["fee"] > 0):
          // Get registration id for pay button
          $regQ = mysqli_query($conn,"SELECT id FROM registrations WHERE user_id=$user_id AND event_id=$eid LIMIT 1");
          $regRow = mysqli_fetch_assoc($regQ);
          $reg_id = $regRow ? $regRow["id"] : 0;
          // Check pay status
          $payQ = mysqli_query($conn,"SELECT pay_status FROM registrations WHERE id=$reg_id LIMIT 1");
          $payRow = mysqli_fetch_assoc($payQ);
          $pay_status = $payRow ? strtolower($payRow["pay_status"]) : "pending";
        ?>
          <?php if($pay_status === "paid"): ?>
            <span class="registered-badge">✅ Registered & Paid</span>
          <?php else: ?>
            <div style="display:flex;flex-direction:column;gap:6px;align-items:flex-end;">
              <span class="registered-badge">✅ Registered</span>
              <a href="pay_now.php?rid=<?php echo $reg_id; ?>" class="btn-register-paid" style="font-size:12px;padding:7px 16px;text-decoration:none;">💳 Pay ₹<?php echo $row["fee"]; ?></a>
            </div>
          <?php endif; ?>
        <?php else: ?>
          <span class="registered-badge">✅ Registered</span>
        <?php endif; ?>
      <?php elseif($rem <= 0): ?>
        <button class="btn-full" disabled>Seats Full</button>
      <?php else: ?>
        <form method="post" style="width:100%;">
          <input type="hidden" name="event_id" value="<?php echo $eid; ?>">
          <?php if($row["fee"] > 0): ?>
          <div style="display:flex;gap:8px;width:100%;">
            <button type="submit" name="register"
              style="flex:1;padding:10px 4px;background:#10b981;color:#fff;border:none;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;font-family:inherit;text-align:center;white-space:nowrap;">
              📋 Register
            </button>
            <button type="submit" name="register"
              style="flex:1;padding:10px 4px;background:linear-gradient(135deg,#4f46e5,#9333ea);color:#fff;border:none;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;font-family:inherit;text-align:center;white-space:nowrap;"
              onclick="this.form.querySelector('.go-pay').value='1'">
              💳 Pay ₹<?php echo $row["fee"]; ?>
            </button>
            <input type="hidden" name="go_pay" class="go-pay" value="0">
          </div>
          <?php else: ?>
          <button type="submit" name="register"
            style="width:100%;padding:10px;background:#10b981;color:#fff;border:none;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;font-family:inherit;">
            ✅ Register Free
          </button>
          <?php endif; ?>
        </form>
      <?php endif; ?>
    </div>

  </div>
  <?php endforeach; ?>
  </div>

  <?php endif; ?>
</div>

<script>
function updateSeats(){
    fetch('seat_live.php')
    .then(r => r.json())
    .then(data => {
        Object.keys(data).forEach(function(eid){
            var d = data[eid];

            // Update seats text
            var txt = document.getElementById('seat-txt-' + eid);
            if(txt){
                txt.textContent = d.txt;
                txt.className = 'seats-count ' + d.cls;
            }

            // Update bar
            var bar = document.getElementById('seat-bar-' + eid);
            if(bar){
                bar.style.width = d.pct + '%';
                bar.className = 'seats-fill ' + d.cls;
            }

            // Update register button area
            var btnWrap = document.getElementById('btn-wrap-' + eid);
            if(btnWrap && d.rem <= 0){
                btnWrap.innerHTML = '<button class="btn-full" disabled>Seats Full</button>';
            }
        });

        // Update live timer
        var timer = document.getElementById('live-timer');
        if(timer){
            var now = new Date();
            timer.textContent = 'Updated: ' + now.toLocaleTimeString();
        }
    })
    .catch(function(){});
}

// Run every 30 seconds
setInterval(updateSeats, 30000);
</script>
</body>
</html>