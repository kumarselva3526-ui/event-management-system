<?php
session_start();
include "config.php";
if(!isset($_SESSION["role"])){ http_response_code(403); exit(); }

header('Content-Type: application/json');

$res = mysqli_query($conn,"
    SELECT e.id, e.max_seats, COUNT(r.id) AS registered
    FROM events e
    LEFT JOIN registrations r ON r.event_id = e.id
    GROUP BY e.id
");

$data = [];
while($row = mysqli_fetch_assoc($res)){
    $rem = (int)$row["max_seats"] - (int)$row["registered"];
    $pct = $row["max_seats"] > 0 ? min(100, round(($row["registered"]/$row["max_seats"])*100)) : 100;
    $cls = $rem <= 0 ? "full" : ($rem <= 3 ? "low" : "ok");
    $txt = $rem <= 0 ? "Seats Full!" : ($rem <= 3 ? "Only $rem left!" : "$rem / {$row['max_seats']}");
    $data[$row["id"]] = [
        "rem"  => $rem,
        "pct"  => $pct,
        "cls"  => $cls,
        "txt"  => $txt,
    ];
}
echo json_encode($data);