<?php
$data = json_encode([
    'name' => 'Test User',
    'email' => 'test' . time() . '@example.com',
    'phone' => '09123456789',
    'address' => 'Test Address',
    'password' => 'password123',
    'password_confirmation' => 'password123'
]);

$ctx = stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/json\r\n",
        'content' => $data
    ]
]);

echo file_get_contents('http://127.0.0.1:8000/api/auth/register', false, $ctx);