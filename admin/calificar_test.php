<?php
/**
 * admin/calificar_test.php - Panel de Calificación del Test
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

        if ($accion === 'calificar_corta') {
            $respuesta_id = (int)($_POST['respuesta_id'] ?? 0);
            $puntos = (float)($_POST['puntos'] ?? 0);
            $comentario = trim($_POST['comentario'] ?? '');

            if ($respuesta_id <= 0) {
                $errores[] = 'ID de respuesta inválido.';
            } else {
                try {
                    // Obtener datos de la respuesta
                    $respuesta = db_fetch_one(
                        "SELECT rt.*, pt.puntos as puntos_max, pt.enunciado, a.nombre, a.apellidos
                         FROM respuestas_test rt
                         INNER JOIN preguntas_test pt ON rt.pregunta_id = pt.id
                         INNER JOIN alumnos a ON rt.alumno_id = a.id
                         WHERE rt.id = ?",
                        [$respuesta_id]
                    );

                    if (!$respuesta) {
                        $errores[] = 'Respuesta no encontrada.';
                    } else {
                        // Validar puntos
                        $puntos_max = (float)$respuesta['puntos_max'];
                        if ($puntos < 0 || $puntos > $puntos_max) {
                            $errores[] = "Los puntos deben estar entre 0 y {$puntos_max}.";
                        } else {
                            // Actualizar respuesta
                            db_execute(
                                "UPDATE respuestas_test
                                 SET puntos_obtenidos = ?,
                                     revisada = 1,
                                     comentario_profesor = ?,
                                     revisada_at = NOW(),
                                     revisada_por = ?
                                 WHERE id = ?",
                                [$puntos, $comentario, $_SESSION['admin_user'] ?? 'admin', $respuesta_id]
                            );

                            // Recalcular notas del alumno
                            recalcular_notas_alumno($respuesta['alumno_id']);

                            $mensaje = "Respuesta calificada: {$puntos} / {$puntos_max} puntos";
                            log_message('INFO', "Respuesta corta calificada: id={$respuesta_id}, puntos={$puntos}");
                        }
                    }
                } catch (Exception $e) {
                    log_message('ERROR', "Error calificando respuesta corta: " . $e->getMessage());
                    $errores[] = 'Error al calificar la respuesta.';
                }
            }
        }

        elseif ($accion === 'override_test') {
            $respuesta_id = (int)($_POST['respuesta_id'] ?? 0);
            $puntos = (float)($_POST['puntos'] ?? 0);
            $comentario = trim($_POST['comentario'] ?? '');

            if ($respuesta_id <= 0) {
                $errores[] = 'ID de respuesta inválido.';
            } else {
                try {
                    $respuesta = db_fetch_one(
                        "SELECT rt.*, pt.puntos as puntos_max
                         FROM respuestas_test rt
                         INNER JOIN preguntas_test pt ON rt.pregunta_id = pt.id
                         WHERE rt.id = ?",
                        [$respuesta_id]
                    );

                    if (!$respuesta) {
                        $errores[] = 'Respuesta no encontrada.';
                    } else {
                        $puntos_max = (float)$respuesta['puntos_max'];
                        if ($puntos < 0 || $puntos > $puntos_max) {
                            $errores[] = "Los puntos deben estar entre 0 y {$puntos_max}.";
                        } else {
                            db_execute(
                                "UPDATE respuestas_test
                                 SET puntos_obtenidos = ?,
                                     revisada = 1,
                                     comentario_profesor = ?,
                                     revisada_at = NOW(),
                                     revisada_por = ?
                                 WHERE id = ?",
                                [$puntos, $comentario, $_SESSION['admin_user'] ?? 'admin', $respuesta_id]
                            );

                            recalcular_notas_alumno($respuesta['alumno_id']);

                            $mensaje = "Puntuación modificada manualmente";
                            log_message('INFO', "Override test: respuesta_id={$respuesta_id}, puntos={$puntos}");
                        }
                    }
                } catch (Exception $e) {
                    log_message('ERROR', "Error en override: " . $e->getMessage());
                    $errores[] = 'Error al modificar la puntuación.';
                }
            }
        }
    }
}

// ============================================================================
// OBTENER DATOS
// ============================================================================

// Filtros
$filtro_tipo = $_GET['tipo'] ?? 'pendientes';
$filtro_alumno = (int)($_GET['alumno_id'] ?? 0);

// Lista de alumnos que han finalizado el test
$alumnos = db_fetch_all(
    "SELECT id, nombre, apellidos, dni
     FROM alumnos
     WHERE test_finalizado_at IS NOT NULL
     ORDER BY apellidos, nombre"
);

// Construir consulta según filtros
$where_clauses = ["pt.tipo = 'corta'"];
$params = [];

if ($filtro_tipo === 'pendientes') {
    $where_clauses[] = "rt.requiere_revision = 1";
    $where_clauses[] = "rt.revisada = 0";
} elseif ($filtro_tipo === 'revisadas') {
    $where_clauses[] = "rt.revisada = 1";
}

if ($filtro_alumno > 0) {
    $where_clauses[] = "rt.alumno_id = ?";
    $params[] = $filtro_alumno;
}

$where_sql = implode(' AND ', $where_clauses);

// Obtener respuestas cortas
$respuestas_cortas = db_fetch_all(
    "SELECT
        rt.id,
        rt.alumno_id,
        rt.pregunta_id,
        rt.respuesta,
        rt.puntos_obtenidos,
        rt.revisada,
        rt.comentario_profesor,
        rt.revisada_at,
        rt.revisada_por,
        pt.enunciado,
        pt.puntos as puntos_max,
        pt.respuesta_modelo,
        a.nombre,
        a.apellidos,
        a.dni
     FROM respuestas_test rt
     INNER JOIN preguntas_test pt ON rt.pregunta_id = pt.id
     INNER JOIN alumnos a ON rt.alumno_id = a.id
     WHERE {$where_sql}
     ORDER BY rt.revisada ASC, a.apellidos ASC, a.nombre ASC, pt.orden_importacion ASC",
    $params
);

// Estadísticas
$stats = [
    'total_cortas' => (int)db_fetch_value(
        "SELECT COUNT(*) FROM respuestas_test rt
         INNER JOIN preguntas_test pt ON rt.pregunta_id = pt.id
         WHERE pt.tipo = 'corta'"
    ),
    'pendientes' => (int)db_fetch_value(
        "SELECT COUNT(*) FROM respuestas_test rt
         INNER JOIN preguntas_test pt ON rt.pregunta_id = pt.id
         WHERE pt.tipo = 'corta' AND rt.requiere_revision = 1 AND rt.revisada = 0"
    ),
    'revisadas' => (int)db_fetch_value(
        "SELECT COUNT(*) FROM respuestas_test rt
         INNER JOIN preguntas_test pt ON rt.pregunta_id = pt.id
         WHERE pt.tipo = 'corta' AND rt.revisada = 1"
    )
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Calificar Test — Admin OCC</title>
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
    .filter-group {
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
    select {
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
    .btn-secondary {
      background: rgba(255,255,255,0.1);
    }
    .btn-secondary:hover { background: rgba(255,255,255,0.15); }
    .respuesta-card {
      background: rgba(255,255,255,0.02);
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 12px;
      padding: 20px;
      margin-bottom: 20px;
    }
    .respuesta-card.revisada {
      border-left: 4px solid #3df073;
      background: rgba(61,240,115,0.05);
    }
    .respuesta-card.pendiente {
      border-left: 4px solid #ffc85a;
    }
    .respuesta-header {
      display: flex;
      justify-content: space-between;
      align-items: start;
      margin-bottom: 16px;
    }
    .alumno-info {
      font-size: 14px;
    }
    .alumno-nombre {
      font-weight: 700;
      color: #fff;
      margin-bottom: 4px;
    }
    .alumno-dni {
      color: #8b949e;
      font-size: 12px;
    }
    .enunciado {
      background: rgba(20,132,255,0.1);
      border-left: 3px solid #1484ff;
      padding: 12px;
      border-radius: 6px;
      margin-bottom: 12px;
      font-size: 14px;
      line-height: 1.6;
    }
    .respuesta-alumno {
      background: rgba(255,255,255,0.05);
      padding: 12px;
      border-radius: 6px;
      margin-bottom: 12px;
      font-size: 14px;
      line-height: 1.6;
      white-space: pre-wrap;
    }
    .respuesta-modelo {
      background: rgba(61,240,115,0.1);
      border-left: 3px solid #3df073;
      padding: 12px;
      border-radius: 6px;
      margin-bottom: 12px;
      font-size: 13px;
      line-height: 1.6;
    }
    .form-calificar {
      display: flex;
      gap: 12px;
      align-items: end;
      margin-top: 16px;
    }
    .form-group {
      flex: 1;
    }
    .form-group label {
      display: block;
      margin-bottom: 4px;
    }
    input[type="number"],
    input[type="text"] {
      width: 100%;
      padding: 8px 12px;
      background: rgba(255,255,255,0.05);
      border: 1px solid rgba(255,255,255,0.2);
      border-radius: 8px;
      color: #fff;
      font-size: 14px;
    }
    textarea {
      width: 100%;
      padding: 8px 12px;
      background: rgba(255,255,255,0.05);
      border: 1px solid rgba(255,255,255,0.2);
      border-radius: 8px;
      color: #fff;
      font-size: 14px;
      resize: vertical;
      min-height: 60px;
    }
    .revision-info {
      margin-top: 12px;
      padding-top: 12px;
      border-top: 1px solid rgba(255,255,255,0.1);
      font-size: 12px;
      color: #8b949e;
    }
    .comentario-profesor {
      background: rgba(61,240,115,0.1);
      padding: 10px;
      border-radius: 6px;
      margin-top: 8px;
      font-size: 13px;
      font-style: italic;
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
  </style>
</head>
<body>
  <div class="container">
    <div class="header">
      <h1>📝 Calificar Test</h1>
      <p style="color:#8b949e; margin-top:8px">Revisa y califica preguntas cortas</p>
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
        <div class="stat-value"><?= $stats['total_cortas'] ?></div>
        <div class="stat-label">Total Respuestas</div>
      </div>

      <div class="stat-box">
        <div class="stat-value" style="color:#ffc85a"><?= $stats['pendientes'] ?></div>
        <div class="stat-label">Pendientes</div>
      </div>

      <div class="stat-box">
        <div class="stat-value" style="color:#3df073"><?= $stats['revisadas'] ?></div>
        <div class="stat-label">Revisadas</div>
      </div>
    </div>

    <div class="filters">
      <form method="get" class="filter-group">
        <div>
          <label>Mostrar:</label>
          <select name="tipo" onchange="this.form.submit()">
            <option value="pendientes" <?= $filtro_tipo === 'pendientes' ? 'selected' : '' ?>>Pendientes</option>
            <option value="todas" <?= $filtro_tipo === 'todas' ? 'selected' : '' ?>>Todas</option>
            <option value="revisadas" <?= $filtro_tipo === 'revisadas' ? 'selected' : '' ?>>Revisadas</option>
          </select>
        </div>

        <div>
          <label>Alumno:</label>
          <select name="alumno_id" onchange="this.form.submit()">
            <option value="0">Todos</option>
            <?php foreach ($alumnos as $al): ?>
              <option value="<?= $al['id'] ?>" <?= $filtro_alumno === (int)$al['id'] ? 'selected' : '' ?>>
                <?= h($al['apellidos'] . ', ' . $al['nombre']) ?> (<?= h($al['dni']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <button type="submit" class="btn btn-secondary">Aplicar</button>
      </form>
    </div>

    <?php if (empty($respuestas_cortas)): ?>
      <div class="empty-state">
        <div style="font-size:64px; margin-bottom:20px">✅</div>
        <h2 style="margin-bottom:10px">No hay respuestas para revisar</h2>
        <p>Todas las respuestas cortas han sido calificadas o no hay datos con los filtros seleccionados.</p>
      </div>
    <?php else: ?>
      <?php foreach ($respuestas_cortas as $resp): ?>
        <div class="respuesta-card <?= $resp['revisada'] ? 'revisada' : 'pendiente' ?>">
          <div class="respuesta-header">
            <div class="alumno-info">
              <div class="alumno-nombre">
                <?= h($resp['nombre'] . ' ' . $resp['apellidos']) ?>
              </div>
              <div class="alumno-dni">DNI: <?= h($resp['dni']) ?></div>
            </div>
            <div style="text-align:right">
              <?php if ($resp['revisada']): ?>
                <span style="color:#3df073; font-weight:600">
                  ✓ Calificada: <?= number_format($resp['puntos_obtenidos'], 2) ?> / <?= number_format($resp['puntos_max'], 2) ?>
                </span>
              <?php else: ?>
                <span style="color:#ffc85a; font-weight:600">⏳ Pendiente</span>
              <?php endif; ?>
            </div>
          </div>

          <div class="enunciado">
            <strong>Pregunta:</strong><br>
            <?= h($resp['enunciado']) ?>
          </div>

          <?php if (!empty($resp['respuesta_modelo'])): ?>
            <div class="respuesta-modelo">
              <strong>Respuesta modelo:</strong><br>
              <?= h($resp['respuesta_modelo']) ?>
            </div>
          <?php endif; ?>

          <div class="respuesta-alumno">
            <strong>Respuesta del alumno:</strong><br>
            <?= h($resp['respuesta']) ?>
          </div>

          <?php if (!$resp['revisada']): ?>
            <form method="post" class="form-calificar">
              <?= csrf_field() ?>
              <input type="hidden" name="accion" value="calificar_corta">
              <input type="hidden" name="respuesta_id" value="<?= $resp['id'] ?>">

              <div class="form-group" style="max-width:120px">
                <label>Puntos (max: <?= number_format($resp['puntos_max'], 2) ?>)</label>
                <input type="number" name="puntos" step="0.01" min="0" max="<?= $resp['puntos_max'] ?>" required>
              </div>

              <div class="form-group">
                <label>Comentario (opcional)</label>
                <input type="text" name="comentario" placeholder="Comentario para el alumno...">
              </div>

              <button type="submit" class="btn">Calificar</button>
            </form>
          <?php else: ?>
            <div class="revision-info">
              Revisada por <strong><?= h($resp['revisada_por']) ?></strong>
              el <?= date('d/m/Y H:i', strtotime($resp['revisada_at'])) ?>

              <?php if (!empty($resp['comentario_profesor'])): ?>
                <div class="comentario-profesor">
                  💬 <?= h($resp['comentario_profesor']) ?>
                </div>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</body>
</html>
