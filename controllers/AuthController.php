<?php

/**
 * Función central que gestiona todas las peticiones HTTP al backend Laravel.
 * Usa cURL, la librería nativa de PHP para hacer peticiones a URLs externas.
 */
function apiCall($url, $token = null, $method = 'GET', $data = null) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); // Devuelve la respuesta como string en vez de imprimirla

    // Cabeceras de la petición: indicamos que enviamos y esperamos JSON
    $headers = ['Content-Type: application/json'];

    // Si se proporciona token, lo añadimos como Bearer para autenticar la petición
    if ($token) $headers[] = 'Authorization: Bearer ' . $token;

    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    // Configuramos el método HTTP según lo que se necesite
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data)); // Convertimos el array PHP a JSON
    } elseif ($method === 'PUT') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    } elseif ($method === 'DELETE') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
    }

    $response = curl_exec($ch); // Ejecuta la petición y guarda la respuesta
    curl_close($ch);            // Cierra la conexión cURL para liberar recursos

    return json_decode($response, true); // Convierte el JSON de respuesta a array PHP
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