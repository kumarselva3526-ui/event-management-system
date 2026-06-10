<?php
session_start();
include "config.php";
if(!isset($_SESSION["role"]) || $_SESSION["role"]!="student"){ header("Location: login.php"); exit(); }

$rid     = isset($_GET["rid"]) ? (int)$_GET["rid"] : 0;
$user    = $_SESSION["username"];
$uQ      = mysqli_query($conn,"SELECT id FROM users WHERE username='$user' LIMIT 1");
$u       = mysqli_fetch_assoc($uQ);
$user_id = (int)$u["id"];

// Fetch registration + event details
$rQ = mysqli_query($conn,"
  SELECT r.id AS rid, r.pay_status, e.event_name, e.event_date, e.event_time, e.venue, e.fee
  FROM registrations r
  JOIN events e ON e.id = r.event_id
  WHERE r.id=$rid AND r.user_id=$user_id
  LIMIT 1
");
if(!$rQ || mysqli_num_rows($rQ)==0){ header("Location: my_registrations.php"); exit(); }
$reg = mysqli_fetch_assoc($rQ);

// Already paid
if(strtolower($reg["pay_status"])=="paid"){ header("Location: my_registrations.php"); exit(); }

$success = ""; $error = "";

if(isset($_POST["submit_payment"])){
  $utr = trim(mysqli_real_escape_string($conn, $_POST["utr_number"]));
  $method = mysqli_real_escape_string($conn, $_POST["pay_method"]);

  if(empty($utr)){
    $error = "Please enter your Transaction ID / UTR Number!";
  } else {
    // Update pay_status to Paid and store UTR in pay_status field as note
    mysqli_query($conn,"UPDATE registrations SET pay_status='Paid' WHERE id=$rid AND user_id=$user_id");
    $success = "Payment submitted successfully! Transaction ID: $utr";
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<link rel="stylesheet" href="style.css">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pay Now</title>

</head>
<body>

<div class="topbar">
  <div class="topbar-left">
    <a href="my_registrations.php" class="back-btn">&#8592; Back</a>
    Payment
  </div>
  <span class="topbar-right">👤 <?php echo htmlspecialchars($_SESSION["username"]); ?></span>
</div>

<div class="page">

<?php if($success): ?>
  <!-- Success State -->
  <div class="success-card">
    <div class="success-icon">🎉</div>
    <h2>Payment Submitted!</h2>
    <p>Your payment has been recorded.<br>
       <strong>Transaction ID:</strong> <?php echo htmlspecialchars(explode(": ",$success)[1] ?? ""); ?></p>
    <a href="my_registrations.php" class="btn-back">View My Registrations →</a>
  </div>
  <div id="toast" style="position:fixed;bottom:24px;right:24px;background:#1e1b4b;color:#fff;padding:16px 20px;border-radius:14px;box-shadow:0 8px 32px rgba(0,0,0,0.2);z-index:9999;display:flex;align-items:center;gap:12px;max-width:320px;animation:slideIn 0.4s ease;">
    <span style="font-size:28px;">💳</span>
    <div>
      <div style="font-size:13px;font-weight:700;margin-bottom:3px;">Payment Successful!</div>
      <div style="font-size:11px;opacity:0.8;"><?php echo htmlspecialchars($reg['event_name']); ?> — ₹<?php echo $reg['fee']; ?></div>
      <a href="ticket.php?rid=<?php echo $rid; ?>" style="display:inline-block;margin-top:6px;background:#10b981;color:#fff;padding:4px 12px;border-radius:6px;font-size:11px;text-decoration:none;">🎫 View Ticket</a>
    </div>
    <span onclick="document.getElementById('toast').remove()" style="cursor:pointer;opacity:0.6;font-size:18px;margin-left:auto;">✕</span>
  </div>
  <style>
  @keyframes slideIn{from{transform:translateX(100px);opacity:0;}to{transform:translateX(0);opacity:1;}}
  </style>
  <script>
  setTimeout(function(){ var t=document.getElementById('toast'); if(t) t.remove(); }, 6000);
  </script>

<?php else: ?>

  <?php if($error): ?>
  <div class="alert error">⚠️ <?php echo htmlspecialchars($error); ?></div>
  <?php endif; ?>

  <!-- Step Indicator -->
  <div class="steps">
    <div class="step done">
      <div class="step-circle">✓</div>
      <div class="step-label">Registered</div>
    </div>
    <div class="step active">
      <div class="step-circle">2</div>
      <div class="step-label">Pay</div>
    </div>
    <div class="step inactive">
      <div class="step-circle">3</div>
      <div class="step-label">Confirmed</div>
    </div>
  </div>

  <!-- Event Summary -->
  <div class="summary-card">
    <h3>📋 Payment Summary</h3>
    <div class="summary-row">
      <span class="lbl">Event</span>
      <span class="val"><?php echo htmlspecialchars($reg["event_name"]); ?></span>
    </div>
    <div class="summary-row">
      <span class="lbl">Date</span>
      <span class="val"><?php echo date('d M Y', strtotime($reg["event_date"])); ?></span>
    </div>
    <div class="summary-row">
      <span class="lbl">Venue</span>
      <span class="val"><?php echo htmlspecialchars($reg["venue"]); ?></span>
    </div>
    <div class="summary-row">
      <span class="lbl">Amount to Pay</span>
      <span class="fee-big">₹<?php echo $reg["fee"]; ?></span>
    </div>
  </div>

  <!-- UPI Details -->
  <div class="upi-box">
    <div class="upi-label">Pay via UPI</div>
    <div class="upi-id">college@upi</div>
    <div class="upi-hint">Open any UPI app → Pay → Enter amount ₹<?php echo $reg["fee"]; ?></div>
  </div>

  <!-- Form -->
  <div class="form-card">
    <h3>📝 Enter Payment Details</h3>
    <form method="post">
      <div class="form-group">
        <label>Payment Method</label>
        <select name="pay_method">
          <option value="UPI">UPI (GPay / PhonePe / Paytm)</option>
          <option value="Cash">Cash at Counter</option>
          <option value="NetBanking">Net Banking</option>
        </select>
      </div>
      <div class="form-group">
        <label>Transaction ID / UTR Number</label>
        <input type="text" name="utr_number"
               placeholder="e.g. 123456789012" required
               autocomplete="off">
        <span class="form-hint">Find this in your UPI app after payment</span>
      </div>
      <button type="submit" name="submit_payment" class="btn-submit">
        ✅ Confirm Payment — ₹<?php echo $reg["fee"]; ?>
      </button>
    </form>
  </div>

<?php endif; ?>
</div>
</body>
</html>