<?php
session_start();
if (!isset($_SESSION['token']) || $_SESSION['role'] !== 'admin') {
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

    if ($_POST['accion'] === 'crear_cita') {
        $response = crearCita($token, [
            'profesional_id' => $_POST['profesional_id'],
            'servicio_id'    => $_POST['servicio_id'],
            'fecha'          => $_POST['fecha'],
            'hora'           => $_POST['hora']
        ]);
        if (isset($response['id'])) {
            header('Location: dashboard.php?tab=citas&ok=1');
            exit;
        } else {
            $error = $response['message'] ?? 'Error al crear cita';
        }
    }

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

    if ($_POST['accion'] === 'crear_profesional') {
        $response = crearProfesional($token, [
            'user_id'      => $user['id'],
            'especialidad' => $_POST['especialidad'],
            'telefono'     => $_POST['telefono']
        ]);
        if (isset($response['id'])) {
            header('Location: dashboard.php?tab=profesionales&ok=1');
            exit;
        } else {
            $error = $response['message'] ?? 'Error al crear profesional';
        }
    }

    if ($_POST['accion'] === 'eliminar_profesional') {
        eliminarProfesional($token, $_POST['profesional_id']);
        header('Location: dashboard.php?tab=profesionales');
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
}

$citas         = getCitas($token);
$profesionales = getProfesionales($token);
$servicios     = getServicios($token);
$tab           = $_GET['tab'] ?? 'citas';

$total_citas       = count($citas);
$citas_pendientes  = count(array_filter($citas, fn($c) => $c['estado'] === 'pendiente'));
$citas_confirmadas = count(array_filter($citas, fn($c) => $c['estado'] === 'confirmada'));
$citas_canceladas  = count(array_filter($citas, fn($c) => $c['estado'] === 'cancelada'));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Admin - Gestor de Citas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="icon" type="image/x-icon" href="/proyecto/gestor-citas-frontend/favicon.ico">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <span class="navbar-brand">
            <i class="fas fa-calendar-check me-2" style="color:#ff6b6b;"></i>Gestor de Citas
        </span>
        <div class="d-flex align-items-center gap-3">
            <span class="text-white">
                <i class="fas fa-user-shield me-1 text-warning"></i><?= htmlspecialchars($user['name']) ?>
            </span>
            <span class="badge bg-danger"><i class="fas fa-crown me-1"></i>Admin</span>
            <a href="/proyecto/gestor-citas-frontend/logout.php" class="btn btn-outline-light btn-sm">
                <i class="fas fa-right-from-bracket me-1"></i>Cerrar sesión
            </a>
        </div>
    </div>
</nav>

<div class="container mt-4">

    <?php if ($error): ?>
        <div class="alert alert-danger"><i class="fas fa-circle-exclamation me-2"></i><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if (isset($_GET['ok'])): ?>
        <div class="alert alert-success"><i class="fas fa-circle-check me-2"></i>Operación realizada correctamente</div>
    <?php endif; ?>

    <!-- ESTADÍSTICAS -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-white bg-primary">
                <div class="card-body text-center">
                    <i class="fas fa-calendar-days fa-2x mb-2"></i>
                    <h2><?= $total_citas ?></h2>
                    <p class="mb-0">Total citas</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-warning">
                <div class="card-body text-center">
                    <i class="fas fa-clock fa-2x mb-2"></i>
                    <h2><?= $citas_pendientes ?></h2>
                    <p class="mb-0">Pendientes</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-success">
                <div class="card-body text-center">
                    <i class="fas fa-circle-check fa-2x mb-2"></i>
                    <h2><?= $citas_confirmadas ?></h2>
                    <p class="mb-0">Confirmadas</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-danger">
                <div class="card-body text-center">
                    <i class="fas fa-circle-xmark fa-2x mb-2"></i>
                    <h2><?= $citas_canceladas ?></h2>
                    <p class="mb-0">Canceladas</p>
                </div>
            </div>
        </div>
    </div>

    <!-- TABS -->
    <ul class="nav nav-tabs mb-4">
        <li class="nav-item">
            <a class="nav-link <?= $tab === 'citas' ? 'active' : '' ?>" href="?tab=citas">
                <i class="fas fa-calendar-alt me-1"></i>Citas
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $tab === 'profesionales' ? 'active' : '' ?>" href="?tab=profesionales">
                <i class="fas fa-user-doctor me-1"></i>Profesionales
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $tab === 'servicios' ? 'active' : '' ?>" href="?tab=servicios">
                <i class="fas fa-screwdriver-wrench me-1"></i>Servicios
            </a>
        </li>
    </ul>

    <?php if ($tab === 'citas'): ?>
        <div class="card mb-4">
            <div class="card-body">
                <h5 class="card-title"><i class="fas fa-plus-circle me-2 text-primary"></i>Nueva Cita</h5>
                <form method="POST" class="row g-3">
                    <input type="hidden" name="accion" value="crear_cita">
                    <div class="col-md-3">
                        <label class="form-label"><i class="fas fa-user-doctor me-1"></i>Profesional</label>
                        <select name="profesional_id" class="form-select" required>
                            <option value="">Seleccionar...</option>
                            <?php foreach ($profesionales as $p): ?>
                                <option value="<?= $p['id'] ?>">
                                    <?= htmlspecialchars($p['user']['name'] ?? '') ?> - <?= htmlspecialchars($p['especialidad']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label"><i class="fas fa-screwdriver-wrench me-1"></i>Servicio</label>
                        <select name="servicio_id" class="form-select" required>
                            <option value="">Seleccionar...</option>
                            <?php foreach ($servicios as $s): ?>
                                <option value="<?= $s['id'] ?>">
                                    <?= htmlspecialchars($s['nombre']) ?> - <?= $s['precio'] ?>€
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label"><i class="fas fa-calendar me-1"></i>Fecha</label>
                        <input type="date" name="fecha" class="form-control" required min="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label"><i class="fas fa-clock me-1"></i>Hora</label>
                        <input type="time" name="hora" class="form-control" required>
                    </div>
                    <div class="col-md-1 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-plus"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="fas fa-list me-2 text-secondary"></i>Todas las citas</h5>
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th><i class="fas fa-user me-1"></i>Cliente</th>
                            <th><i class="fas fa-user-doctor me-1"></i>Profesional</th>
                            <th><i class="fas fa-screwdriver-wrench me-1"></i>Servicio</th>
                            <th><i class="fas fa-calendar me-1"></i>Fecha</th>
                            <th><i class="fas fa-clock me-1"></i>Hora</th>
                            <th><i class="fas fa-circle-info me-1"></i>Estado</th>
                            <th><i class="fas fa-gear me-1"></i>Acciones</th>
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
                                    <td class="d-flex gap-1">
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

    <?php elseif ($tab === 'profesionales'): ?>
        <div class="card mb-4">
            <div class="card-body">
                <h5 class="card-title"><i class="fas fa-user-plus me-2 text-primary"></i>Nuevo Profesional</h5>
                <form method="POST" class="row g-3">
                    <input type="hidden" name="accion" value="crear_profesional">
                    <div class="col-md-5">
                        <label class="form-label"><i class="fas fa-stethoscope me-1"></i>Especialidad</label>
                        <input type="text" name="especialidad" class="form-control" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label"><i class="fas fa-phone me-1"></i>Teléfono</label>
                        <input type="text" name="telefono" class="form-control">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-plus me-1"></i>Añadir
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="fas fa-user-doctor me-2 text-secondary"></i>Profesionales</h5>
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th><i class="fas fa-user me-1"></i>Nombre</th>
                            <th><i class="fas fa-stethoscope me-1"></i>Especialidad</th>
                            <th><i class="fas fa-phone me-1"></i>Teléfono</th>
                            <th><i class="fas fa-gear me-1"></i>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($profesionales)): ?>
                            <tr><td colspan="4" class="text-center text-muted">
                                <i class="fas fa-inbox fa-2x mb-2 d-block"></i>No hay profesionales
                            </td></tr>
                        <?php else: ?>
                            <?php foreach ($profesionales as $p): ?>
                                <tr>
                                    <td><?= htmlspecialchars($p['user']['name'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($p['especialidad']) ?></td>
                                    <td><?= htmlspecialchars($p['telefono'] ?? '-') ?></td>
                                    <td>
                                        <form method="POST">
                                            <input type="hidden" name="accion" value="eliminar_profesional">
                                            <input type="hidden" name="profesional_id" value="<?= $p['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm"
                                                onclick="return confirm('¿Eliminar este profesional?')">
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
                <h5 class="card-title"><i class="fas fa-plus-circle me-2 text-primary"></i>Nuevo Servicio</h5>
                <form method="POST" class="row g-3">
                    <input type="hidden" name="accion" value="crear_servicio">
                    <div class="col-md-3">
                        <label class="form-label"><i class="fas fa-user-doctor me-1"></i>Profesional</label>
                        <select name="profesional_id" class="form-select" required>
                            <option value="">Seleccionar...</option>
                            <?php foreach ($profesionales as $p): ?>
                                <option value="<?= $p['id'] ?>">
                                    <?= htmlspecialchars($p['user']['name'] ?? '') ?> - <?= htmlspecialchars($p['especialidad']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label"><i class="fas fa-tag me-1"></i>Nombre</label>
                        <input type="text" name="nombre" class="form-control" required>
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
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-plus me-1"></i>Añadir
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="fas fa-screwdriver-wrench me-2 text-secondary"></i>Servicios</h5>
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th><i class="fas fa-user-doctor me-1"></i>Profesional</th>
                            <th><i class="fas fa-tag me-1"></i>Nombre</th>
                            <th><i class="fas fa-hourglass-half me-1"></i>Duración</th>
                            <th><i class="fas fa-euro-sign me-1"></i>Precio</th>
                            <th><i class="fas fa-gear me-1"></i>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($servicios)): ?>
                            <tr><td colspan="5" class="text-center text-muted">
                                <i class="fas fa-inbox fa-2x mb-2 d-block"></i>No hay servicios
                            </td></tr>
                        <?php else: ?>
                            <?php foreach ($servicios as $s): ?>
                                <tr>
                                    <td><?= htmlspecialchars($s['profesional']['user']['name'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($s['nombre']) ?></td>
                                    <td><i class="fas fa-hourglass-half me-1 text-muted"></i><?= $s['duracion'] ?> min</td>
                                    <td><i class="fas fa-euro-sign me-1 text-muted"></i><?= $s['precio'] ?></td>
                                    <td>
                                        <form method="POST">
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
    <?php endif; ?>

</div>

<!-- Modal confirmación eliminar -->
<div class="modal fade" id="modalConfirmar" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="fas fa-trash me-2"></i>Eliminar cita</h5>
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