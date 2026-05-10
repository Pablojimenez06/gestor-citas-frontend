<?php
session_start();
if (!isset($_SESSION['token']) || $_SESSION['role'] !== 'profesional') {
    header('Location: ../../login.php');
    exit;
}
require_once '../../controllers/CitaController.php';
require_once '../../controllers/ProfesionalController.php';
require_once '../../controllers/ServicioController.php';

$token = $_SESSION['token'];
$user  = $_SESSION['user'];
$error = "";

$citas = getCitas($token);
if (is_array($citas)) {
    usort($citas, function($a, $b) {
        return strcmp($b['fecha'] . $b['hora'], $a['fecha'] . $a['hora']);
    });
}

$servicios     = getServicios($token);
$profesionales = getProfesionales($token);

$profesional_id = null;
if (is_array($profesionales)) {
    foreach ($profesionales as $p) {
        if (is_array($p) && isset($p['user_id']) && $p['user_id'] == $user['id']) {
            $profesional_id = $p['id'];
            break;
        }
    }
}

$disponibilidades = [];
if ($profesional_id) {
    $disp = apiCall('http://127.0.0.1:8000/api/disponibilidades/' . $profesional_id, $token);
    if (is_array($disp)) $disponibilidades = $disp;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {

    if ($_POST['accion'] === 'cambiar_estado') {
        actualizarCita($token, $_POST['cita_id'], ['estado' => $_POST['estado']]);
        header('Location: dashboard.php?tab=citas');
        exit;
    }

    if ($_POST['accion'] === 'eliminar_cita') {
        eliminarCita($token, $_POST['cita_id']);
        header('Location: dashboard.php?tab=citas');
        exit;
    }

    if ($_POST['accion'] === 'crear_servicio') {
        $response = crearServicio($token, [
            'profesional_id' => $_POST['profesional_id'],
            'nombre'         => $_POST['nombre'],
            'descripcion'    => $_POST['descripcion'] ?? '',
            'duracion'       => $_POST['duracion'],
            'precio'         => $_POST['precio']
        ]);
        if (isset($response['id'])) {
            header('Location: dashboard.php?tab=servicios&ok=1');
            exit;
        } else {
            $error = $response['message'] ?? 'Error al crear servicio';
        }
    }

    if ($_POST['accion'] === 'eliminar_servicio') {
        eliminarServicio($token, $_POST['servicio_id']);
        header('Location: dashboard.php?tab=servicios');
        exit;
    }

    if ($_POST['accion'] === 'crear_disponibilidad') {
        $response = apiCall('http://127.0.0.1:8000/api/disponibilidades', $token, 'POST', [
            'profesional_id' => $profesional_id,
            'dia_semana'     => $_POST['dia_semana'],
            'hora_inicio'    => $_POST['hora_inicio'],
            'hora_fin'       => $_POST['hora_fin']
        ]);
        if (isset($response['id'])) {
            header('Location: dashboard.php?tab=disponibilidad&ok=1');
            exit;
        } else {
            $error = $response['message'] ?? 'Error al guardar disponibilidad';
        }
    }

    if ($_POST['accion'] === 'eliminar_disponibilidad') {
        apiCall('http://127.0.0.1:8000/api/disponibilidades/' . $_POST['disponibilidad_id'], $token, 'DELETE');
        header('Location: dashboard.php?tab=disponibilidad');
        exit;
    }
}

$tab = $_GET['tab'] ?? 'citas';

$dias = [
    1 => 'Lunes',
    2 => 'Martes',
    3 => 'Miércoles',
    4 => 'Jueves',
    5 => 'Viernes',
    6 => 'Sábado',
    7 => 'Domingo'
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Profesional - Gestor de Citas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="icon" type="image/x-icon" href="/proyecto/gestor-citas-frontend/favicon.ico">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-success">
    <div class="container">
        <span class="navbar-brand">
            <i class="fas fa-calendar-check me-2" style="color:#ffd166;"></i>Gestor de Citas
        </span>
        <div class="d-flex align-items-center gap-3">
            <span class="text-white">
                <i class="fas fa-user-doctor me-1" style="color:#ffd166;"></i><?= htmlspecialchars($user['name']) ?>
            </span>
            <span class="badge bg-light text-success">
                <i class="fas fa-briefcase-medical me-1"></i>Profesional
            </span>
            <a href="/proyecto/gestor-citas-frontend/logout.php" class="btn btn-outline-light btn-sm">
                <i class="fas fa-right-from-bracket me-1"></i>Cerrar sesión
            </a>
        </div>
    </div>
</nav>

<div class="container mt-4">

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <i class="fas fa-circle-exclamation me-2"></i><?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>
    <?php if (isset($_GET['ok'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-circle-check me-2"></i>Operación realizada correctamente
        </div>
    <?php endif; ?>

    <ul class="nav nav-tabs mb-4">
        <li class="nav-item">
            <a class="nav-link <?= $tab === 'citas' ? 'active' : '' ?>" href="?tab=citas">
                <i class="fas fa-calendar-alt me-1"></i>Mis Citas
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $tab === 'servicios' ? 'active' : '' ?>" href="?tab=servicios">
                <i class="fas fa-screwdriver-wrench me-1"></i>Mis Servicios
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $tab === 'disponibilidad' ? 'active' : '' ?>" href="?tab=disponibilidad">
                <i class="fas fa-clock me-1"></i>Mi Disponibilidad
            </a>
        </li>
    </ul>

    <?php if ($tab === 'citas'): ?>
        <div class="card">
            <div class="card-body">
                <h5 class="card-title">
                    <i class="fas fa-list me-2 text-secondary"></i>Citas de mi agenda
                </h5>
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th><i class="fas fa-user me-1"></i>Cliente</th>
                            <th><i class="fas fa-screwdriver-wrench me-1"></i>Servicio</th>
                            <th><i class="fas fa-calendar me-1"></i>Fecha</th>
                            <th><i class="fas fa-clock me-1"></i>Hora</th>
                            <th><i class="fas fa-circle-info me-1"></i>Estado</th>
                            <th><i class="fas fa-pen me-1"></i>Cambiar estado</th>
                            <th><i class="fas fa-trash me-1"></i>Eliminar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($citas)): ?>
                            <tr><td colspan="7" class="text-center text-muted">
                                <i class="fas fa-inbox fa-2x mb-2 d-block"></i>No hay citas
                            </td></tr>
                        <?php else: ?>
                            <?php foreach ($citas as $cita): ?>
                                <tr>
                                    <td><?= htmlspecialchars($cita['cliente']['name'] ?? '-') ?></td>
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
                                        <form method="POST" class="d-flex gap-1">
                                            <input type="hidden" name="accion" value="cambiar_estado">
                                            <input type="hidden" name="cita_id" value="<?= $cita['id'] ?>">
                                            <select name="estado" class="form-select form-select-sm">
                                                <option value="pendiente" <?= $cita['estado'] === 'pendiente' ? 'selected' : '' ?>>Pendiente</option>
                                                <option value="confirmada" <?= $cita['estado'] === 'confirmada' ? 'selected' : '' ?>>Confirmada</option>
                                                <option value="cancelada" <?= $cita['estado'] === 'cancelada' ? 'selected' : '' ?>>Cancelada</option>
                                            </select>
                                            <button type="submit" class="btn btn-primary btn-sm">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        </form>
                                    </td>
                                    <td>
                                        <form method="POST">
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

    <?php elseif ($tab === 'servicios'): ?>
        <div class="card mb-4">
            <div class="card-body">
                <h5 class="card-title">
                    <i class="fas fa-plus-circle me-2 text-success"></i>Nuevo Servicio
                </h5>
                <form method="POST" class="row g-3">
                    <input type="hidden" name="accion" value="crear_servicio">
                    <input type="hidden" name="profesional_id" value="<?= $profesional_id ?>">
                    <div class="col-md-3">
                        <label class="form-label"><i class="fas fa-tag me-1"></i>Nombre</label>
                        <input type="text" name="nombre" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label"><i class="fas fa-align-left me-1"></i>Descripción</label>
                        <input type="text" name="descripcion" class="form-control">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label"><i class="fas fa-hourglass-half me-1"></i>Duración (min)</label>
                        <input type="number" name="duracion" class="form-control" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label"><i class="fas fa-euro-sign me-1"></i>Precio</label>
                        <input type="number" step="0.01" name="precio" class="form-control" required>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-success w-100">
                            <i class="fas fa-plus me-1"></i>Añadir
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h5 class="card-title">
                    <i class="fas fa-screwdriver-wrench me-2 text-secondary"></i>Mis Servicios
                </h5>
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th><i class="fas fa-tag me-1"></i>Nombre</th>
                            <th><i class="fas fa-align-left me-1"></i>Descripción</th>
                            <th><i class="fas fa-hourglass-half me-1"></i>Duración</th>
                            <th><i class="fas fa-euro-sign me-1"></i>Precio</th>
                            <th><i class="fas fa-gear me-1"></i>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $mis_servicios = array_filter($servicios, fn($s) => $s['profesional_id'] == $profesional_id);
                        ?>
                        <?php if (empty($mis_servicios)): ?>
                            <tr><td colspan="5" class="text-center text-muted">
                                <i class="fas fa-inbox fa-2x mb-2 d-block"></i>No tienes servicios
                            </td></tr>
                        <?php else: ?>
                            <?php foreach ($mis_servicios as $s): ?>
                                <tr>
                                    <td><?= htmlspecialchars($s['nombre']) ?></td>
                                    <td><?= htmlspecialchars($s['descripcion'] ?? '-') ?></td>
                                    <td><i class="fas fa-hourglass-half me-1 text-muted"></i><?= $s['duracion'] ?> min</td>
                                    <td><i class="fas fa-euro-sign me-1 text-muted"></i><?= $s['precio'] ?></td>
                                    <td>
                                        <form method="POST" style="display:inline">
                                            <input type="hidden" name="accion" value="eliminar_servicio">
                                            <input type="hidden" name="servicio_id" value="<?= $s['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm"
                                                onclick="return confirm('¿Eliminar este servicio?')">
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

    <?php elseif ($tab === 'disponibilidad'): ?>
        <div class="card mb-4">
            <div class="card-body">
                <h5 class="card-title">
                    <i class="fas fa-plus-circle me-2 text-success"></i>Añadir disponibilidad
                </h5>
                <form method="POST" class="row g-3">
                    <input type="hidden" name="accion" value="crear_disponibilidad">
                    <div class="col-md-4">
                        <label class="form-label"><i class="fas fa-calendar-week me-1"></i>Día de la semana</label>
                        <select name="dia_semana" class="form-select" required>
                            <option value="">Seleccionar...</option>
                            <?php foreach ($dias as $num => $nombre): ?>
                                <option value="<?= $num ?>"><?= $nombre ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label"><i class="fas fa-clock me-1"></i>Hora inicio</label>
                        <input type="time" name="hora_inicio" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label"><i class="fas fa-clock me-1"></i>Hora fin</label>
                        <input type="time" name="hora_fin" class="form-control" required>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-success w-100">
                            <i class="fas fa-plus me-1"></i>Añadir
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h5 class="card-title">
                    <i class="fas fa-clock me-2 text-secondary"></i>Mi disponibilidad
                </h5>
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th><i class="fas fa-calendar-week me-1"></i>Día</th>
                            <th><i class="fas fa-clock me-1"></i>Hora inicio</th>
                            <th><i class="fas fa-clock me-1"></i>Hora fin</th>
                            <th><i class="fas fa-gear me-1"></i>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($disponibilidades)): ?>
                            <tr><td colspan="4" class="text-center text-muted">
                                <i class="fas fa-inbox fa-2x mb-2 d-block"></i>No tienes disponibilidad configurada
                            </td></tr>
                        <?php else: ?>
                            <?php foreach ($disponibilidades as $d): ?>
                                <tr>
                                    <td><?= $dias[$d['dia_semana']] ?? '-' ?></td>
                                    <td><?= substr($d['hora_inicio'], 0, 5) ?></td>
                                    <td><?= substr($d['hora_fin'], 0, 5) ?></td>
                                    <td>
                                        <form method="POST" style="display:inline">
                                            <input type="hidden" name="accion" value="eliminar_disponibilidad">
                                            <input type="hidden" name="disponibilidad_id" value="<?= $d['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm"
                                                onclick="return confirm('¿Eliminar este horario?')">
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

    <?php endif; ?>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="/proyecto/gestor-citas-frontend/js/confirmacion.js"></script>
</body>
</html>