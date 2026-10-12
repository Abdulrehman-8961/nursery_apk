<?php

$apiKey = 'KEY019E038921890922A3CF67E43F2C0DD9_A3tAIh7RaGizAu3PaOtJM3';
$messagingProfileId = '40019e08-5233-45e9-be1f-116786a22ecf';
$from = '+447418612422'; // no dashes

// Put your test number here in international format
$to = '+447878246699';

$message = 'Test SMS from Telnyx PHP script';

$url = 'https://api.telnyx.com/v2/messages';

$data = [
    // 'from' => $from,
    "from"=> "MyCompany",
    'to' => $to,
    'text' => $message,
    'messaging_profile_id' => $messagingProfileId,
];

$ch = curl_init();

curl_setopt_array($ch, [
    CURLOPT_URL => $url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . $apiKey,
        'Content-Type: application/json',
        'Accept: application/json',
    ],
    CURLOPT_POSTFIELDS => json_encode($data),
    CURLOPT_TIMEOUT => 30,
]);

$response = curl_exec($ch);
$error = curl_error($ch);
$statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

curl_close($ch);

echo "<pre>";

if ($error) {
    echo "cURL Error:\n";
    echo $error;
    exit;
}

echo "HTTP Status: " . $statusCode . "\n\n";
echo "Response:\n";
print_r(json_decode($response, true));

echo "</pre>";