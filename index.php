<?php
$station = $_GET['station'] ?? 'unknown';
$validStations = ['A', 'B', 'C', 'D', 'E'];

if (!in_array($station, $validStations)) {
  echo "<p style='color:red;'>❌ Invalid station. Please use ?station=A to E</p>";
  exit;
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title>Upload File - Station <?= htmlspecialchars($station) ?></title>
</head>
<body>
  <h2>📤 Upload File - Station <?= htmlspecialchars($station) ?></h2>

  <form action="upload.php?station=<?= urlencode($station) ?>" method="POST" enctype="multipart/form-data">
    <label>Select a file to upload:</label><br><br>
    <input type="file" name="file" required>
    <br><br>
    <button type="submit">Upload</button>
  </form>
</body>
</html>