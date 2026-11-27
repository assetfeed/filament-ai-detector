<?php

// A local stand-in for the detector API, for the workbench: php -S 127.0.0.1:8797 workbench/fake-detector.php
// Answers every POST with the sample result (windows over lines 0-3 human, 4-6 AI) after a short pause, like a real check.
// It checks the key header, so a missing key is seen as the 401 it is.
header('Content-Type: application/json');

if (($_SERVER['HTTP_X_API_TOKEN'] ?? '') !== 'demo-key') {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => ['message' => 'Invalid key']]);

    return;
}

usleep(400_000);
$sample = json_decode(file_get_contents(__DIR__.'/sample-result.json'), true);
echo json_encode(['success' => true, 'data' => $sample]);
