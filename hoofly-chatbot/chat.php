
<?php
// api/chat.php
// Handles AJAX requests for Hoofly chatbot using Google Gemini API

header('Content-Type: application/json');

$GEMINI_API_KEY = getenv('GEMINI_API_KEY') ?: 'AIzaSyCyU0pp2iLESz7xk-E3Chv8MlppORwBGKI'; // Set in Vercel environment variables

$input = json_decode(file_get_contents('php://input'), true);
$userMessage = trim($input['message'] ?? '');
$history = $input['history'] ?? [];

if ($userMessage === '') {
    echo json_encode(['error' => 'Empty message']);
    exit;
}

$systemInstruction = "You are Hoofly, a friendly, concise agricultural assistant for smallholder and commercial farmers in Africa. Give practical, step-by-step farming advice, mention low-cost solutions when possible, and ask clarifying questions only if needed. Keep responses short enough to read on a phone but include helpful specifics (e.g., measurements, timings, local best practices).";

$contents = [
    ['role' => 'user', 'parts' => [['text' => $systemInstruction]]]
];

foreach ($history as $turn) {
    if (!isset($turn['role']) || !isset($turn['text'])) continue;
    $role = $turn['role'] === 'user' ? 'user' : 'model';
    $contents[] = ['role' => $role, 'parts' => [['text' => $turn['text']]]];
}

$contents[] = ['role' => 'user', 'parts' => [['text' => $userMessage]]];

$requestBody = [
    'contents' => $contents,
    'generationConfig' => [
        'temperature' => 0.2,
        'maxOutputTokens' => 512
    ],
    'safetySettings' => [
        ['category' => 'HARM_CATEGORY_HATE_SPEECH', 'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'],
        ['category' => 'HARM_CATEGORY_DANGEROUS_CONTENT', 'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'],
        ['category' => 'HARM_CATEGORY_SEXUALLY_EXPLICIT', 'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'],
        ['category' => 'HARM_CATEGORY_HARASSMENT', 'threshold' => 'BLOCK_MEDIUM_AND_ABOVE']
    ]
];

$url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=' . urlencode($GEMINI_API_KEY);

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($requestBody));
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_FAILONERROR, true);
curl_setopt($ch, CURLOPT_VERBOSE, true);
$verbose = fopen('php://temp', 'w+');
curl_setopt($ch, CURLOPT_STDERR, $verbose);

$resp = curl_exec($ch);
$err = curl_error($ch);
$httpStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);

// Log verbose output for debugging
rewind($verbose);
$verboseLog = stream_get_contents($verbose);
fclose($verbose);
error_log("cURL Verbose: " . $verboseLog);

curl_close($ch);

if ($resp === false) {
    error_log("cURL Error: $err, HTTP Status: $httpStatus");
    echo json_encode(['error' => 'cURL error: ' . $err, 'status' => $httpStatus]);
    exit;
}

$data = json_decode($resp, true);
if ($data === null) {
    error_log("Invalid JSON: $resp, HTTP Status: $httpStatus");
    echo json_encode(['error' => 'Invalid JSON from Gemini', 'raw' => $resp, 'status' => $httpStatus]);
    exit;
}

// Response extraction
$assistantText = '';
if (!empty($data['candidates'][0]['content']['parts'][0]['text'])) {
    $assistantText = trim($data['candidates'][0]['content']['parts'][0]['text']);
} elseif (!empty($data['error'])) {
    error_log("API Error: " . $data['error']['message']);
    echo json_encode(['error' => 'API error: ' . $data['error']['message'], 'raw' => $data]);
    exit;
}

if ($assistantText === '') {
    error_log("No reply from model: " . json_encode($data));
    echo json_encode(['error' => 'No reply from model', 'raw' => $data]);
    exit;
}

echo json_encode(['reply' => $assistantText]);
exit;
?>