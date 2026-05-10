<?php
require_once 'AuthController.php';

function getProfesionales($token) {
    return apiCall('http://127.0.0.1:8000/api/profesionales', $token);
}

function crearProfesional($token, $data) {
    return apiCall('http://127.0.0.1:8000/api/profesionales', $token, 'POST', $data);
}

function eliminarProfesional($token, $id) {
    return apiCall('http://127.0.0.1:8000/api/profesionales/' . $id, $token, 'DELETE');
}