<?php
session_start();
include "config.php";
if(!isset($_SESSION["role"]) || $_SESSION["role"]!="admin"){ header("Location: login.php"); exit(); }

if(isset($_POST["add"])){
  $name        = mysqli_real_escape_string($conn, $_POST["event_name"]);
  $date        = mysqli_real_escape_string($conn, $_POST["event_date"]);
  $time        = mysqli_real_escape_string($conn, $_POST["event_time"]);
  $venue       = mysqli_real_escape_string($conn, $_POST["venue"]);
  $seats       = (int)$_POST["max_seats"];
  $fee         = (int)$_POST["fee"];
  $coordinator = mysqli_real_escape_string($conn, $_POST["coordinator"]);
  $description = mysqli_real_escape_string($conn, $_POST["description"]);

  $img_name = $_FILES["event_image"]["name"];
  $tmp_name = $_FILES["event_image"]["tmp_name"];
  $ext      = strtolower(pathinfo($img_name, PATHINFO_EXTENSION));
  $allowed  = ["jpg","jpeg","png"];

  if(!in_array($ext,$allowed)){
    $error = "Only JPG/PNG allowed!";
  } else {
    $new_name = "event_" . time() . "." . $ext;
    $target   = "uploads/" . $new_name;
    if(!move_uploaded_file($tmp_name, $target)){
      $error = "Image upload failed!";
    } else {
      $sql = "INSERT INTO events (event_name,event_date,event_time,venue,max_seats,fee,coordinator,description,image_path)
              VALUES ('$name','$date','$time','$venue',$seats,$fee,'$coordinator','$description','$target')";
      if(mysqli_query($conn,$sql)){
        $success = "Event '$name' added successfully!";
      } else {
        $error = "Database error: " . mysqli_error($conn);
      }
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<link rel="stylesheet" href="style.css">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Event</title>

</head>
<body>

<!-- Topbar -->
<div class="topbar">
    <div class="topbar-left">
        <a href="admin_dashboard.php" class="back-btn">&#8592; Back</a>
        Add New Event
    </div>
    <span class="topbar-right">👤 Admin Panel</span>
</div>

<div class="page">

    <div class="page-title">
        <h1>➕ Add New Event</h1>
        <p>Fill in the details to create a new event</p>
    </div>
    <br>
    <?php if(!empty($success)): ?>
    <div class="alert success">✅ <?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    <?php if(!empty($error)): ?>
    <div class="alert error">⚠️ <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="form-card">
        <form method="post" enctype="multipart/form-data">

            <!-- Basic Info -->
            <div class="section-label">Event Details</div>
            <div class="grid-2">
                <div class="form-group full">
                    <label>Event Name</label>
                    <input type="text" name="event_name" placeholder="e.g. Tech Symposium 2026" required>
                </div>
                <div class="form-group">
                    <label>Date</label>
                    <input type="date" name="event_date" required>
                </div>
                <div class="form-group">
                    <label>Time</label>
                    <input type="time" name="event_time" required>
                </div>
            </div>

            <!-- Venue -->
            <div class="section-label">Venue</div>
            <div class="grid-2">
                <div class="form-group full">
                    <label>Select Venue</label>
                    <select name="venue_select" id="venue_select" required onchange="toggleOtherVenue()">
                        <option value="">-- Select Venue --</option>
                        <option value="Auditorium">Auditorium</option>
                        <option value="Main Seminar Hall">Main Seminar Hall</option>
                        <option value="Mini Seminar Hall">Mini Seminar Hall</option>
                        <option value="Conference Hall">Conference Hall</option>
                        <option value="Open Air Theatre">Open Air Theatre</option>
                        <option value="Main Ground">Main Ground</option>
                        <option value="Sports Ground">Sports Ground</option>
                        <option value="Indoor Stadium">Indoor Stadium</option>
                        <option value="Computer Lab - 1">Computer Lab - 1</option>
                        <option value="Computer Lab - 2">Computer Lab - 2</option>
                        <option value="Library Hall">Library Hall</option>
                        <option value="Block A - Classroom">Block A - Classroom</option>
                        <option value="Block B - Classroom">Block B - Classroom</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div class="form-group full" id="otherVenueBox" style="display:none;">
                    <label>Other Venue Name</label>
                    <input type="text" name="venue_other" id="venue_other" placeholder="Type venue name">
                </div>
                <input type="hidden" name="venue" id="venue_final">
            </div>

            <!-- Capacity & Fee -->
            <div class="section-label">Capacity & Fee</div>
            <div class="grid-2">
                <div class="form-group">
                    <label>Max Seats</label>
                    <input type="number" name="max_seats" placeholder="e.g. 200" min="1" required>
                </div>
                <div class="form-group">
                    <label>Fee (₹)</label>
                    <div class="fee-wrap">
                        <span class="prefix">₹</span>
                        <input type="number" name="fee" value="0" min="0" required>
                    </div>
                </div>
                <div class="form-group full">
                    <label>Coordinator</label>
                    <input type="text" name="coordinator" placeholder="Coordinator name" required>
                </div>
            </div>

            <!-- Description & Image -->
            <div class="section-label">Additional Info</div>
            <div class="grid-2">
                <div class="form-group full">
                    <label>Description</label>
                    <textarea name="description" placeholder="About the event, agenda, rules..." required></textarea>
                </div>
                <div class="form-group full">
                    <label>Event Image (JPG / PNG)</label>
                    <input type="file" name="event_image" accept="image/*" required>
                </div>
            </div>

            <!-- Actions -->
            <div class="form-actions">
                <a href="admin_dashboard.php" class="btn-cancel">Cancel</a>
                <button type="submit" name="add" class="btn-submit">✅ Create Event</button>
            </div>

        </form>
    </div>
</div>

<script>
function toggleOtherVenue(){
    const sel   = document.getElementById("venue_select").value;
    const box   = document.getElementById("otherVenueBox");
    const other = document.getElementById("venue_other");
    const final = document.getElementById("venue_final");
    if(sel === "Other"){
        box.style.display = "block";
        other.required = true;
        final.value = "";
    } else {
        box.style.display = "none";
        other.required = false;
        other.value = "";
        final.value = sel;
    }
}
document.addEventListener("DOMContentLoaded", () => {
    toggleOtherVenue();
    const form = document.querySelector("form");
    form.addEventListener("submit", () => {
        const sel   = document.getElementById("venue_select").value;
        const other = document.getElementById("venue_other").value.trim();
        const final = document.getElementById("venue_final");
        final.value = (sel === "Other") ? other : sel;
    });
});
</script>
</body>
</html>