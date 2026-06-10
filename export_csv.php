<?php
session_start();
include "config.php";
if(!isset($_SESSION["role"]) || $_SESSION["role"]!="admin"){ header("Location: login.php"); exit(); }

$event_id = isset($_GET["event_id"]) ? (int)$_GET["event_id"] : 0;
$where    = ($event_id > 0) ? "WHERE r.event_id=$event_id" : "";

$filename = ($event_id > 0) ? "registrations_event_$event_id.csv" : "all_registrations.csv";

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

$out = fopen('php://output', 'w');

// BOM — Excel-ல் UTF-8 சரியா தெரிய
fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));

fputcsv($out, ['#','Student','Event','Date','Time','Venue','Fee (Rs)','Status']);

$sql = "SELECT u.username, e.event_name, e.event_date, e.event_time, e.venue, e.fee, r.pay_status
        FROM registrations r
        JOIN users u ON u.id = r.user_id
        JOIN events e ON e.id = r.event_id
        $where
        ORDER BY e.event_date ASC, u.username ASC";

$res = mysqli_query($conn, $sql);
$i   = 1;
while($row = mysqli_fetch_assoc($res)){
  fputcsv($out, [
    $i++,
    $row['username'],
    $row['event_name'],
    date('d M Y', strtotime($row['event_date'])),
    substr($row['event_time'], 0, 5),
    $row['venue'],
    $row['fee'],
    $row['pay_status']
  ]);
}
fclose($out);
exit();
?>