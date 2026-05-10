<?php
function apiCall($url, $token = null, $method = 'GET', $data = null) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $headers = ['Content-Type: application/json'];
    if ($token) $headers[] = 'Authorization: Bearer ' . $token;
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    } elseif ($method === 'PUT') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    } elseif ($method === 'DELETE') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
    }
    $response = curl_exec($ch);
    curl_close($ch);
    return json_decode($response, true);
}

function login($email, $password) {
    return apiCall('http://127.0.0.1:8000/api/login', null, 'POST', [
        'email'    => $email,
        'password' => $password
    ]);
}

function register($name, $email, $password, $role) {
    return apiCall('http://127.0.0.1:8000/api/register', null, 'POST', [
        'name'     => $name,
        'email'    => $email,
        'password' => $password,
        'role'     => $role
    ]);
}