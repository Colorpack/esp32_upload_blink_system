<?php
$station = $argv[1] ?? 'A';

$esp = [
    'A' => 'http://192.168.1.40/blink?token=tokenA&duration=5',
    'B' => 'http://192.168.1.41/blink?token=tokenB&duration=5',
    'C' => 'http://192.168.1.42/blink?token=tokenC&duration=5',
    'D' => 'http://192.168.1.43/blink?token=tokenD&duration=5',
    'E' => 'http://192.168.1.44/blink?token=tokenE&duration=5',
];

if (!isset($esp[$station])) {
    echo "Unknown station: $station\n";
    exit(1);
}

$url = $esp[$station];
echo "Attempting to connect to: $url\n";

// ใช้ shell_exec กับ curl (วิธีที่ทำงานได้ดีที่สุด)
$response = shell_exec("curl -s --connect-timeout 10 --max-time 60 '$url' 2>&1");

if ($response && !strpos($response, 'curl: ')) {
    echo "Success: $response\n";
} else {
    // Fallback: ใช้ file_get_contents
    $context = stream_context_create([
        'http' => [
            'timeout' => 60,
            'method' => 'GET'
        ]
    ]);
    
    $response = @file_get_contents($url, false, $context);
    
    if ($response !== false) {
        echo "Success: $response\n";
    } else {
        echo "Failed to connect to ESP32\n";
        exit(1);
    }
}