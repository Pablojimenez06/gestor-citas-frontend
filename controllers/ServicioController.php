<?php
require_once 'AuthController.php';

function getServicios($token) {
    return apiCall('http://127.0.0.1:8000/api/servicios', $token);
}

function crearServicio($token, $data) {
    return apiCall('http://127.0.0.1:8000/api/servicios', $token, 'POST', $data);
}

function eliminarServicio($token, $id) {
    return apiCall('http://127.0.0.1:8000/api/servicios/' . $id, $token, 'DELETE');
}