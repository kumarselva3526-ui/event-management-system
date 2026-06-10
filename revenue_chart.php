<?php
session_start();
include "config.php";
if(!isset($_SESSION["role"]) || $_SESSION["role"]!="admin"){ header("Location: login.php"); exit(); }

// Revenue per event
$evQ = mysqli_query($conn,"
    SELECT e.event_name, e.fee,
           COUNT(r.id) AS total_reg,
           SUM(CASE WHEN r.pay_status='Paid' AND e.fee>0 THEN e.fee ELSE 0 END) AS collected,
           SUM(CASE WHEN r.pay_status='Pending' AND e.fee>0 THEN e.fee ELSE 0 END) AS pending,
           COUNT(CASE WHEN r.pay_status='Paid' THEN 1 END) AS paid_count,
           COUNT(CASE WHEN r.pay_status='Pending' THEN 1 END) AS pending_count
    FROM events e
    LEFT JOIN registrations r ON r.event_id = e.id
    GROUP BY e.id
    ORDER BY collected DESC
");

$events = []; $total_collected = 0; $total_pending = 0; $total_reg = 0;
while($row = mysqli_fetch_assoc($evQ)){
    $events[] = $row;
    $total_collected += $row['collected'];
    $total_pending   += $row['pending'];
    $total_reg       += $row['total_reg'];
}
$max_revenue = max(array_column($events, 'collected') ?: [1]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Revenue Report</title>
<link rel="stylesheet" href="style.css">
<style>
.chart-card { background:#fff; border-radius:16px; padding:24px; box-shadow:0 2px 12px rgba(0,0,0,0.06); margin-bottom:24px; }
.chart-title { font-size:16px; font-weight:700; color:#1e1b4b; margin-bottom:20px; display:flex; align-items:center; gap:8px; }
.bar-chart { display:flex; flex-direction:column; gap:14px; }
.bar-row { display:flex; align-items:center; gap:12px; }
.bar-label { width:140px; font-size:12px; font-weight:600; color:#374151; flex-shrink:0; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.bar-outer { flex:1; background:#f1f5f9; border-radius:20px; height:28px; overflow:hidden; position:relative; }
.bar-fill { height:100%; border-radius:20px; display:flex; align-items:center; padding-left:10px; font-size:11px; font-weight:700; color:#fff; transition:width 1s ease; min-width:40px; }
.bar-fill.collected { background:linear-gradient(90deg,#4f46e5,#9333ea); }
.bar-fill.pending   { background:linear-gradient(90deg,#f59e0b,#fbbf24); }
.bar-fill.free      { background:linear-gradient(90deg,#10b981,#34d399); }
.bar-val { width:70px; font-size:12px; font-weight:600; color:#374151; text-align:right; flex-shrink:0; }

/* Pie-like summary */
.summary-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); gap:16px; margin-bottom:24px; }
.summary-box { background:#fff; border-radius:14px; padding:20px; box-shadow:0 2px 12px rgba(0,0,0,0.06); text-align:center; }
.summary-box .amount { font-size:28px; font-weight:800; margin-bottom:4px; }
.summary-box .slabel { font-size:12px; color:#6b7280; }

/* Table */
.rev-table { width:100%; border-collapse:collapse; font-size:13px; }
.rev-table th { background:#f9fafb; padding:10px 14px; color:#6b7280; font-size:11px; text-transform:uppercase; letter-spacing:0.5px; text-align:left; }
.rev-table td { padding:12px 14px; border-bottom:1px solid #f1f5f9; color:#374151; }
.rev-table tr:last-child td { border:none; }
.rev-table tr:hover td { background:#f9fafb; }
.amt-collected { color:#4f46e5; font-weight:700; }
.amt-pending   { color:#f59e0b; font-weight:700; }
.amt-free      { color:#10b981; font-weight:600; }
</style>
</head>
<body>

<div class="topbar">
  <div class="topbar-left">
    <a href="admin_dashboard.php" class="back-btn">&#8592; Back</a>
    Revenue Report
  </div>
  <span class="topbar-right">👤 Admin Panel</span>
</div>

<div class="page">

  <div class="page-header">
    <div>
      <h1>📊 Revenue Report</h1>
      <p>Event-wise collection & payment summary</p>
    </div>
  </div>

  <!-- Summary Cards -->
  <div class="summary-grid">
    <div class="summary-box">
      <div class="amount" style="color:#4f46e5;">₹<?php echo number_format($total_collected); ?></div>
      <div class="slabel">Total Collected</div>
    </div>
    <div class="summary-box">
      <div class="amount" style="color:#f59e0b;">₹<?php echo number_format($total_pending); ?></div>
      <div class="slabel">Pending Amount</div>
    </div>
    <div class="summary-box">
      <div class="amount" style="color:#10b981;"><?php echo $total_reg; ?></div>
      <div class="slabel">Total Registrations</div>
    </div>
    <div class="summary-box">
      <div class="amount" style="color:#9333ea;"><?php echo count($events); ?></div>
      <div class="slabel">Total Events</div>
    </div>
  </div>

  <!-- Bar Chart -->
  <div class="chart-card">
    <div class="chart-title">📊 Revenue per Event</div>
    <div class="bar-chart">
    <?php foreach($events as $ev):
      $pct = $max_revenue > 0 ? round(($ev['collected']/$max_revenue)*100) : 0;
      $cls = $ev['fee'] == 0 ? 'free' : ($ev['collected'] > 0 ? 'collected' : 'pending');
      $display = $ev['fee'] == 0 ? 'Free' : ($ev['collected'] > 0 ? '₹'.$ev['collected'] : 'Pending');
    ?>
    <div class="bar-row">
      <div class="bar-label" title="<?php echo htmlspecialchars($ev['event_name']); ?>">
        <?php echo htmlspecialchars($ev['event_name']); ?>
      </div>
      <div class="bar-outer">
        <div class="bar-fill <?php echo $cls; ?>" style="width:<?php echo max($pct,8); ?>%;">
          <?php echo $pct > 20 ? $display : ''; ?>
        </div>
      </div>
      <div class="bar-val"><?php echo $display; ?></div>
    </div>
    <?php endforeach; ?>
    </div>
  </div>

  <!-- Detail Table -->
  <div class="chart-card">
    <div class="chart-title">📋 Event-wise Breakdown</div>
    <table class="rev-table">
      <thead>
        <tr>
          <th>#</th>
          <th>Event</th>
          <th>Fee</th>
          <th>Registrations</th>
          <th>Paid</th>
          <th>Pending</th>
          <th>Collected</th>
          <th>Pending Amt</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach($events as $i => $ev): ?>
      <tr>
        <td style="color:#9ca3af;"><?php echo $i+1; ?></td>
        <td style="font-weight:600;"><?php echo htmlspecialchars($ev['event_name']); ?></td>
        <td><?php echo $ev['fee'] > 0 ? '₹'.$ev['fee'] : '<span class="amt-free">Free</span>'; ?></td>
        <td><?php echo $ev['total_reg']; ?></td>
        <td><span style="background:#d1fae5;color:#065f46;padding:2px 8px;border-radius:10px;font-size:11px;"><?php echo $ev['paid_count']; ?></span></td>
        <td><span style="background:#fef3c7;color:#92400e;padding:2px 8px;border-radius:10px;font-size:11px;"><?php echo $ev['pending_count']; ?></span></td>
        <td class="amt-collected"><?php echo $ev['collected'] > 0 ? '₹'.$ev['collected'] : '—'; ?></td>
        <td class="amt-pending"><?php echo $ev['pending'] > 0 ? '₹'.$ev['pending'] : '—'; ?></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr style="background:#f9fafb;font-weight:700;">
          <td colspan="3" style="padding:12px 14px;color:#374151;">Total</td>
          <td style="padding:12px 14px;color:#374151;"><?php echo $total_reg; ?></td>
          <td colspan="2"></td>
          <td style="padding:12px 14px;" class="amt-collected">₹<?php echo number_format($total_collected); ?></td>
          <td style="padding:12px 14px;" class="amt-pending">₹<?php echo number_format($total_pending); ?></td>
        </tr>
      </tfoot>
    </table>
  </div>

</div>
</body>
</html>