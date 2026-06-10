<?php
session_start();
include "config.php";
if(!isset($_SESSION["role"]) || $_SESSION["role"]!="student"){ header("Location: login.php"); exit(); }

$rid     = isset($_GET["rid"]) ? (int)$_GET["rid"] : 0;
$user_id = (int)(mysqli_fetch_assoc(mysqli_query($conn,"SELECT id FROM users WHERE username='".$_SESSION["username"]."' LIMIT 1"))["id"]);

$stmt = mysqli_query($conn,"
    SELECT r.id AS rid, r.pay_status, e.event_name, e.event_date, e.event_time,
           e.venue, e.fee, e.coordinator, e.category, u.username
    FROM registrations r
    JOIN events e ON e.id = r.event_id
    JOIN users  u ON u.id = r.user_id
    WHERE r.id=$rid AND r.user_id=$user_id
    LIMIT 1
");
if(!$stmt || mysqli_num_rows($stmt)==0){ header("Location: my_registrations.php"); exit(); }
$t = mysqli_fetch_assoc($stmt);

$ticket_id  = "TKT-" . date('Y') . "-" . str_pad($rid, 5, '0', STR_PAD_LEFT);
$verify_url = "http://localhost/event_management/verify.php?tid=" . urlencode($ticket_id);
$qr_url     = "https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=" . urlencode($verify_url);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Event Ticket — <?php echo htmlspecialchars($t['event_name']); ?></title>
<link rel="stylesheet" href="style.css">
<style>
.ticket-page { min-height:100vh; background:#f1f5f9; display:flex; flex-direction:column; align-items:center; justify-content:center; padding:80px 20px 40px; }
.ticket-actions { display:flex; gap:12px; margin-bottom:24px; }
.btn-print { padding:10px 24px; background:linear-gradient(135deg,#4f46e5,#9333ea); color:#fff; border:none; border-radius:10px; font-size:13px; font-weight:600; cursor:pointer; font-family:inherit; box-shadow:0 4px 12px rgba(79,70,229,0.3); }
.btn-back-ticket { padding:10px 20px; background:#fff; color:#6b7280; border:1.5px solid #e5e7eb; border-radius:10px; font-size:13px; font-weight:500; text-decoration:none; }

/* Ticket Card */
.ticket {
    width:100%; max-width:680px;
    background:#fff;
    border-radius:20px;
    overflow:hidden;
    box-shadow:0 8px 40px rgba(79,70,229,0.15);
    border:1px solid #e0e7ff;
}

/* Top color strip */
.ticket-top {
    background:linear-gradient(135deg,#4f46e5,#9333ea);
    padding:24px 32px;
    display:flex; align-items:center; justify-content:space-between;
}
.ticket-top .event-title { font-size:20px; font-weight:700; color:#fff; max-width:380px; line-height:1.3; }
.ticket-top .ticket-id-top { font-size:12px; color:rgba(255,255,255,0.7); margin-top:4px; letter-spacing:1px; }

/* Body */
.ticket-body { display:flex; padding:24px 32px; gap:24px; }
.ticket-info { flex:1; }
.info-grid { display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:16px; }
.info-item {}
.info-label { font-size:10px; letter-spacing:2px; text-transform:uppercase; color:#9ca3af; margin-bottom:4px; }
.info-value { font-size:14px; font-weight:600; color:#1e1b4b; }
.info-value.highlight { color:#4f46e5; font-size:18px; }

/* Divider dashed */
.ticket-divider {
    border:none; border-top:2px dashed #e5e7eb;
    margin:16px 0;
}

/* QR section */
.ticket-qr {
    display:flex; flex-direction:column; align-items:center; gap:8px;
    padding-left:24px;
    border-left:2px dashed #e5e7eb;
    flex-shrink:0;
}
.ticket-qr img { width:140px; height:140px; border-radius:10px; border:1px solid #e5e7eb; }
.qr-hint { font-size:10px; color:#9ca3af; text-align:center; letter-spacing:1px; }

/* Footer */
.ticket-footer {
    background:#f9fafb;
    border-top:1px solid #f1f5f9;
    padding:14px 32px;
    display:flex; align-items:center; justify-content:space-between;
}
.ticket-footer .ticket-id { font-size:13px; font-weight:700; color:#6b7280; letter-spacing:2px; font-family:monospace; }
.pay-badge { padding:4px 14px; border-radius:20px; font-size:11px; font-weight:700; }
.pay-badge.paid    { background:#d1fae5; color:#065f46; }
.pay-badge.pending { background:#fef3c7; color:#92400e; }
.pay-badge.free    { background:#ede9fe; color:#4c1d95; }

/* College watermark */
.ticket-watermark {
    text-align:center; padding:8px;
    font-size:11px; color:#9ca3af; letter-spacing:1px;
    border-top:1px solid #f1f5f9;
}

@media print {
    body { background:white !important; }
    .ticket-actions, .topbar { display:none !important; }
    .ticket-page { padding:0; }
    .ticket { box-shadow:none; border:1px solid #ddd; max-width:100%; }
    * { -webkit-print-color-adjust:exact !important; print-color-adjust:exact !important; }
}
</style>
</head>
<body>

<div class="topbar">
  <div class="topbar-left">
    <a href="my_registrations.php" class="back-btn">&#8592; Back</a>
    Event Ticket
  </div>
  <span class="topbar-right">👤 <?php echo htmlspecialchars($_SESSION["username"]); ?></span>
</div>

<div class="ticket-page">

  <div class="ticket-actions">
    <a href="my_registrations.php" class="btn-back-ticket">← My Registrations</a>
    <button class="btn-print" onclick="window.print()">🖨️ Print / Save PDF</button>
  </div>

  <div class="ticket">

    <!-- Top -->
    <div class="ticket-top">
      <div>
        <div class="event-title"><?php echo htmlspecialchars($t['event_name']); ?></div>
        <div class="ticket-id-top"><?php echo $ticket_id; ?></div>
      </div>
      <?php if($t['category']): ?>
      <span style="background:rgba(255,255,255,0.2);padding:6px 14px;border-radius:20px;font-size:12px;color:#fff;font-weight:600;">
        <?php echo htmlspecialchars($t['category']); ?>
      </span>
      <?php endif; ?>
    </div>

    <!-- Body -->
    <div class="ticket-body">
      <div class="ticket-info">

        <div class="info-grid">
          <div class="info-item">
            <div class="info-label">Student Name</div>
            <div class="info-value"><?php echo htmlspecialchars($t['username']); ?></div>
          </div>
          <div class="info-item">
            <div class="info-label">Ticket ID</div>
            <div class="info-value" style="color:#4f46e5;font-family:monospace;"><?php echo $ticket_id; ?></div>
          </div>
          <div class="info-item">
            <div class="info-label">Date</div>
            <div class="info-value"><?php echo date('d M Y', strtotime($t['event_date'])); ?></div>
          </div>
          <div class="info-item">
            <div class="info-label">Time</div>
            <div class="info-value"><?php echo date('h:i A', strtotime($t['event_time'])); ?></div>
          </div>
          <div class="info-item">
            <div class="info-label">Venue</div>
            <div class="info-value"><?php echo htmlspecialchars($t['venue']); ?></div>
          </div>
          <div class="info-item">
            <div class="info-label">Coordinator</div>
            <div class="info-value"><?php echo htmlspecialchars($t['coordinator'] ?? 'TBA'); ?></div>
          </div>
        </div>

        <hr class="ticket-divider">

        <div style="display:flex;align-items:center;justify-content:space-between;">
          <div class="info-item">
            <div class="info-label">Registration Fee</div>
            <div class="info-value highlight"><?php echo $t['fee'] > 0 ? '₹'.$t['fee'] : 'FREE'; ?></div>
          </div>
          <div class="info-item" style="text-align:right;">
            <div class="info-label">Payment Status</div>
            <?php
            $ps  = strtolower($t['pay_status']);
            $cls = $ps==='paid' ? 'paid' : ($t['fee']==0 ? 'free' : 'pending');
            ?>
            <span class="pay-badge <?php echo $cls; ?>" style="font-size:13px;padding:5px 16px;">
              <?php echo $t['fee']==0 ? 'FREE' : ucfirst($t['pay_status']); ?>
            </span>
          </div>
        </div>

      </div>

      <!-- QR Code -->
      <div class="ticket-qr">
        <img src="<?php echo $qr_url; ?>" alt="QR Code" onerror="this.src='https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=<?php echo urlencode($ticket_id); ?>'">
        <div class="qr-hint">SCAN TO VERIFY</div>
      </div>

    </div>

    <!-- Footer -->
    <div class="ticket-footer">
      <div class="ticket-id"><?php echo $ticket_id; ?></div>
      <div style="font-size:12px;color:#9ca3af;">Generated: <?php echo date('d M Y, h:i A'); ?></div>
    </div>

    <div class="ticket-watermark">
      COLLEGE EVENT MANAGEMENT SYSTEM — <?php echo date('Y'); ?>
    </div>

  </div>

</div>

</body>
</html>