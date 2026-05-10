<?php
session_start();
if (isset($_SESSION['token'])) {
    header('Location: views/' . $_SESSION['role'] . '/dashboard.php');
    exit;
}
require_once 'controllers/AuthController.php';

$error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = login($_POST['email'], $_POST['password']);
    if (isset($data['token'])) {
        $_SESSION['token'] = $data['token'];
        $_SESSION['user']  = $data['user'];
        $_SESSION['role']  = $data['user']['role'];
        header('Location: views/' . $data['user']['role'] . '/dashboard.php');
        exit;
    } else {
        $error = $data['message'] ?? 'Credenciales incorrectas';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Gestor de Citas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="icon" type="image/x-icon" href="/proyecto/gestor-citas-frontend/favicon.ico">
    <link href="css/styles.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="min-vh-100 d-flex align-items-center justify-content-center">
    <div class="card shadow" style="width:420px">
        <div class="card-body p-4">

            <div class="text-center mb-4">
                <i class="fas fa-calendar-check fa-3x mb-2" style="color:#0d6efd;"></i>
                <h3 class="fw-bold">Gestor de Citas</h3>
                <p class="text-muted small">Inicia sesión para continuar</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger py-2">
                    <i class="fas fa-circle-exclamation me-2"></i><?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">
                        <i class="fas fa-envelope me-1 text-muted"></i>Email
                    </label>
                    <input type="email" name="email" class="form-control" placeholder="tu@email.com" required>
                </div>
                <div class="mb-4">
                    <label class="form-label">
                        <i class="fas fa-lock me-1 text-muted"></i>Contraseña
                    </label>
                    <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                </div>
                <div class="d-grid mb-3">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-right-to-bracket me-2"></i>Iniciar sesión
                    </button>
                </div>
                <div class="text-center">
                    <span class="text-muted small">¿No tienes cuenta?</span>
                    <a href="register.php" class="ms-1 small">
                        <i class="fas fa-user-plus me-1"></i>Regístrate
                    </a>
                </div>
            </form>

        </div>
    </div>
</div>
</body>
</html>