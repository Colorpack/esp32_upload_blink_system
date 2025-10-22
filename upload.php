<?php
$station = $_GET['station'] ?? 'A';
$uploadDir = 'uploads/';

$espUrls = [
    'A' => 'http://192.168.1.40/blink?token=tokenA&duration=5',
    'B' => 'http://192.168.1.41/blink?token=tokenB&duration=5',
    'C' => 'http://192.168.1.42/blink?token=tokenC&duration=5',
    'D' => 'http://192.168.1.43/blink?token=tokenD&duration=5',
    'E' => 'http://192.168.1.44/blink?token=tokenE&duration=5',
];

if (!isset($espUrls[$station])) {
    die("❌ Unknown station: $station");
}

if (!isset($_FILES['file']) || !is_uploaded_file($_FILES['file']['tmp_name'])) {
    die("❌ No file uploaded.");
}

if (!file_exists($uploadDir)) mkdir($uploadDir, 0755);
$filename = basename($_FILES['file']['name']);
$targetPath = $uploadDir . $filename;

if (!move_uploaded_file($_FILES['file']['tmp_name'], $targetPath)) {
    die("❌ Upload failed.");
}

echo "✅ Upload success: $filename<br>";

$espUrl = $espUrls[$station];
echo "📡 Sending request to: $espUrl<br>";

// ตรวจสอบการเชื่อมต่อ ESP32 ก่อน
echo "🔍 Testing ESP32 connection...<br>";
echo "⏳ <strong>Note:</strong> ESP32 may take up to 60 seconds to respond. Please wait...<br>";

// ใช้หลายวิธีในการเชื่อมต่อ ESP32
$response = false;
$method = '';
$error = '';

// วิธีที่ 1: ใช้ shell_exec กับ curl (วิธีที่ทำงานได้ดีที่สุด)
$startTime = microtime(true);
$shellResponse = shell_exec("curl -s --connect-timeout 10 --max-time 60 '$espUrl' 2>&1");
$endTime = microtime(true);
$responseTime = round(($endTime - $startTime) * 1000, 2);

if ($shellResponse && !strpos($shellResponse, 'curl: ')) {
    $response = $shellResponse;
    $method = 'shell_exec (curl)';
    $error = '';
} else {
    // วิธีที่ 2: ใช้ file_get_contents
    $context = stream_context_create([
        'http' => [
            'timeout' => 60,
            'method' => 'GET'
        ]
    ]);
    
    $startTime = microtime(true);
    $fileResponse = @file_get_contents($espUrl, false, $context);
    $endTime = microtime(true);
    $responseTime = round(($endTime - $startTime) * 1000, 2);
    
    if ($fileResponse !== false) {
        $response = $fileResponse;
        $method = 'file_get_contents';
        $error = '';
    } else {
        // วิธีที่ 3: ใช้ cURL (fallback)
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $espUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $startTime = microtime(true);
        $response = curl_exec($ch);
        $endTime = microtime(true);
        $responseTime = round(($endTime - $startTime) * 1000, 2);
        
        $info = curl_getinfo($ch);
        $error = curl_error($ch);
        curl_close($ch);
        
        $method = 'cURL';
    }
}

echo "<div style='background:#f0f0f0; padding:10px; margin:10px 0; border-radius:5px;'>";
echo "<h4>📊 Debug Information:</h4>";
echo "<strong>URL:</strong> $espUrl<br>";
echo "<strong>Method Used:</strong> $method<br>";
echo "<strong>Response Time:</strong> {$responseTime}ms<br>";
echo "<strong>Response:</strong> " . htmlspecialchars($response) . "<br>";
if ($error) {
    echo "<strong>Error:</strong> " . htmlspecialchars($error) . "<br>";
}
echo "</div>";

if ($response && (strpos($response, '{"ok":true') !== false || strpos($response, 'blinking') !== false)) {
    echo "✅ ESP32 responded successfully!<br>";
    echo "💡 Response: " . htmlspecialchars($response) . "<br>";
    echo "🎉 <strong>ESP32 should be blinking now!</strong><br>";
} else {
    echo "<div style='background:#ffe6e6; padding:10px; margin:10px 0; border-radius:5px; border-left:4px solid #ff4444;'>";
    echo "<h4>⚠️ ESP32 Connection Failed</h4>";
    echo "<p><strong>Possible causes:</strong></p>";
    echo "<ul>";
    echo "<li>ESP32 is not connected to WiFi</li>";
    echo "<li>ESP32 IP address is wrong</li>";
    echo "<li>ESP32 server is not running</li>";
    echo "<li>Network connectivity issues</li>";
    echo "<li>Wrong token or endpoint</li>";
    echo "</ul>";
    echo "</div>";
    
    echo "<strong>🔄 Trying fallback method...</strong><br>";
    $phpPath = '/opt/homebrew/bin/php';
    $cmd = escapeshellcmd("$phpPath trigger-blink.php $station");
    $fallbackResult = exec($cmd . " 2>&1", $output, $returnCode);
    echo "Fallback result: " . htmlspecialchars($fallbackResult) . "<br>";
    echo "Return code: $returnCode<br>";
    if ($returnCode === 0) {
        echo "✅ Fallback sent successfully.<br>";
    } else {
        echo "❌ Fallback also failed.<br>";
        echo "Output: " . implode("\n", $output) . "<br>";
    }
}