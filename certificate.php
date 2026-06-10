<?php
session_start();
include "config.php";
if(!isset($_SESSION["role"]) || $_SESSION["role"]!="student"){ header("Location: login.php"); exit(); }

$rid     = isset($_GET["rid"]) ? (int)$_GET["rid"] : 0;
$uQ      = mysqli_query($conn,"SELECT id FROM users WHERE username='".$_SESSION["username"]."' LIMIT 1");
$user_id = (int)mysqli_fetch_assoc($uQ)["id"];

$stmt = mysqli_query($conn,"
    SELECT r.id AS rid, r.pay_status, e.event_name, e.event_date,
           e.venue, e.coordinator, e.category, u.username
    FROM registrations r
    JOIN events e ON e.id = r.event_id
    JOIN users  u ON u.id = r.user_id
    WHERE r.id=$rid AND r.user_id=$user_id
    LIMIT 1
");
if(!$stmt || mysqli_num_rows($stmt)==0){ header("Location: my_registrations.php"); exit(); }
$c = mysqli_fetch_assoc($stmt);

$cert_no  = "CERT-" . date('Y') . "-" . str_pad($rid, 5, '0', STR_PAD_LEFT);
$issued   = date('d F Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Certificate — <?php echo htmlspecialchars($c['username']); ?></title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Cinzel:wght@400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
<style>
*{ margin:0; padding:0; box-sizing:border-box; }
body {
    background:#f1f5f9;
    min-height:100vh;
    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:flex-start;
    padding:80px 20px 40px;
    font-family:'Inter',sans-serif;
}

/* Topbar */
.topbar{position:fixed;top:0;left:0;right:0;z-index:100;height:56px;background:linear-gradient(135deg,#4f46e5,#9333ea);color:#fff;display:flex;align-items:center;justify-content:space-between;padding:0 28px;font-size:16px;font-weight:700;box-shadow:0 2px 12px rgba(79,70,229,0.3);}
.topbar-left{display:flex;align-items:center;gap:14px;}
.back-btn{display:inline-flex;align-items:center;padding:6px 14px;background:rgba(255,255,255,0.15);border:1px solid rgba(255,255,255,0.25);border-radius:8px;color:#fff;text-decoration:none;font-size:13px;font-weight:500;}
.topbar-right{font-size:13px;font-weight:500;background:rgba(255,255,255,0.15);padding:5px 14px;border-radius:20px;}

/* Action buttons */
.cert-actions { display:flex; gap:12px; margin-bottom:24px; flex-wrap:wrap; justify-content:center; }
.btn-download {
    padding:11px 28px;
    background:linear-gradient(135deg,#4f46e5,#9333ea);
    color:#fff; border:none; border-radius:10px;
    font-size:13px; font-weight:600; cursor:pointer;
    font-family:inherit;
    box-shadow:0 4px 12px rgba(79,70,229,0.3);
    transition:all 0.2s;
}
.btn-download:hover { transform:translateY(-2px); }
.btn-back-cert {
    padding:11px 20px;
    background:#fff; color:#6b7280;
    border:1.5px solid #e5e7eb; border-radius:10px;
    font-size:13px; text-decoration:none;
    transition:all 0.2s;
}

/* ── CERTIFICATE ── */
.certificate {
    width:900px; max-width:100%;
    background:#FDFAF5;
    border:2px solid #C8A96E;
    border-radius:4px;
    padding:10px;
    box-shadow:0 20px 60px rgba(0,0,0,0.15);
}
.cert-inner {
    border:1px solid #C8A96E;
    padding:48px 40px;
    min-height:580px;
    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:space-between;
    position:relative;
    background:
        radial-gradient(ellipse at top left, rgba(200,169,110,0.08), transparent 50%),
        radial-gradient(ellipse at bottom right, rgba(200,169,110,0.08), transparent 50%),
        #FDFAF5;
    overflow:hidden;
}

/* Corner decorations */
.corner { position:absolute; width:48px; height:48px; border-color:#C8A96E; border-style:solid; }
.corner.tl { top:12px; left:12px; border-width:2px 0 0 2px; }
.corner.tr { top:12px; right:12px; border-width:2px 2px 0 0; }
.corner.bl { bottom:12px; left:12px; border-width:0 0 2px 2px; }
.corner.br { bottom:12px; right:12px; border-width:0 2px 2px 0; }

/* Top section */
.cert-top { text-align:center; width:100%; }
.cert-emblem { font-size:48px; margin-bottom:12px; }
.cert-college {
    font-family:'Cinzel', serif;
    font-size:20px; font-weight:700;
    color:#1a1208;
    letter-spacing:3px;
    text-transform:uppercase;
    margin-bottom:6px;
}
.cert-dept {
    font-size:12px; color:#8B6914;
    letter-spacing:4px; text-transform:uppercase;
}
.cert-divider {
    width:280px; height:2px; margin:16px auto;
    background:linear-gradient(90deg, transparent, #C8A96E, transparent);
}
.cert-of {
    font-family:'Cinzel', serif;
    font-size:13px; letter-spacing:6px;
    text-transform:uppercase; color:#8B6914;
    margin-bottom:6px;
}
.cert-title {
    font-family:'Playfair Display', serif;
    font-size:48px; font-weight:700;
    color:#1a1208; line-height:1;
    margin-bottom:4px;
}
.cert-subtitle {
    font-family:'Cinzel', serif;
    font-size:13px; letter-spacing:4px;
    color:#8B6914; text-transform:uppercase;
}

/* Middle */
.cert-middle { text-align:center; width:100%; padding:8px 0; }
.cert-presented {
    font-family:'Playfair Display', serif;
    font-style:italic; font-size:16px;
    color:#5a4a2a; margin-bottom:10px;
}
.cert-name {
    font-family:'Playfair Display', serif;
    font-size:46px; font-weight:700;
    color:#C8A96E;
    border-bottom:2px solid #C8A96E;
    display:inline-block;
    padding:0 24px 8px;
    margin-bottom:18px;
    min-width:360px;
    text-transform:capitalize;
}
.cert-body-text {
    font-size:14px; color:#4a3828;
    line-height:1.8; max-width:580px;
    margin:0 auto;
}
.cert-event {
    font-family:'Playfair Display', serif;
    font-size:20px; font-weight:700;
    color:#1a1208; display:block;
    margin:4px 0;
}
.cert-date {
    font-weight:600; color:#C8A96E;
}
.cert-venue { color:#8B6914; }

/* Footer */
.cert-footer {
    display:flex;
    justify-content:space-between;
    align-items:flex-end;
    width:100%;
    margin-top:8px;
    flex-wrap:wrap;
    gap:10px;
}
.cert-sign { text-align:center; flex:1; min-width:100px; }
.sign-line { width:120px; height:1px; background:#1a1208; margin:0 auto 6px; }
.sign-name  { font-size:12px; font-weight:600; color:#1a1208; }
.sign-title { font-size:9px; color:#8B6914; letter-spacing:0.5px; text-transform:uppercase; margin-top:2px; }

.cert-no-box { text-align:center; flex:1; min-width:80px; }
.cert-no-label { font-size:8px; letter-spacing:1px; text-transform:uppercase; color:#8B6914; }
.cert-no-val { font-size:11px; font-weight:700; color:#C8A96E; font-family:monospace; margin-top:3px; }
.cert-no-date { font-size:9px; color:#8B6914; margin-top:2px; }

@media print {
    @page { size: A4 landscape; margin: 5mm; }
    body { background:white !important; padding:0 !important; margin:0 !important; display:block !important; }
    .cert-actions, .topbar { display:none !important; }
    .certificate {
        box-shadow:none !important;
        width:100% !important;
        max-width:100% !important;
        page-break-inside:avoid !important;
        break-inside:avoid !important;
    }
    .cert-inner {
        min-height:auto !important;
        page-break-inside:avoid !important;
        break-inside:avoid !important;
    }
    * {
        -webkit-print-color-adjust:exact !important;
        print-color-adjust:exact !important;
    }
}
</style>
</head>
<body>

<div class="topbar">
  <div class="topbar-left">
    <a href="my_registrations.php" class="back-btn">&#8592; Back</a>
    Certificate
  </div>
  <span class="topbar-right">👤 <?php echo htmlspecialchars($_SESSION["username"]); ?></span>
</div>

<div class="cert-actions">
  <a href="my_registrations.php" class="btn-back-cert">← My Registrations</a>
  <button class="btn-download" onclick="window.print()">⬇️ Save as PDF</button>
</div>

<div class="certificate">
  <div class="cert-inner">
    <div class="corner tl"></div>
    <div class="corner tr"></div>
    <div class="corner bl"></div>
    <div class="corner br"></div>

    <!-- Top -->
    <div class="cert-top">
      <div class="cert-emblem">🎓</div>
      <div class="cert-college">ST.JOSEPH'S COLLEGE OF ARTS & SCIENCE (AUTONOMOUS)</div>
      <div class="cert-dept">Department of Events & Activities</div>
      <div class="cert-divider"></div>
      <div class="cert-of">Certificate</div>
      <div class="cert-title">of Participation</div>
    </div>

    <!-- Middle -->
    <div class="cert-middle">
      <div class="cert-presented">This is to certify that</div>
      <div class="cert-name"><?php echo htmlspecialchars($c['username']); ?></div>
      <div class="cert-body-text">
        has successfully participated in the
        <span class="cert-event"><?php echo htmlspecialchars($c['event_name']); ?></span>
        held on
        <span class="cert-date"><?php echo date('d F Y', strtotime($c['event_date'])); ?></span>
        at <span class="cert-venue"><?php echo htmlspecialchars($c['venue']); ?></span>
        <?php if($c['coordinator']): ?>
        <br>organized under the guidance of <strong><?php echo htmlspecialchars($c['coordinator']); ?></strong>
        <?php endif; ?>
      </div>
    </div>

    <!-- Footer -->
    <div class="cert-footer">

      <!-- Coordinator Signature -->
      <div class="cert-sign">
        <?php
        $sign_coord = "uploads/sign_coordinator.png";
        if(file_exists($sign_coord)):
        ?>
        <img src="<?php echo $sign_coord; ?>"
             style="height:80px;max-width:200px;object-fit:contain;margin-bottom:4px;display:block;margin-left:auto;margin-right:auto;">
        <?php else: ?>
        <div style="height:56px;display:flex;align-items:flex-end;justify-content:center;padding-bottom:4px;">
          <span style="font-family:'Brush Script MT',cursive;font-size:28px;color:#1a1208;opacity:0.7;">
            <?php echo htmlspecialchars($c['coordinator'] ?? 'Coordinator'); ?>
          </span>
        </div>
        <?php endif; ?>
        <div class="sign-line"></div>
        <div class="sign-name"><?php echo htmlspecialchars($c['coordinator'] ?? 'Coordinator'); ?></div>
        <div class="sign-title">Event Coordinator</div>
      </div>

      <!-- Certificate Number -->
      <div class="cert-no-box">
        <div class="cert-no-label">Certificate No.</div>
        <div class="cert-no-val"><?php echo $cert_no; ?></div>
        <div class="cert-no-date">Issued: <?php echo $issued; ?></div>
      </div>

      <!-- Principal Signature -->
      <div class="cert-sign">
        <?php
        $sign_principal = "uploads/sign_principal.png";
        if(file_exists($sign_principal)):
        ?>
        <img src="<?php echo $sign_principal; ?>"
             style="height:80px;max-width:200px;object-fit:contain;margin-bottom:4px;display:block;margin-left:auto;margin-right:auto;">
        <?php else: ?>
        <div style="height:56px;display:flex;align-items:flex-end;justify-content:center;padding-bottom:4px;">
          <span style="font-family:'Brush Script MT',cursive;font-size:28px;color:#1a1208;opacity:0.7;">
            Principal
          </span>
        </div>
        <?php endif; ?>
        <div class="sign-line"></div>
        <div class="sign-name">Principal</div>
        <div class="sign-title">College Authority</div>
      </div>

    </div>

  </div>
</div>

</body>
<script>
// Laptop-ல் certificate padding fix
document.querySelector('.certificate').style.margin = '0 auto';
</script>
</html>