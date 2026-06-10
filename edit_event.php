<?php
session_start();
include "config.php";
if(!isset($_SESSION["role"]) || $_SESSION["role"]!="admin"){ header("Location: login.php"); exit(); }

$id=(int)(isset($_GET["id"])?$_GET["id"]:0);
$eQ=mysqli_query($conn,"SELECT * FROM events WHERE id=$id LIMIT 1");
if(!$eQ || mysqli_num_rows($eQ)==0) die("Event not found");
$event=mysqli_fetch_assoc($eQ);

$success=""; $error="";

if(isset($_POST["update"])){
  $name=mysqli_real_escape_string($conn,$_POST["event_name"]);
  $date=mysqli_real_escape_string($conn,$_POST["event_date"]);
  $time=mysqli_real_escape_string($conn,$_POST["event_time"]);
  $venue=mysqli_real_escape_string($conn,$_POST["venue"]);
  $seats=(int)$_POST["max_seats"];
  $fee=(int)$_POST["fee"];
  $coordinator=mysqli_real_escape_string($conn,$_POST["coordinator"]);
  $description=mysqli_real_escape_string($conn,$_POST["description"]);

  $img_sql="";
  if(isset($_FILES["event_image"]) && $_FILES["event_image"]["name"]!=""){
    $img_name=$_FILES["event_image"]["name"];
    $tmp=$_FILES["event_image"]["tmp_name"];
    $ext=strtolower(pathinfo($img_name,PATHINFO_EXTENSION));
    if(in_array($ext,["jpg","jpeg","png"])){
      $new="event_".time().".".$ext;
      $target="uploads/".$new;
      if(move_uploaded_file($tmp,$target)) $img_sql=", image_path='$target'";
      else $error="Image upload failed!";
    } else { $error="Only JPG/PNG allowed!"; }
  }

  if(empty($error)){
    $sql="UPDATE events SET event_name='$name',event_date='$date',event_time='$time',venue='$venue',max_seats=$seats,fee=$fee,coordinator='$coordinator',description='$description' $img_sql WHERE id=$id";
    if(mysqli_query($conn,$sql)){
      header("Location: admin_view_events.php?msg=updated"); exit();
    } else { $error="Database error!"; }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<link rel="stylesheet" href="style.css">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Event</title>

</head>
<body>

<div class="topbar">
  <div class="topbar-left">
    <a href="admin_view_events.php" class="back-btn">&#8592; Back</a>
    Edit Event
  </div>
  <span class="topbar-right">👤 Admin Panel</span>
</div>

<div class="page">

  <div class="page-header">
    <h1>✏️ Edit Event</h1>
    <p>Update the details for: <strong><?php echo htmlspecialchars($event['event_name']); ?></strong></p>
  </div>

  <?php if($success): ?><div class="alert success">✅ <?php echo $success; ?></div><?php endif; ?>
  <?php if($error):   ?><div class="alert error">⚠️ <?php echo htmlspecialchars($error); ?></div><?php endif; ?>

  <div class="form-card">
    <form method="post" enctype="multipart/form-data">

      <div class="section-label">Event Details</div>
      <div class="grid-2">
        <div class="form-group full">
          <label>Event Name</label>
          <input type="text" name="event_name" value="<?php echo htmlspecialchars($event['event_name']); ?>" required>
        </div>
        <div class="form-group">
          <label>Date</label>
          <input type="date" name="event_date" value="<?php echo $event['event_date']; ?>" required>
        </div>
        <div class="form-group">
          <label>Time</label>
          <input type="time" name="event_time" value="<?php echo substr($event['event_time'],0,5); ?>" required>
        </div>
        <div class="form-group full">
          <label>Venue</label>
          <input type="text" name="venue" value="<?php echo htmlspecialchars($event['venue']); ?>" required>
        </div>
      </div>

      <div class="section-label">Capacity & Fee</div>
      <div class="grid-2">
        <div class="form-group">
          <label>Max Seats</label>
          <input type="number" name="max_seats" value="<?php echo $event['max_seats']; ?>" min="1" required>
        </div>
        <div class="form-group">
          <label>Fee (₹)</label>
          <div class="fee-wrap">
            <span class="prefix">₹</span>
            <input type="number" name="fee" value="<?php echo $event['fee']; ?>" min="0" required>
          </div>
        </div>
        <div class="form-group full">
          <label>Coordinator</label>
          <input type="text" name="coordinator" value="<?php echo htmlspecialchars($event['coordinator']); ?>" required>
        </div>
      </div>

      <div class="section-label">Additional Info</div>
      <div class="grid-2">
        <div class="form-group full">
          <label>Description</label>
          <textarea name="description" required><?php echo htmlspecialchars($event['description']); ?></textarea>
        </div>
        <div class="form-group full">
          <label>Change Image (optional)</label>
          <input type="file" name="event_image" accept="image/*">
          <?php if($event['image_path']): ?>
          <div class="current-img">
            <img src="<?php echo htmlspecialchars($event['image_path']); ?>" width="360px" height="180px" alt="Current" >
          
          </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="form-actions">
        <a href="admin_view_events.php" class="btn-cancel">Cancel</a>
        <button type="submit" name="update" class="btn-submit">💾 Update Event</button>
      </div>

    </form>
  </div>
</div>
</body>
</html>