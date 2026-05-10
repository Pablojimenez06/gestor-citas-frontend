<?php
session_start();
if (!isset($_SESSION['token']) || $_SESSION['role'] !== 'cliente') {
    header('Location: ../../login.php');
    exit;
}
require_once '../../controllers/CitaController.php';
require_once '../../controllers/ProfesionalController.php';
require_once '../../controllers/ServicioController.php';

$token = $_SESSION['token'];
$user  = $_SESSION['user'];
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
    if ($_POST['accion'] === 'crear') {
        $response = crearCita($token, [
            'profesional_id' => $_POST['profesional_id'],
            'servicio_id'    => $_POST['servicio_id'],
            'fecha'          => $_POST['fecha'],
            'hora'           => $_POST['hora']
        ]);
        if (isset($response['id'])) {
            header('Location: dashboard.php?ok=1');
            exit;
        } else {
            $error = $response['message'] ?? 'Error al reservar la cita';
        }
    }

    if ($_POST['accion'] === 'cancelar') {
        actualizarCita($token, $_POST['cita_id'], ['estado' => 'cancelada']);
        header('Location: dashboard.php');
        exit;
    }

    if ($_POST['accion'] === 'eliminar_cita') {
        eliminarCita($token, $_POST['cita_id']);
        header('Location: dashboard.php');
        exit;
    }
}

$citas         = getCitas($token);
$profesionales = getProfesionales($token);
$servicios     = getServicios($token);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Cliente - Gestor de Citas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="icon" type="image/x-icon" href="/proyecto/gestor-citas-frontend/favicon.ico">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-primary">
    <div class="container">
        <span class="navbar-brand">
            <i class="fas fa-calendar-check me-2" style="color:#ffd166;"></i>Gestor de Citas
        </span>
        <div class="d-flex align-items-center gap-3">
            <span class="text-white">
                <i class="fas fa-user me-1" style="color:#ffd166;"></i><?= htmlspecialchars($user['name']) ?>
            </span>
            <span class="badge bg-light text-primary">
                <i class="fas fa-user me-1"></i>Cliente
            </span>
            <a href="/proyecto/gestor-citas-frontend/logout.php" class="btn btn-outline-light btn-sm">
                <i class="fas fa-right-from-bracket me-1"></i>Cerrar sesión
            </a>
        </div>
    </div>
</nav>

<div class="container mt-4">

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible" id="alerta-error">
            <i class="fas fa-circle-exclamation me-2"></i><?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>
    <?php if (isset($_GET['ok'])): ?>
        <div class="alert alert-success alert-dismissible" id="alerta-ok">
            <i class="fas fa-circle-check me-2"></i>Cita reservada correctamente
        </div>
    <?php endif; ?>

    <!-- NUEVA CITA -->
    <div class="card mb-4">
        <div class="card-body">
            <h5 class="card-title">
                <i class="fas fa-calendar-plus me-2 text-primary"></i>Reservar nueva cita
            </h5>
            <form method="POST" id="form-cita">
                <input type="hidden" name="accion" value="crear">
                <input type="hidden" id="token" value="<?= $_SESSION['token'] ?>">
                <input type="hidden" name="fecha" id="fecha">
                <input type="hidden" name="hora" id="hora">

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">
                            <i class="fas fa-user-doctor me-1"></i>Profesional
                        </label>
                        <select name="profesional_id" id="profesional_id" class="form-select" required>
                            <option value="">Seleccionar...</option>
                            <?php foreach ($profesionales as $p): ?>
                                <option value="<?= $p['id'] ?>">
                                    <?= htmlspecialchars($p['user']['name'] ?? '') ?> - <?= htmlspecialchars($p['especialidad']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">
                            <i class="fas fa-screwdriver-wrench me-1"></i>Servicio
                        </label>
                        <select name="servicio_id" id="servicio_id" class="form-select" required>
                            <option value="">Primero selecciona un profesional</option>
                        </select>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-check me-1"></i>Confirmar cita
                        </button>
                    </div>
                </div>

                <!-- Calendario -->
                <div id="calendario-container" style="display:none"></div>

            </form>
        </div>
    </div>

    <!-- MIS CITAS -->
    <div class="card">
        <div class="card-body">
            <h5 class="card-title">
                <i class="fas fa-list me-2 text-secondary"></i>Mis citas
            </h5>
            <table class="table table-striped table-hover">
                <thead class="table-dark">
                    <tr>
                        <th><i class="fas fa-user-doctor me-1"></i>Profesional</th>
                        <th><i class="fas fa-screwdriver-wrench me-1"></i>Servicio</th>
                        <th><i class="fas fa-calendar me-1"></i>Fecha</th>
                        <th><i class="fas fa-clock me-1"></i>Hora</th>
                        <th><i class="fas fa-circle-info me-1"></i>Estado</th>
                        <th><i class="fas fa-ban me-1"></i>Cancelar</th>
                        <th><i class="fas fa-trash me-1"></i>Eliminar</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($citas)): ?>
                        <tr><td colspan="7" class="text-center text-muted">
                            <i class="fas fa-inbox fa-2x mb-2 d-block"></i>No tienes citas
                        </td></tr>
                    <?php else: ?>
                        <?php foreach ($citas as $cita): ?>
                            <tr>
                                <td><?= htmlspecialchars($cita['profesional']['user']['name'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($cita['servicio']['nombre'] ?? '-') ?></td>
                                <td><?= $cita['fecha'] ?></td>
                                <td><?= substr($cita['hora'], 0, 5) ?></td>
                                <td>
                                    <?php
                                    $badges = ['pendiente' => 'warning', 'confirmada' => 'success', 'cancelada' => 'danger'];
                                    $icons  = ['pendiente' => 'clock', 'confirmada' => 'circle-check', 'cancelada' => 'circle-xmark'];
                                    $badge  = $badges[$cita['estado']] ?? 'secondary';
                                    $icon   = $icons[$cita['estado']] ?? 'circle';
                                    ?>
                                    <span class="badge bg-<?= $badge ?>">
                                        <i class="fas fa-<?= $icon ?> me-1"></i><?= ucfirst($cita['estado']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($cita['estado'] !== 'cancelada'): ?>
                                        <form method="POST" style="display:inline">
                                            <input type="hidden" name="accion" value="cancelar">
                                            <input type="hidden" name="cita_id" value="<?= $cita['id'] ?>">
                                            <button type="button" class="btn btn-warning btn-sm"
                                                onclick="confirmarCancelar(this.closest('form'))">
                                                <i class="fas fa-ban me-1"></i>Cancelar
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form method="POST" style="display:inline">
                                        <input type="hidden" name="accion" value="eliminar_cita">
                                        <input type="hidden" name="cita_id" value="<?= $cita['id'] ?>">
                                        <button type="button" class="btn btn-danger btn-sm"
                                            onclick="confirmarEliminar(<?= $cita['id'] ?>, this.closest('form'))">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal confirmación eliminar -->
<div class="modal fade" id="modalConfirmar" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">
                    <i class="fas fa-trash me-2"></i>Eliminar cita
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <i class="fas fa-triangle-exclamation text-warning me-2"></i>
                ¿Estás seguro de que quieres eliminar esta cita? Esta acción no se puede deshacer.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-xmark me-1"></i>Cancelar
                </button>
                <button type="button" class="btn btn-danger" id="btnConfirmarEliminar">
                    <i class="fas fa-trash me-1"></i>Sí, eliminar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal cancelar cita -->
<div class="modal fade" id="modalCancelar" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title">
                    <i class="fas fa-ban me-2"></i>Cancelar cita
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <i class="fas fa-triangle-exclamation text-warning me-2"></i>
                ¿Estás seguro de que quieres cancelar esta cita? El profesional será notificado.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-arrow-left me-1"></i>Volver
                </button>
                <button type="button" class="btn btn-warning" id="btnConfirmarCancelar">
                    <i class="fas fa-ban me-1"></i>Sí, cancelar
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="/proyecto/gestor-citas-frontend/js/cliente.js"></script>
<script src="/proyecto/gestor-citas-frontend/js/confirmacion.js"></script>
<script>
    inicializarServicios(<?= json_encode($servicios) ?>);
</script>
</body>
</html>