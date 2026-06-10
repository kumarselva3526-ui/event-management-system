<?php
include "config.php";

$tid = isset($_GET["tid"]) ? trim($_GET["tid"]) : "";

$ticket = null;
$valid  = false;

if($tid){
    // Extract rid from ticket id TKT-2026-00011 → 11
    $parts = explode("-", $tid);
    $rid   = (int)end($parts);

    if($rid > 0){
        $stmt = mysqli_query($conn,"
            SELECT r.id AS rid, r.pay_status, e.event_name, e.event_date,
                   e.event_time, e.venue, e.fee, e.coordinator,
                   u.username
            FROM registrations r
            JOIN events e ON e.id = r.event_id
            JOIN users  u ON u.id = r.user_id
            WHERE r.id = $rid
            LIMIT 1
        ");
        if($stmt && mysqli_num_rows($stmt) > 0){
            $ticket = mysqli_fetch_assoc($stmt);
            $valid  = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ticket Verification</title>
<link rel="stylesheet" href="style.css">
<style>
body { background:#f1f5f9; min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px; }

.verify-card {
    background:#fff;
    border-radius:20px;
    width:100%; max-width:440px;
    overflow:hidden;
    box-shadow:0 8px 40px rgba(0,0,0,0.12);
}

/* Valid header */
.verify-header-valid {
    background:linear-gradient(135deg,#10b981,#059669);
    padding:32px 24px;
    text-align:center;
    color:#fff;
}
.verify-header-invalid {
    background:linear-gradient(135deg,#ef4444,#dc2626);
    padding:32px 24px;
    text-align:center;
    color:#fff;
}
.verify-icon { font-size:56px; margin-bottom:12px; }
.verify-status { font-size:22px; font-weight:700; margin-bottom:4px; }
.verify-tid { font-size:13px; opacity:0.85; letter-spacing:2px; font-family:monospace; }

/* Details */
.verify-body { padding:24px; }
.detail-row {
    display:flex; justify-content:space-between; align-items:center;
    padding:12px 0;
    border-bottom:1px solid #f1f5f9;
    font-size:14px;
}
.detail-row:last-child { border-bottom:none; }
.detail-label { color:#6b7280; font-size:12px; font-weight:500; }
.detail-value { font-weight:600; color:#1e1b4b; text-align:right; max-width:220px; }
.detail-value.green  { color:#10b981; }
.detail-value.yellow { color:#f59e0b; }
.detail-value.purple { color:#4f46e5; }

/* Pay status badge */
.status-badge { display:inline-block; padding:4px 14px; border-radius:20px; font-size:12px; font-weight:700; }
.status-badge.paid    { background:#d1fae5; color:#065f46; }
.status-badge.pending { background:#fef3c7; color:#92400e; }
.status-badge.free    { background:#ede9fe; color:#4c1d95; }

/* Footer */
.verify-footer {
    background:#f9fafb;
    border-top:1px solid #f1f5f9;
    padding:14px 24px;
    text-align:center;
    font-size:11px;
    color:#9ca3af;
    letter-spacing:1px;
}

/* Invalid state */
.verify-invalid-body { padding:32px 24px; text-align:center; color:#6b7280; }
.verify-invalid-body p { font-size:14px; margin-bottom:16px; }

/* Scan animation */
.scan-line {
    height:2px;
    background:linear-gradient(90deg,transparent,#10b981,transparent);
    animation:scan 2s ease-in-out infinite;
    margin-bottom:16px;
}
@keyframes scan {
    0%   { opacity:0; transform:translateY(0); }
    50%  { opacity:1; }
    100% { opacity:0; transform:translateY(4px); }
}
</style>
</head>
<body>

<?php if($valid && $ticket): ?>

<?php
$ps  = strtolower($ticket['pay_status']);
$cls = $ps==='paid' ? 'paid' : ($ticket['fee']==0 ? 'free' : 'pending');
$tid_display = "TKT-" . date('Y', strtotime($ticket['event_date'])) . "-" . str_pad($ticket['rid'], 5, '0', STR_PAD_LEFT);
?>

<div class="verify-card">
    <div class="verify-header-valid">
        <div class="scan-line"></div>
        <div class="verify-icon">✅</div>
        <div class="verify-status">Valid Ticket</div>
        <div class="verify-tid"><?php echo htmlspecialchars($tid_display); ?></div>
    </div>

    <div class="verify-body">
        <div class="detail-row">
            <span class="detail-label">👤 Student</span>
            <span class="detail-value"><?php echo htmlspecialchars($ticket['username']); ?></span>
        </div>
        <div class="detail-row">
            <span class="detail-label">🎓 Event</span>
            <span class="detail-value"><?php echo htmlspecialchars($ticket['event_name']); ?></span>
        </div>
        <div class="detail-row">
            <span class="detail-label">📅 Date</span>
            <span class="detail-value"><?php echo date('d M Y', strtotime($ticket['event_date'])); ?></span>
        </div>
        <div class="detail-row">
            <span class="detail-label">🕐 Time</span>
            <span class="detail-value"><?php echo date('h:i A', strtotime($ticket['event_time'])); ?></span>
        </div>
        <div class="detail-row">
            <span class="detail-label">📍 Venue</span>
            <span class="detail-value"><?php echo htmlspecialchars($ticket['venue']); ?></span>
        </div>
        <?php if($ticket['coordinator']): ?>
        <div class="detail-row">
            <span class="detail-label">👨‍💼 Coordinator</span>
            <span class="detail-value"><?php echo htmlspecialchars($ticket['coordinator']); ?></span>
        </div>
        <?php endif; ?>
        <div class="detail-row">
            <span class="detail-label">💰 Fee</span>
            <span class="detail-value <?php echo $ticket['fee']>0 ? 'purple' : 'green'; ?>">
                <?php echo $ticket['fee'] > 0 ? '₹'.$ticket['fee'] : 'FREE'; ?>
            </span>
        </div>
        <div class="detail-row">
            <span class="detail-label">💳 Payment</span>
            <span class="status-badge <?php echo $cls; ?>">
                <?php echo $ticket['fee']==0 ? 'FREE' : ucfirst($ticket['pay_status']); ?>
            </span>
        </div>
    </div>

    <div class="verify-footer">
        COLLEGE EVENT MANAGEMENT SYSTEM — VERIFIED ✓
    </div>
</div>

<?php elseif($tid && !$valid): ?>

<div class="verify-card">
    <div class="verify-header-invalid">
        <div class="verify-icon">❌</div>
        <div class="verify-status">Invalid Ticket</div>
        <div class="verify-tid"><?php echo htmlspecialchars($tid); ?></div>
    </div>
    <div class="verify-invalid-body">
        <p>This ticket is not valid or does not exist.</p>
        <p style="font-size:12px;color:#9ca3af;">Please contact the event coordinator.</p>
    </div>
    <div class="verify-footer">COLLEGE EVENT MANAGEMENT SYSTEM</div>
</div>

<?php else: ?>

<div class="verify-card">
    <div class="verify-header-invalid" style="background:linear-gradient(135deg,#6b7280,#4b5563);">
        <div class="verify-icon">🎫</div>
        <div class="verify-status">Ticket Verifier</div>
        <div class="verify-tid">Scan QR code to verify</div>
    </div>
    <div class="verify-invalid-body">
        <p>No ticket ID provided.</p>
        <p style="font-size:12px;color:#9ca3af;">Scan the QR code on your ticket to verify.</p>
    </div>
    <div class="verify-footer">COLLEGE EVENT MANAGEMENT SYSTEM</div>
</div>

<?php endif; ?>

</body>
</html>