<?php
/**
 * admin/alumnos.php - Panel de Gestión de Alumnos
 * Sistema v2.0
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

init_session();
require_admin('login.php');

$pdo = get_db();

$mensaje = '';
$errores = [];

// ============================================================================
// PROCESAR ACCIONES
// ============================================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        $errores[] = 'Token CSRF inválido.';
    } else {
        $accion = $_POST['accion'] ?? '';

        if ($accion === 'eliminar_alumno') {
            $alumno_id = (int)($_POST['alumno_id'] ?? 0);

            if ($alumno_id <= 0) {
                $errores[] = 'ID de alumno inválido.';
            } else {
                try {
                    // Soft delete
                    db_execute(
                        "UPDATE alumnos SET deleted_at = NOW() WHERE id = ?",
                        [$alumno_id]
                    );

                    $mensaje = "Alumno eliminado correctamente";
                    log_message('INFO', "Alumno eliminado: id={$alumno_id}");
                } catch (Exception $e) {
                    log_message('ERROR', "Error eliminando alumno: " . $e->getMessage());
                    $errores[] = 'Error al eliminar el alumno.';
                }
            }
        }

        elseif ($accion === 'resetear_pin') {
            $alumno_id = (int)($_POST['alumno_id'] ?? 0);
            $nuevo_pin = trim($_POST['nuevo_pin'] ?? '');

            if ($alumno_id <= 0) {
                $errores[] = 'ID de alumno inválido.';
            } elseif (!preg_match('/^\d{4}$/', $nuevo_pin)) {
                $errores[] = 'El PIN debe tener 4 dígitos numéricos.';
            } else {
                try {
                    $pin_hash = password_hash($nuevo_pin, PASSWORD_ARGON2ID);
                    db_execute(
                        "UPDATE alumnos SET pin_hash = ? WHERE id = ?",
                        [$pin_hash, $alumno_id]
                    );

                    $mensaje = "PIN reseteado correctamente a: {$nuevo_pin}";
                    log_message('INFO', "PIN reseteado: alumno={$alumno_id}");
                } catch (Exception $e) {
                    log_message('ERROR', "Error reseteando PIN: " . $e->getMessage());
                    $errores[] = 'Error al resetear el PIN.';
                }
            }
        }
    }
}

// ============================================================================
// OBTENER DATOS
// ============================================================================

$filtro_edicion = (int)($_GET['edicion_id'] ?? 0);
$filtro_fase = $_GET['fase'] ?? 'todos';
$busqueda = trim($_GET['q'] ?? '');

// Lista de ediciones para el filtro
$ediciones = db_fetch_all("SELECT id, nombre FROM ediciones ORDER BY id DESC");

// Construir consulta
$where_clauses = ["deleted_at IS NULL"];
$params = [];

if ($filtro_edicion > 0) {
    $where_clauses[] = "edicion_id = ?";
    $params[] = $filtro_edicion;
}

if ($filtro_fase === 'test') {
    $where_clauses[] = "test_iniciado_at IS NOT NULL AND test_finalizado_at IS NULL";
} elseif ($filtro_fase === 'ctf') {
    $where_clauses[] = "ctf_iniciado_at IS NOT NULL AND ctf_finalizado_at IS NULL";
} elseif ($filtro_fase === 'informe') {
    $where_clauses[] = "informe_iniciado_at IS NOT NULL AND informe_finalizado_at IS NULL";
} elseif ($filtro_fase === 'finalizados') {
    $where_clauses[] = "informe_finalizado_at IS NOT NULL";
}

if (!empty($busqueda)) {
    $where_clauses[] = "(nombre LIKE ? OR apellidos LIKE ? OR dni LIKE ? OR email LIKE ?)";
    $search_term = "%{$busqueda}%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

$where_sql = implode(' AND ', $where_clauses);

// Obtener alumnos
$alumnos = db_fetch_all(
    "SELECT
        a.*,
        e.nombre as edicion_nombre
     FROM alumnos a
     INNER JOIN ediciones e ON a.edicion_id = e.id
     WHERE {$where_sql}
     ORDER BY a.apellidos ASC, a.nombre ASC",
    $params
);

// Estadísticas
$stats = [
    'total' => (int)db_fetch_value("SELECT COUNT(*) FROM alumnos WHERE deleted_at IS NULL"),
    'en_test' => (int)db_fetch_value(
        "SELECT COUNT(*) FROM alumnos WHERE test_iniciado_at IS NOT NULL AND test_finalizado_at IS NULL"
    ),
    'en_ctf' => (int)db_fetch_value(
        "SELECT COUNT(*) FROM alumnos WHERE ctf_iniciado_at IS NOT NULL AND ctf_finalizado_at IS NULL"
    ),
    'en_informe' => (int)db_fetch_value(
        "SELECT COUNT(*) FROM alumnos WHERE informe_iniciado_at IS NOT NULL AND informe_finalizado_at IS NULL"
    ),
    'finalizados' => (int)db_fetch_value(
        "SELECT COUNT(*) FROM alumnos WHERE informe_finalizado_at IS NOT NULL"
    )
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Gestión de Alumnos — Admin OCC</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    * { margin:0; padding:0; box-sizing:border-box; }
    body {
      font-family: 'Inter', sans-serif;
      background: #0a0e14;
      color: #e0e6ed;
      padding: 20px;
    }
    .container { max-width: 1600px; margin: 0 auto; }
    .header {
      background: rgba(255,255,255,0.03);
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 12px;
      padding: 20px;
      margin-bottom: 20px;
    }
    .stats-bar {
      display: grid;
      grid-template-columns: repeat(5, 1fr);
      gap: 16px;
      margin-bottom: 20px;
    }
    .stat-box {
      background: rgba(255,255,255,0.03);
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 12px;
      padding: 16px;
      text-align: center;
    }
    .stat-value {
      font-size: 28px;
      font-weight: 700;
      color: #1484ff;
      margin-bottom: 4px;
    }
    .stat-label {
      font-size: 11px;
      color: #8b949e;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    .filters {
      background: rgba(255,255,255,0.03);
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 12px;
      padding: 20px;
      margin-bottom: 20px;
    }
    .filter-row {
      display: flex;
      gap: 16px;
      align-items: center;
      flex-wrap: wrap;
    }
    label {
      font-size: 13px;
      color: #8b949e;
      margin-right: 8px;
    }
    select, input[type="text"] {
      padding: 8px 12px;
      background: rgba(255,255,255,0.05);
      border: 1px solid rgba(255,255,255,0.2);
      border-radius: 8px;
      color: #fff;
      font-size: 14px;
    }
    .btn {
      padding: 8px 16px;
      background: #1484ff;
      border: none;
      border-radius: 8px;
      color: #fff;
      font-size: 14px;
      font-weight: 600;
      cursor: pointer;
      text-decoration: none;
      display: inline-block;
    }
    .btn:hover { background: #0066dd; }
    .btn-sm { padding: 4px 10px; font-size: 12px; }
    .btn-danger {
      background: rgba(255,90,90,0.2);
      color: #ff5a5a;
      border: 1px solid #ff5a5a;
    }
    .btn-danger:hover { background: rgba(255,90,90,0.3); }
    .table-container {
      background: rgba(255,255,255,0.02);
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 12px;
      overflow: hidden;
    }
    table {
      width: 100%;
      border-collapse: collapse;
    }
    th {
      background: rgba(255,255,255,0.05);
      padding: 12px;
      text-align: left;
      font-size: 12px;
      color: #8b949e;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      border-bottom: 1px solid rgba(255,255,255,0.1);
    }
    td {
      padding: 12px;
      border-bottom: 1px solid rgba(255,255,255,0.05);
      font-size: 13px;
    }
    tr:hover {
      background: rgba(255,255,255,0.02);
    }
    .badge {
      display: inline-block;
      padding: 4px 8px;
      border-radius: 4px;
      font-size: 11px;
      font-weight: 700;
    }
    .badge-success {
      background: rgba(61,240,115,0.2);
      color: #3df073;
    }
    .badge-warning {
      background: rgba(255,200,90,0.2);
      color: #ffc85a;
    }
    .badge-info {
      background: rgba(20,132,255,0.2);
      color: #1484ff;
    }
    .actions {
      display: flex;
      gap: 6px;
    }
    .alert {
      padding: 12px;
      border-radius: 8px;
      margin-bottom: 20px;
      font-size: 14px;
    }
    .alert-success {
      background: rgba(61,240,115,0.1);
      border-left: 4px solid #3df073;
      color: #a0f0c3;
    }
    .alert-error {
      background: rgba(255,90,90,0.1);
      border-left: 4px solid #ff5a5a;
      color: #ffb3b3;
    }
    .empty-state {
      text-align: center;
      padding: 60px 20px;
      color: #8b949e;
    }
    .modal {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0,0,0,0.8);
      z-index: 1000;
      align-items: center;
      justify-content: center;
    }
    .modal.active { display: flex; }
    .modal-content {
      background: #1a1f2e;
      border-radius: 12px;
      padding: 24px;
      max-width: 400px;
      width: 90%;
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="header">
      <h1>👥 Gestión de Alumnos</h1>
      <p style="color:#8b949e; margin-top:8px">Administra los alumnos registrados en el sistema</p>
      <a href="index.php" style="color:#1484ff; text-decoration:none; font-size:13px">← Volver al panel</a>
    </div>

    <?php if ($mensaje): ?>
      <div class="alert alert-success">
        ✓ <?= h($mensaje) ?>
      </div>
    <?php endif; ?>

    <?php if ($errores): ?>
      <div class="alert alert-error">
        <?php foreach ($errores as $e): ?>
          <div>⚠ <?= h($e) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="stats-bar">
      <div class="stat-box">
        <div class="stat-value"><?= $stats['total'] ?></div>
        <div class="stat-label">Total</div>
      </div>
      <div class="stat-box">
        <div class="stat-value" style="color:#ffc85a"><?= $stats['en_test'] ?></div>
        <div class="stat-label">En Test</div>
      </div>
      <div class="stat-box">
        <div class="stat-value" style="color:#ffc85a"><?= $stats['en_ctf'] ?></div>
        <div class="stat-label">En CTF</div>
      </div>
      <div class="stat-box">
        <div class="stat-value" style="color:#ffc85a"><?= $stats['en_informe'] ?></div>
        <div class="stat-label">En Informe</div>
      </div>
      <div class="stat-box">
        <div class="stat-value" style="color:#3df073"><?= $stats['finalizados'] ?></div>
        <div class="stat-label">Finalizados</div>
      </div>
    </div>

    <div class="filters">
      <form method="get" class="filter-row">
        <div>
          <label>Edición:</label>
          <select name="edicion_id" onchange="this.form.submit()">
            <option value="0">Todas</option>
            <?php foreach ($ediciones as $ed): ?>
              <option value="<?= $ed['id'] ?>" <?= $filtro_edicion === (int)$ed['id'] ? 'selected' : '' ?>>
                <?= h($ed['nombre']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label>Fase:</label>
          <select name="fase" onchange="this.form.submit()">
            <option value="todos" <?= $filtro_fase === 'todos' ? 'selected' : '' ?>>Todos</option>
            <option value="test" <?= $filtro_fase === 'test' ? 'selected' : '' ?>>En Test</option>
            <option value="ctf" <?= $filtro_fase === 'ctf' ? 'selected' : '' ?>>En CTF</option>
            <option value="informe" <?= $filtro_fase === 'informe' ? 'selected' : '' ?>>En Informe</option>
            <option value="finalizados" <?= $filtro_fase === 'finalizados' ? 'selected' : '' ?>>Finalizados</option>
          </select>
        </div>

        <div style="flex:1">
          <label>Buscar:</label>
          <input type="text" name="q" value="<?= h($busqueda) ?>" placeholder="Nombre, DNI, email...">
        </div>

        <button type="submit" class="btn">Filtrar</button>
        <a href="alumnos.php" class="btn" style="background:rgba(255,255,255,0.1)">Limpiar</a>
      </form>
    </div>

    <?php if (empty($alumnos)): ?>
      <div class="empty-state">
        <div style="font-size:64px; margin-bottom:20px">👤</div>
        <h2 style="margin-bottom:10px">No se encontraron alumnos</h2>
        <p>No hay alumnos con los filtros seleccionados.</p>
      </div>
    <?php else: ?>
      <div class="table-container">
        <table>
          <thead>
            <tr>
              <th>Alumno</th>
              <th>DNI</th>
              <th>Email</th>
              <th>Edición</th>
              <th>Progreso</th>
              <th>Test</th>
              <th>CTF</th>
              <th>Informe</th>
              <th>Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($alumnos as $al): ?>
              <tr>
                <td>
                  <strong><?= h($al['apellidos'] . ', ' . $al['nombre']) ?></strong>
                </td>
                <td><?= h($al['dni']) ?></td>
                <td style="font-size:12px"><?= h($al['email']) ?></td>
                <td>
                  <span class="badge badge-info"><?= h($al['edicion_nombre']) ?></span>
                </td>
                <td>
                  <?php
                  if ($al['informe_finalizado_at']):
                    echo '<span class="badge badge-success">Finalizado</span>';
                  elseif ($al['informe_iniciado_at']):
                    echo '<span class="badge badge-warning">Informe</span>';
                  elseif ($al['ctf_iniciado_at']):
                    echo '<span class="badge badge-warning">CTF</span>';
                  elseif ($al['test_iniciado_at']):
                    echo '<span class="badge badge-warning">Test</span>';
                  else:
                    echo '<span class="badge badge-info">Inicio</span>';
                  endif;
                  ?>
                </td>
                <td><?= number_format($al['nota_test'], 1) ?>/80</td>
                <td><?= number_format($al['nota_ctf'], 1) ?>/75</td>
                <td><?= h(ucfirst($al['nota_informe'])) ?></td>
                <td>
                  <div class="actions">
                    <button onclick="resetearPIN(<?= $al['id'] ?>, '<?= h($al['nombre']) ?>')" class="btn btn-sm">
                      🔑 PIN
                    </button>
                    <button onclick="confirmarEliminacion(<?= $al['id'] ?>, '<?= h($al['nombre']) ?>')" class="btn btn-sm btn-danger">
                      🗑️
                    </button>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <!-- Modal Reset PIN -->
  <div id="modalPIN" class="modal">
    <div class="modal-content">
      <h3 style="margin:0 0 16px 0">Resetear PIN</h3>
      <form method="post" id="formPIN">
        <?= csrf_field() ?>
        <input type="hidden" name="accion" value="resetear_pin">
        <input type="hidden" name="alumno_id" id="pin_alumno_id">

        <p style="margin-bottom:16px; color:#8b949e; font-size:14px">
          Alumno: <strong id="pin_alumno_nombre"></strong>
        </p>

        <label style="display:block; margin-bottom:6px">Nuevo PIN (4 dígitos):</label>
        <input type="text" name="nuevo_pin" pattern="\d{4}" maxlength="4" required style="width:100%; margin-bottom:16px">

        <div style="display:flex; gap:12px">
          <button type="submit" class="btn">Resetear</button>
          <button type="button" onclick="cerrarModal('modalPIN')" class="btn" style="background:rgba(255,255,255,0.1)">
            Cancelar
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Eliminar -->
  <div id="modalEliminar" class="modal">
    <div class="modal-content">
      <h3 style="margin:0 0 16px 0">Confirmar Eliminación</h3>
      <form method="post" id="formEliminar">
        <?= csrf_field() ?>
        <input type="hidden" name="accion" value="eliminar_alumno">
        <input type="hidden" name="alumno_id" id="eliminar_alumno_id">

        <p style="margin-bottom:16px; color:#8b949e; font-size:14px">
          ¿Estás seguro de eliminar al alumno <strong id="eliminar_alumno_nombre"></strong>?
        </p>

        <div style="display:flex; gap:12px">
          <button type="submit" class="btn btn-danger">Eliminar</button>
          <button type="button" onclick="cerrarModal('modalEliminar')" class="btn" style="background:rgba(255,255,255,0.1)">
            Cancelar
          </button>
        </div>
      </form>
    </div>
  </div>

  <script>
    function resetearPIN(id, nombre) {
      document.getElementById('pin_alumno_id').value = id;
      document.getElementById('pin_alumno_nombre').textContent = nombre;
      document.getElementById('modalPIN').classList.add('active');
    }

    function confirmarEliminacion(id, nombre) {
      document.getElementById('eliminar_alumno_id').value = id;
      document.getElementById('eliminar_alumno_nombre').textContent = nombre;
      document.getElementById('modalEliminar').classList.add('active');
    }

    function cerrarModal(id) {
      document.getElementById(id).classList.remove('active');
    }
  </script>
</body>
</html>
