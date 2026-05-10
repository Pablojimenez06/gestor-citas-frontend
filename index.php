<?php
session_start();
require_once 'controllers/AuthController.php';
require_once 'controllers/ProfesionalController.php';
require_once 'controllers/ServicioController.php';

// Si ya está logueado, redirigir a su dashboard
if (isset($_SESSION['token'])) {
    header('Location: views/' . $_SESSION['role'] . '/dashboard.php');
    exit;
}

// Cargar profesionales y servicios públicamente
// Para esto necesitamos un token temporal o hacer las rutas públicas
// Por ahora mostramos la página de bienvenida con botones
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestor de Citas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="icon" type="image/x-icon" href="/proyecto/gestor-citas-frontend/favicon.ico">
    <style>
        .hero {
            background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%);
            min-height: 60vh;
            display: flex;
            align-items: center;
        }
        .feature-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin: 0 auto 1rem;
        }
        .card-profesional:hover {
            transform: translateY(-5px);
            transition: transform 0.3s ease;
            box-shadow: 0 8px 25px rgba(0,0,0,0.15) !important;
        }
    </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">
            <i class="fas fa-calendar-check me-2" style="color:#ff6b6b;"></i>Gestor de Citas
        </a>
        <div class="ms-auto d-flex gap-2">
            <a href="login.php" class="btn btn-outline-light btn-sm">
                <i class="fas fa-right-to-bracket me-1"></i>Iniciar sesión
            </a>
            <a href="register.php" class="btn btn-primary btn-sm">
                <i class="fas fa-user-plus me-1"></i>Registrarse
            </a>
        </div>
    </div>
</nav>

<!-- HERO -->
<section class="hero text-white">
    <div class="container text-center">
        <i class="fas fa-calendar-check fa-4x mb-4" style="opacity:0.9;"></i>
        <h1 class="display-4 fw-bold mb-3">Gestiona tus citas fácilmente</h1>
        <p class="lead mb-4 opacity-75">
            Reserva citas con profesionales, gestiona tu agenda y olvídate del papeleo.
        </p>
        <div class="d-flex gap-3 justify-content-center">
            <a href="register.php" class="btn btn-light btn-lg px-4">
                <i class="fas fa-user-plus me-2"></i>Crear cuenta gratis
            </a>
            <a href="login.php" class="btn btn-outline-light btn-lg px-4">
                <i class="fas fa-right-to-bracket me-2"></i>Iniciar sesión
            </a>
        </div>
    </div>
</section>

<!-- CARACTERÍSTICAS -->
<section class="py-5 bg-white">
    <div class="container">
        <h2 class="text-center fw-bold mb-5">¿Cómo funciona?</h2>
        <div class="row g-4 text-center">
            <div class="col-md-4">
                <div class="feature-icon bg-primary bg-opacity-10 text-primary">
                    <i class="fas fa-user-plus"></i>
                </div>
                <h5 class="fw-bold">1. Regístrate</h5>
                <p class="text-muted">Crea tu cuenta como cliente o profesional en menos de un minuto.</p>
            </div>
            <div class="col-md-4">
                <div class="feature-icon bg-success bg-opacity-10 text-success">
                    <i class="fas fa-magnifying-glass"></i>
                </div>
                <h5 class="fw-bold">2. Encuentra un profesional</h5>
                <p class="text-muted">Explora los profesionales disponibles y sus servicios.</p>
            </div>
            <div class="col-md-4">
                <div class="feature-icon bg-warning bg-opacity-10 text-warning">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <h5 class="fw-bold">3. Reserva tu cita</h5>
                <p class="text-muted">Selecciona el día y la hora que mejor te venga y confirma.</p>
            </div>
        </div>
    </div>
</section>

<!-- PARA PROFESIONALES -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h2 class="fw-bold mb-3">
                    <i class="fas fa-briefcase-medical me-2 text-success"></i>¿Eres profesional?
                </h2>
                <p class="text-muted mb-4">
                    Gestiona tu agenda, define tu disponibilidad y ofrece tus servicios de forma sencilla.
                </p>
                <ul class="list-unstyled">
                    <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Define tus horarios disponibles</li>
                    <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Gestiona tus servicios y precios</li>
                    <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Confirma o cancela citas fácilmente</li>
                    <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Ve tu agenda ordenada por fecha</li>
                </ul>
                <a href="register.php" class="btn btn-success mt-2">
                    <i class="fas fa-user-plus me-2"></i>Regístrate como profesional
                </a>
            </div>
            <div class="col-md-6 text-center">
                <i class="fas fa-calendar-days fa-8x text-success opacity-25"></i>
            </div>
        </div>
    </div>
</section>

<!-- PARA CLIENTES -->
<section class="py-5 bg-white">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-6 text-center order-md-1">
                <i class="fas fa-mobile-screen fa-8x text-primary opacity-25"></i>
            </div>
            <div class="col-md-6 order-md-2">
                <h2 class="fw-bold mb-3">
                    <i class="fas fa-user me-2 text-primary"></i>¿Eres cliente?
                </h2>
                <p class="text-muted mb-4">
                    Reserva citas con tus profesionales favoritos en cualquier momento y desde cualquier lugar.
                </p>
                <ul class="list-unstyled">
                    <li class="mb-2"><i class="fas fa-check-circle text-primary me-2"></i>Calendario visual de disponibilidad</li>
                    <li class="mb-2"><i class="fas fa-check-circle text-primary me-2"></i>Reserva en pocos clics</li>
                    <li class="mb-2"><i class="fas fa-check-circle text-primary me-2"></i>Consulta tu historial de citas</li>
                    <li class="mb-2"><i class="fas fa-check-circle text-primary me-2"></i>Cancela cuando necesites</li>
                </ul>
                <a href="register.php" class="btn btn-primary mt-2">
                    <i class="fas fa-user-plus me-2"></i>Regístrate como cliente
                </a>
            </div>
        </div>
    </div>
</section>

<!-- FOOTER -->
<footer class="bg-dark text-white py-4">
    <div class="container text-center">
        <p class="mb-1">
            <i class="fas fa-calendar-check me-2" style="color:#ff6b6b;"></i>
            <strong>Gestor de Citas</strong>
        </p>
        <p class="text-muted small mb-0">Proyecto Final 2º DAW</p>
    </div>
</footer>

</body>
</html>