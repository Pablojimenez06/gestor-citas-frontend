<?php
require_once 'AuthController.php';

function getCitas($token) {
    return apiCall('http://127.0.0.1:8000/api/citas', $token);
}

function crearCita($token, $data) {
    return apiCall('http://127.0.0.1:8000/api/citas', $token, 'POST', $data);
}

function actualizarCita($token, $id, $data) {
    return apiCall('http://127.0.0.1:8000/api/citas/' . $id, $token, 'PUT', $data);
}

function eliminarCita($token, $id) {
    return apiCall('http://127.0.0.1:8000/api/citas/' . $id, $token, 'DELETE');
}