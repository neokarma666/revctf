<?php
/**
 * admin/ediciones.php - Panel de Gestión de Ediciones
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

        if ($accion === 'crear_edicion') {
            $nombre = trim($_POST['nombre'] ?? '');
            $codigo_test = strtoupper(trim($_POST['codigo_test'] ?? ''));
            $codigo_ctf = strtoupper(trim($_POST['codigo_ctf'] ?? ''));
            $codigo_informe = strtoupper(trim($_POST['codigo_informe'] ?? ''));
            $fecha_inicio = trim($_POST['fecha_inicio'] ?? '');
            $fecha_fin = trim($_POST['fecha_fin'] ?? '');
            $activa = isset($_POST['activa']) ? 1 : 0;

            if (empty($nombre)) {
                $errores[] = 'El nombre es obligatorio.';
            } else {
                try {
                    db_insert(
                        "INSERT INTO ediciones (nombre, codigo_acceso_test, codigo_acceso_ctf, codigo_acceso_informe, fecha_inicio, fecha_fin, activa)
                         VALUES (?, ?, ?, ?, ?, ?, ?)",
                        [$nombre, $codigo_test, $codigo_ctf, $codigo_informe, $fecha_inicio ?: null, $fecha_fin ?: null, $activa]
                    );

                    $mensaje = "Edición '{$nombre}' creada correctamente";
                    log_message('INFO', "Edición creada: nombre={$nombre}");
                } catch (Exception $e) {
                    log_message('ERROR', "Error creando edición: " . $e->getMessage());
                    $errores[] = 'Error al crear la edición.';
                }
            }
        }

        elseif ($accion === 'editar_edicion') {
            $edicion_id = (int)($_POST['edicion_id'] ?? 0);
            $nombre = trim($_POST['nombre'] ?? '');
            $codigo_test = strtoupper(trim($_POST['codigo_test'] ?? ''));
            $codigo_ctf = strtoupper(trim($_POST['codigo_ctf'] ?? ''));
            $codigo_informe = strtoupper(trim($_POST['codigo_informe'] ?? ''));
            $fecha_inicio = trim($_POST['fecha_inicio'] ?? '');
            $fecha_fin = trim($_POST['fecha_fin'] ?? '');
            $activa = isset($_POST['activa']) ? 1 : 0;

            if ($edicion_id <= 0) {
                $errores[] = 'ID de edición inválido.';
            } elseif (empty($nombre)) {
                $errores[] = 'El nombre es obligatorio.';
            } else {
                try {
                    db_execute(
                        "UPDATE ediciones
                         SET nombre = ?,
                             codigo_acceso_test = ?,
                             codigo_acceso_ctf = ?,
                             codigo_acceso_informe = ?,
                             fecha_inicio = ?,
                             fecha_fin = ?,
                             activa = ?
                         WHERE id = ?",
                        [$nombre, $codigo_test, $codigo_ctf, $codigo_informe, $fecha_inicio ?: null, $fecha_fin ?: null, $activa, $edicion_id]
                    );

                    $mensaje = "Edición actualizada correctamente";
                    log_message('INFO', "Edición editada: id={$edicion_id}");
                } catch (Exception $e) {
                    log_message('ERROR', "Error editando edición: " . $e->getMessage());
                    $errores[] = 'Error al actualizar la edición.';
                }
            }
        }

        elseif ($accion === 'alternar_activa') {
            $edicion_id = (int)($_POST['edicion_id'] ?? 0);

            if ($edicion_id <= 0) {
                $errores[] = 'ID de edición inválido.';
            } else {
                try {
                    // Obtener estado actual
                    $edicion = db_fetch_one("SELECT activa FROM ediciones WHERE id = ?", [$edicion_id]);
                    $nueva_activa = $edicion['activa'] ? 0 : 1;

                    db_execute("UPDATE ediciones SET activa = ? WHERE id = ?", [$nueva_activa, $edicion_id]);

                    $mensaje = "Estado actualizado correctamente";
                    log_message('INFO', "Edición activa alternada: id={$edicion_id}, nueva={$nueva_activa}");
                } catch (Exception $e) {
                    log_message('ERROR', "Error alternando activa: " . $e->getMessage());
                    $errores[] = 'Error al cambiar el estado.';
                }
            }
        }
    }
}

// ============================================================================
// OBTENER DATOS
// ============================================================================

$ediciones = db_fetch_all(
    "SELECT
        e.*,
        COUNT(DISTINCT a.id) as total_alumnos
     FROM ediciones e
     LEFT JOIN alumnos a ON e.id = a.edicion_id AND a.deleted_at IS NULL
     GROUP BY e.id
     ORDER BY e.id DESC"
);

$editar_id = (int)($_GET['editar'] ?? 0);
$edicion_editar = null;

if ($editar_id > 0) {
    $edicion_editar = db_fetch_one("SELECT * FROM ediciones WHERE id = ?", [$editar_id]);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Gestión de Ediciones — Admin OCC</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    * { margin:0; padding:0; box-sizing:border-box; }
    body {
      font-family: 'Inter', sans-serif;
      background: #0a0e14;
      color: #e0e6ed;
      padding: 20px;
    }
    .container { max-width: 1400px; margin: 0 auto; }
    .header {
      background: rgba(255,255,255,0.03);
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 12px;
      padding: 20px;
      margin-bottom: 20px;
    }
    .grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 20px;
    }
    .section {
      background: rgba(255,255,255,0.02);
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 12px;
      padding: 20px;
    }
    .section h2 {
      margin: 0 0 16px 0;
      font-size: 18px;
      color: #1484ff;
    }
    .form-group {
      margin-bottom: 16px;
    }
    label {
      display: block;
      font-size: 13px;
      color: #8b949e;
      margin-bottom: 6px;
    }
    input[type="text"],
    input[type="datetime-local"] {
      width: 100%;
      padding: 10px 12px;
      background: rgba(255,255,255,0.05);
      border: 1px solid rgba(255,255,255,0.2);
      border-radius: 8px;
      color: #fff;
      font-size: 14px;
    }
    .checkbox-group {
      display: flex;
      align-items: center;
      gap: 8px;
    }
    input[type="checkbox"] {
      width: 18px;
      height: 18px;
      cursor: pointer;
    }
    .btn {
      padding: 10px 20px;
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
    .btn-sm { padding: 6px 12px; font-size: 12px; }
    .btn-success {
      background: rgba(61,240,115,0.2);
      color: #3df073;
      border: 1px solid #3df073;
    }
    .btn-success:hover { background: rgba(61,240,115,0.3); }
    .edicion-card {
      background: rgba(255,255,255,0.03);
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 12px;
      padding: 20px;
      margin-bottom: 16px;
    }
    .edicion-card.activa {
      border-left: 4px solid #3df073;
      background: rgba(61,240,115,0.05);
    }
    .edicion-header {
      display: flex;
      justify-content: space-between;
      align-items: start;
      margin-bottom: 12px;
    }
    .edicion-title {
      font-size: 18px;
      font-weight: 700;
      margin-bottom: 4px;
    }
    .edicion-meta {
      font-size: 12px;
      color: #8b949e;
      line-height: 1.6;
    }
    .codigos-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 12px;
      margin: 12px 0;
    }
    .codigo-box {
      background: rgba(255,255,255,0.05);
      padding: 10px;
      border-radius: 6px;
    }
    .codigo-label {
      font-size: 10px;
      color: #8b949e;
      text-transform: uppercase;
      margin-bottom: 4px;
    }
    .codigo-value {
      font-family: monospace;
      font-size: 14px;
      color: #1484ff;
      font-weight: 700;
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
    .badge-inactive {
      background: rgba(255,255,255,0.1);
      color: #8b949e;
    }
    .actions {
      display: flex;
      gap: 8px;
      margin-top: 12px;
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
    @media (max-width: 1024px) {
      .grid { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="header">
      <h1>📅 Gestión de Ediciones</h1>
      <p style="color:#8b949e; margin-top:8px">Crea y configura ediciones del examen</p>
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

    <div class="grid">
      <!-- Formulario Crear/Editar -->
      <div class="section">
        <h2><?= $edicion_editar ? 'Editar Edición' : 'Crear Nueva Edición' ?></h2>

        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="accion" value="<?= $edicion_editar ? 'editar_edicion' : 'crear_edicion' ?>">
          <?php if ($edicion_editar): ?>
            <input type="hidden" name="edicion_id" value="<?= $edicion_editar['id'] ?>">
          <?php endif; ?>

          <div class="form-group">
            <label>Nombre de la Edición *</label>
            <input
              type="text"
              name="nombre"
              value="<?= $edicion_editar ? h($edicion_editar['nombre']) : '' ?>"
              placeholder="Ej: Sesión del 13 de diciembre"
              required
            >
          </div>

          <div class="form-group">
            <label>Código Acceso Test</label>
            <input
              type="text"
              name="codigo_test"
              value="<?= $edicion_editar ? h($edicion_editar['codigo_acceso_test']) : '' ?>"
              placeholder="Ej: TEST_DIC13"
            >
          </div>

          <div class="form-group">
            <label>Código Acceso CTF</label>
            <input
              type="text"
              name="codigo_ctf"
              value="<?= $edicion_editar ? h($edicion_editar['codigo_acceso_ctf']) : '' ?>"
              placeholder="Ej: CTF_DIC13"
            >
          </div>

          <div class="form-group">
            <label>Código Acceso Informe</label>
            <input
              type="text"
              name="codigo_informe"
              value="<?= $edicion_editar ? h($edicion_editar['codigo_acceso_informe']) : '' ?>"
              placeholder="Ej: INFORME_DIC13"
            >
          </div>

          <div class="form-group">
            <label>Fecha Inicio</label>
            <input
              type="datetime-local"
              name="fecha_inicio"
              value="<?= $edicion_editar && $edicion_editar['fecha_inicio'] ? date('Y-m-d\TH:i', strtotime($edicion_editar['fecha_inicio'])) : '' ?>"
            >
          </div>

          <div class="form-group">
            <label>Fecha Fin</label>
            <input
              type="datetime-local"
              name="fecha_fin"
              value="<?= $edicion_editar && $edicion_editar['fecha_fin'] ? date('Y-m-d\TH:i', strtotime($edicion_editar['fecha_fin'])) : '' ?>"
            >
          </div>

          <div class="form-group">
            <div class="checkbox-group">
              <input
                type="checkbox"
                name="activa"
                id="activa"
                <?= $edicion_editar && $edicion_editar['activa'] ? 'checked' : '' ?>
              >
              <label for="activa" style="margin:0; cursor:pointer">Edición activa (visible para alumnos)</label>
            </div>
          </div>

          <div style="display:flex; gap:12px">
            <button type="submit" class="btn">
              <?= $edicion_editar ? 'Actualizar' : 'Crear' ?> Edición
            </button>
            <?php if ($edicion_editar): ?>
              <a href="ediciones.php" class="btn" style="background:rgba(255,255,255,0.1)">
                Cancelar
              </a>
            <?php endif; ?>
          </div>
        </form>
      </div>

      <!-- Lista de Ediciones -->
      <div class="section">
        <h2>Ediciones Registradas</h2>

        <?php if (empty($ediciones)): ?>
          <p style="color:#8b949e; text-align:center; padding:40px 0">
            No hay ediciones creadas aún.
          </p>
        <?php else: ?>
          <?php foreach ($ediciones as $ed): ?>
            <div class="edicion-card <?= $ed['activa'] ? 'activa' : '' ?>">
              <div class="edicion-header">
                <div>
                  <div class="edicion-title"><?= h($ed['nombre']) ?></div>
                  <div class="edicion-meta">
                    <?php if ($ed['activa']): ?>
                      <span class="badge badge-success">✓ Activa</span>
                    <?php else: ?>
                      <span class="badge badge-inactive">Inactiva</span>
                    <?php endif; ?>
                    · <?= $ed['total_alumnos'] ?> alumnos
                  </div>
                </div>
              </div>

              <?php if ($ed['fecha_inicio'] || $ed['fecha_fin']): ?>
                <div style="font-size:12px; color:#8b949e; margin:8px 0">
                  <?php if ($ed['fecha_inicio']): ?>
                    <strong>Inicio:</strong> <?= date('d/m/Y H:i', strtotime($ed['fecha_inicio'])) ?>
                  <?php endif; ?>
                  <?php if ($ed['fecha_fin']): ?>
                    · <strong>Fin:</strong> <?= date('d/m/Y H:i', strtotime($ed['fecha_fin'])) ?>
                  <?php endif; ?>
                </div>
              <?php endif; ?>

              <div class="codigos-grid">
                <div class="codigo-box">
                  <div class="codigo-label">Test</div>
                  <div class="codigo-value"><?= h($ed['codigo_acceso_test'] ?: '—') ?></div>
                </div>
                <div class="codigo-box">
                  <div class="codigo-label">CTF</div>
                  <div class="codigo-value"><?= h($ed['codigo_acceso_ctf'] ?: '—') ?></div>
                </div>
                <div class="codigo-box">
                  <div class="codigo-label">Informe</div>
                  <div class="codigo-value"><?= h($ed['codigo_acceso_informe'] ?: '—') ?></div>
                </div>
              </div>

              <div class="actions">
                <a href="?editar=<?= $ed['id'] ?>" class="btn btn-sm">
                  ✏️ Editar
                </a>
                <form method="post" style="display:inline">
                  <?= csrf_field() ?>
                  <input type="hidden" name="accion" value="alternar_activa">
                  <input type="hidden" name="edicion_id" value="<?= $ed['id'] ?>">
                  <button type="submit" class="btn btn-sm <?= $ed['activa'] ? '' : 'btn-success' ?>">
                    <?= $ed['activa'] ? '🔒 Desactivar' : '✓ Activar' ?>
                  </button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</body>
</html>
