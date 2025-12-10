<?php
/**
 * admin/calificar_ctf.php - Panel de Calificación del CTF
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
// PROCESAR CALIFICACIÓN
// ============================================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        $errores[] = 'Token CSRF inválido.';
    } else {
        $accion = $_POST['accion'] ?? '';

        if ($accion === 'calificar_mision1') {
            $alumno_id = (int)($_POST['alumno_id'] ?? 0);
            $submision_id = (int)($_POST['submision_id'] ?? 0);
            $puntos = (float)($_POST['puntos'] ?? 0);

            // Validar
            if ($alumno_id <= 0 || $submision_id < 1 || $submision_id > 5) {
                $errores[] = 'Datos inválidos.';
            } elseif (!in_array($puntos, [0, 2.5, 5.0])) {
                $errores[] = 'Los puntos deben ser 0, 2.5 o 5.';
            } else {
                try {
                    // Verificar que existe
                    $progreso = db_fetch_one(
                        "SELECT * FROM ctf_progreso
                         WHERE alumno_id = ? AND mision_id = 1 AND submision_id = ?",
                        [$alumno_id, $submision_id]
                    );

                    if (!$progreso) {
                        $errores[] = 'Submisión no encontrada.';
                    } else {
                        // Actualizar
                        db_execute(
                            "UPDATE ctf_progreso
                             SET puntaje_asignado = ?,
                                 estado = ?,
                                 updated_at = NOW()
                             WHERE alumno_id = ? AND mision_id = 1 AND submision_id = ?",
                            [
                                $puntos,
                                $puntos > 0 ? 'completado' : 'bloqueado',
                                $alumno_id,
                                $submision_id
                            ]
                        );

                        // Recalcular nota del CTF
                        recalcular_notas_alumno($alumno_id);

                        $mensaje = "Submisión 1.{$submision_id} calificada: {$puntos} puntos";
                        log_message('INFO', "Mision1 calificada: alumno={$alumno_id}, sub={$submision_id}, puntos={$puntos}");
                    }
                } catch (Exception $e) {
                    log_message('ERROR', "Error calificando Misión 1: " . $e->getMessage());
                    $errores[] = 'Error al calificar la submisión.';
                }
            }
        }

        elseif ($accion === 'calificar_explicacion') {
            $progreso_id = (int)($_POST['progreso_id'] ?? 0);
            $puntos = (float)($_POST['puntos'] ?? 0);
            $comentario = trim($_POST['comentario'] ?? '');

            if ($progreso_id <= 0) {
                $errores[] = 'ID inválido.';
            } elseif (!in_array($puntos, [0, 2.5, 5.0])) {
                $errores[] = 'Los puntos deben ser 0, 2.5 o 5.';
            } else {
                try {
                    $progreso = db_fetch_one("SELECT * FROM ctf_progreso WHERE id = ?", [$progreso_id]);

                    if (!$progreso) {
                        $errores[] = 'Registro no encontrado.';
                    } else {
                        db_execute(
                            "UPDATE ctf_progreso
                             SET puntaje_asignado = ?,
                                 estado = ?,
                                 comentario_profesor = ?,
                                 updated_at = NOW()
                             WHERE id = ?",
                            [
                                $puntos,
                                $puntos > 0 ? 'completado' : 'bloqueado',
                                $comentario,
                                $progreso_id
                            ]
                        );

                        recalcular_notas_alumno($progreso['alumno_id']);

                        $mensaje = "Explicación calificada: {$puntos} puntos";
                        log_message('INFO', "Explicación calificada: id={$progreso_id}, puntos={$puntos}");
                    }
                } catch (Exception $e) {
                    log_message('ERROR', "Error calificando explicación: " . $e->getMessage());
                    $errores[] = 'Error al calificar la explicación.';
                }
            }
        }
    }
}

// ============================================================================
// OBTENER DATOS
// ============================================================================

$filtro_alumno = (int)($_GET['alumno_id'] ?? 0);
$filtro_tipo = $_GET['tipo'] ?? 'pendientes';

// Lista de alumnos que han finalizado el CTF
$alumnos = db_fetch_all(
    "SELECT id, nombre, apellidos, dni, nota_ctf
     FROM alumnos
     WHERE ctf_finalizado_at IS NOT NULL
     ORDER BY apellidos, nombre"
);

// Si hay alumno seleccionado, obtener sus submisiones
$submisiones_mision1 = [];
$explicaciones_pendientes = [];
$alumno_seleccionado = null;

if ($filtro_alumno > 0) {
    $alumno_seleccionado = db_fetch_one(
        "SELECT * FROM alumnos WHERE id = ?",
        [$filtro_alumno]
    );

    // Submisiones Misión 1
    $submisiones_mision1 = db_fetch_all(
        "SELECT * FROM ctf_progreso
         WHERE alumno_id = ? AND mision_id = 1
         ORDER BY submision_id ASC",
        [$filtro_alumno]
    );

    // Explicaciones de misiones 2-3 (intentos agotados)
    $explicaciones_pendientes = db_fetch_all(
        "SELECT * FROM ctf_progreso
         WHERE alumno_id = ?
         AND mision_id IN (2, 3)
         AND estado = 'bloqueado'
         AND texto_explicacion IS NOT NULL
         AND texto_explicacion != ''
         ORDER BY mision_id ASC, submision_id ASC",
        [$filtro_alumno]
    );
}

// Obtener archivo de Misión 1 si existe
$archivo_mision1 = null;
if ($filtro_alumno > 0) {
    $archivo_mision1 = db_fetch_one(
        "SELECT * FROM archivos_entregas
         WHERE alumno_id = ? AND tipo = 'mision1'
         ORDER BY id DESC LIMIT 1",
        [$filtro_alumno]
    );
}

// Estadísticas
$stats = [
    'total_finalizados' => count($alumnos),
    'mision1_pendientes' => (int)db_fetch_value(
        "SELECT COUNT(DISTINCT alumno_id) FROM ctf_progreso
         WHERE mision_id = 1 AND archivo_subido = 1 AND puntaje_asignado = 0"
    ),
    'explicaciones_pendientes' => (int)db_fetch_value(
        "SELECT COUNT(*) FROM ctf_progreso
         WHERE mision_id IN (2,3)
         AND estado = 'bloqueado'
         AND texto_explicacion IS NOT NULL
         AND texto_explicacion != ''
         AND puntaje_asignado = 0"
    )
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Calificar CTF — Admin OCC</title>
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
    .stats-bar {
      display: flex;
      gap: 20px;
      margin-bottom: 20px;
    }
    .stat-box {
      flex: 1;
      background: rgba(255,255,255,0.03);
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 12px;
      padding: 16px;
      text-align: center;
    }
    .stat-value {
      font-size: 32px;
      font-weight: 700;
      color: #1484ff;
      margin-bottom: 4px;
    }
    .stat-label {
      font-size: 12px;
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
    select {
      width: 100%;
      padding: 10px 12px;
      background: rgba(255,255,255,0.05);
      border: 1px solid rgba(255,255,255,0.2);
      border-radius: 8px;
      color: #fff;
      font-size: 14px;
    }
    label {
      display: block;
      font-size: 13px;
      color: #8b949e;
      margin-bottom: 6px;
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
    }
    .btn-success:hover { background: rgba(61,240,115,0.3); }
    .section {
      background: rgba(255,255,255,0.02);
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 12px;
      padding: 20px;
      margin-bottom: 20px;
    }
    .section-title {
      font-size: 18px;
      font-weight: 700;
      margin-bottom: 16px;
      color: #1484ff;
    }
    .download-box {
      background: rgba(20,132,255,0.1);
      border: 1px solid rgba(20,132,255,0.3);
      border-radius: 8px;
      padding: 16px;
      margin-bottom: 20px;
    }
    .submision-row {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 12px;
      background: rgba(255,255,255,0.03);
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 8px;
      margin-bottom: 12px;
    }
    .submision-row.completada {
      border-left: 4px solid #3df073;
      background: rgba(61,240,115,0.05);
    }
    .submision-label {
      font-weight: 600;
      min-width: 100px;
    }
    .form-inline {
      display: flex;
      gap: 8px;
      align-items: center;
      flex: 1;
    }
    .form-inline select {
      width: auto;
      padding: 6px 12px;
    }
    .explicacion-card {
      background: rgba(255,255,255,0.03);
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 8px;
      padding: 16px;
      margin-bottom: 16px;
    }
    .explicacion-card.calificada {
      border-left: 4px solid #3df073;
    }
    .explicacion-text {
      background: rgba(255,255,255,0.05);
      padding: 12px;
      border-radius: 6px;
      margin: 12px 0;
      white-space: pre-wrap;
      font-size: 14px;
      line-height: 1.6;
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
    input[type="text"] {
      width: 100%;
      padding: 8px 12px;
      background: rgba(255,255,255,0.05);
      border: 1px solid rgba(255,255,255,0.2);
      border-radius: 8px;
      color: #fff;
      font-size: 14px;
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="header">
      <h1>🛡️ Calificar CTF</h1>
      <p style="color:#8b949e; margin-top:8px">Revisa submisiones del CTF y califica Misión 1 y explicaciones</p>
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
        <div class="stat-value"><?= $stats['total_finalizados'] ?></div>
        <div class="stat-label">CTF Finalizados</div>
      </div>

      <div class="stat-box">
        <div class="stat-value" style="color:#ffc85a"><?= $stats['mision1_pendientes'] ?></div>
        <div class="stat-label">Misión 1 Pendiente</div>
      </div>

      <div class="stat-box">
        <div class="stat-value" style="color:#ffc85a"><?= $stats['explicaciones_pendientes'] ?></div>
        <div class="stat-label">Explicaciones Pendientes</div>
      </div>
    </div>

    <div class="filters">
      <label for="alumno_select">Selecciona un alumno:</label>
      <select id="alumno_select" onchange="if(this.value) window.location.href='?alumno_id='+this.value">
        <option value="">-- Selecciona un alumno --</option>
        <?php foreach ($alumnos as $al): ?>
          <option value="<?= $al['id'] ?>" <?= $filtro_alumno === (int)$al['id'] ? 'selected' : '' ?>>
            <?= h($al['apellidos'] . ', ' . $al['nombre']) ?> (<?= h($al['dni']) ?>) - Nota actual: <?= number_format($al['nota_ctf'], 1) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <?php if (!$alumno_seleccionado): ?>
      <div class="empty-state">
        <div style="font-size:64px; margin-bottom:20px">🔍</div>
        <h2 style="margin-bottom:10px">Selecciona un alumno</h2>
        <p>Elige un alumno del menú desplegable para revisar sus submisiones del CTF.</p>
      </div>
    <?php else: ?>
      <!-- INFORMACIÓN DEL ALUMNO -->
      <div class="section">
        <h2 style="margin:0 0 12px 0; font-size:20px">
          Alumno: <?= h($alumno_seleccionado['nombre'] . ' ' . $alumno_seleccionado['apellidos']) ?>
        </h2>
        <div style="color:#8b949e; font-size:14px">
          <strong>DNI:</strong> <?= h($alumno_seleccionado['dni']) ?> |
          <strong>Nota CTF actual:</strong> <?= number_format($alumno_seleccionado['nota_ctf'], 2) ?> / 75
        </div>
      </div>

      <!-- MISIÓN 1: ARCHIVO SUBIDO -->
      <?php if ($archivo_mision1): ?>
        <div class="section">
          <div class="section-title">📄 Misión 1: Operación BLACK WALLET</div>

          <div class="download-box">
            <div style="display:flex; justify-content:space-between; align-items:center">
              <div>
                <strong>Archivo subido:</strong> <?= h($archivo_mision1['nombre_original']) ?><br>
                <span style="font-size:12px; color:#8b949e">
                  Subido el <?= date('d/m/Y H:i', strtotime($archivo_mision1['subida_at'])) ?>
                </span>
              </div>
              <a href="../<?= h($archivo_mision1['ruta_archivo']) ?>" download class="btn btn-success">
                📥 Descargar
              </a>
            </div>
          </div>

          <p style="margin-bottom:16px; color:#8b949e; font-size:14px">
            Este archivo contiene las 5 submisiones de la Misión 1. Revísalo y califica cada una individualmente:
          </p>

          <?php foreach ($submisiones_mision1 as $sub): ?>
            <div class="submision-row <?= $sub['puntaje_asignado'] > 0 ? 'completada' : '' ?>">
              <div class="submision-label">
                Submisión 1.<?= $sub['submision_id'] ?>
              </div>

              <?php if ($sub['puntaje_asignado'] > 0): ?>
                <div style="flex:1; color:#3df073; font-weight:600">
                  ✓ Calificada: <?= number_format($sub['puntaje_asignado'], 1) ?> puntos
                </div>
              <?php else: ?>
                <form method="post" class="form-inline">
                  <?= csrf_field() ?>
                  <input type="hidden" name="accion" value="calificar_mision1">
                  <input type="hidden" name="alumno_id" value="<?= $filtro_alumno ?>">
                  <input type="hidden" name="submision_id" value="<?= $sub['submision_id'] ?>">

                  <select name="puntos" required>
                    <option value="">Calificar...</option>
                    <option value="5">5 puntos (Correcto completo)</option>
                    <option value="2.5">2.5 puntos (Correcto con ayuda)</option>
                    <option value="0">0 puntos (Incorrecto)</option>
                  </select>

                  <button type="submit" class="btn btn-sm">Guardar</button>
                </form>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="section">
          <div class="section-title">📄 Misión 1</div>
          <div style="padding:20px; text-align:center; color:#8b949e">
            Este alumno no ha subido el archivo de la Misión 1.
          </div>
        </div>
      <?php endif; ?>

      <!-- EXPLICACIONES DE MISIONES 2-3 -->
      <?php if (!empty($explicaciones_pendientes)): ?>
        <div class="section">
          <div class="section-title">💬 Explicaciones de Intentos Agotados (Misiones 2-3)</div>

          <p style="margin-bottom:16px; color:#8b949e; font-size:14px">
            El alumno agotó los 5 intentos en estas submisiones y escribió una explicación. Revísalas y califícalas:
          </p>

          <?php foreach ($explicaciones_pendientes as $exp): ?>
            <div class="explicacion-card <?= $exp['puntaje_asignado'] > 0 ? 'calificada' : '' ?>">
              <div style="margin-bottom:12px">
                <strong>Misión <?= $exp['mision_id'] ?> - Submisión <?= $exp['mision_id'] ?>.<?= $exp['submision_id'] ?></strong>
                <?php if ($exp['puntaje_asignado'] > 0): ?>
                  <span class="badge badge-success" style="margin-left:8px">
                    ✓ <?= number_format($exp['puntaje_asignado'], 1) ?> pts
                  </span>
                <?php else: ?>
                  <span class="badge badge-warning" style="margin-left:8px">Pendiente</span>
                <?php endif; ?>
              </div>

              <div class="explicacion-text">
                <?= h($exp['texto_explicacion']) ?>
              </div>

              <?php if ($exp['puntaje_asignado'] == 0): ?>
                <form method="post">
                  <?= csrf_field() ?>
                  <input type="hidden" name="accion" value="calificar_explicacion">
                  <input type="hidden" name="progreso_id" value="<?= $exp['id'] ?>">

                  <div style="display:flex; gap:12px; align-items:end; margin-top:12px">
                    <div style="flex:1">
                      <label>Puntos:</label>
                      <select name="puntos" required>
                        <option value="">Selecciona...</option>
                        <option value="5">5 puntos (Explicación excelente)</option>
                        <option value="2.5">2.5 puntos (Explicación aceptable)</option>
                        <option value="0">0 puntos (Explicación insuficiente)</option>
                      </select>
                    </div>

                    <div style="flex:2">
                      <label>Comentario (opcional):</label>
                      <input type="text" name="comentario" placeholder="Comentario para el alumno...">
                    </div>

                    <button type="submit" class="btn">Calificar</button>
                  </div>
                </form>
              <?php else: ?>
                <div style="margin-top:12px; padding-top:12px; border-top:1px solid rgba(255,255,255,0.1); font-size:13px; color:#8b949e">
                  Calificada con <?= number_format($exp['puntaje_asignado'], 1) ?> puntos
                  <?php if (!empty($exp['comentario_profesor'])): ?>
                    <div style="margin-top:8px; font-style:italic">
                      💬 <?= h($exp['comentario_profesor']) ?>
                    </div>
                  <?php endif; ?>
                </div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="section">
          <div class="section-title">💬 Explicaciones de Misiones 2-3</div>
          <div style="padding:20px; text-align:center; color:#8b949e">
            No hay explicaciones pendientes para este alumno.
          </div>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</body>
</html>
