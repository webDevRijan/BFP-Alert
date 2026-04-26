<?php
$data = json_encode([
    'email' => 'test1777126779@example.com',
    'password' => 'password123'
]);

$ctx = stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/json\r\n",
        'content' => $data
    ]
]);

echo file_get_contents('http://127.0.0.1:8000/api/auth/login', false, $ctx);