<?php
/**
 * admin/calificar_informe.php - Panel de Calificación de Informes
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

        if ($accion === 'calificar_informe') {
            $alumno_id = (int)($_POST['alumno_id'] ?? 0);
            $nota = trim($_POST['nota'] ?? '');
            $comentario = trim($_POST['comentario'] ?? '');

            if ($alumno_id <= 0) {
                $errores[] = 'ID de alumno inválido.';
            } elseif (!in_array($nota, ['aprobado', 'suspenso'])) {
                $errores[] = 'La nota debe ser "aprobado" o "suspenso".';
            } else {
                try {
                    // Verificar que el alumno existe y ha finalizado el informe
                    $alumno = db_fetch_one(
                        "SELECT * FROM alumnos WHERE id = ? AND informe_finalizado_at IS NOT NULL",
                        [$alumno_id]
                    );

                    if (!$alumno) {
                        $errores[] = 'Alumno no encontrado o no ha finalizado el informe.';
                    } else {
                        // Actualizar nota del informe
                        db_execute(
                            "UPDATE alumnos
                             SET nota_informe = ?,
                                 comentario_informe = ?
                             WHERE id = ?",
                            [$nota, $comentario, $alumno_id]
                        );

                        $mensaje = "Informe calificado como: " . ucfirst($nota);
                        log_message('INFO', "Informe calificado: alumno={$alumno_id}, nota={$nota}");
                    }
                } catch (Exception $e) {
                    log_message('ERROR', "Error calificando informe: " . $e->getMessage());
                    $errores[] = 'Error al calificar el informe.';
                }
            }
        }
    }
}

// ============================================================================
// OBTENER DATOS
// ============================================================================

$filtro_estado = $_GET['estado'] ?? 'pendientes';

// Construir consulta según filtros
$where_clauses = ["informe_finalizado_at IS NOT NULL"];
$params = [];

if ($filtro_estado === 'pendientes') {
    $where_clauses[] = "(nota_informe IS NULL OR nota_informe = '')";
} elseif ($filtro_estado === 'aprobados') {
    $where_clauses[] = "nota_informe = 'aprobado'";
} elseif ($filtro_estado === 'suspensos') {
    $where_clauses[] = "nota_informe = 'suspenso'";
}

$where_sql = implode(' AND ', $where_clauses);

// Obtener alumnos con informes
$alumnos_con_informe = db_fetch_all(
    "SELECT
        a.id,
        a.nombre,
        a.apellidos,
        a.dni,
        a.email,
        a.nota_test,
        a.nota_ctf,
        a.nota_informe,
        a.comentario_informe,
        a.informe_finalizado_at,
        ae.nombre_original,
        ae.nombre_servidor,
        ae.ruta_archivo,
        ae.subida_at,
        ae.tamanio_bytes
     FROM alumnos a
     LEFT JOIN archivos_entregas ae ON a.id = ae.alumno_id AND ae.tipo = 'informe'
     WHERE {$where_sql}
     ORDER BY a.apellidos ASC, a.nombre ASC",
    $params
);

// Estadísticas
$stats = [
    'total_informes' => (int)db_fetch_value(
        "SELECT COUNT(*) FROM alumnos WHERE informe_finalizado_at IS NOT NULL"
    ),
    'pendientes' => (int)db_fetch_value(
        "SELECT COUNT(*) FROM alumnos
         WHERE informe_finalizado_at IS NOT NULL
         AND (nota_informe IS NULL OR nota_informe = '')"
    ),
    'aprobados' => (int)db_fetch_value(
        "SELECT COUNT(*) FROM alumnos WHERE nota_informe = 'aprobado'"
    ),
    'suspensos' => (int)db_fetch_value(
        "SELECT COUNT(*) FROM alumnos WHERE nota_informe = 'suspenso'"
    )
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Calificar Informes — Admin OCC</title>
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
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 20px;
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
    .filter-tabs {
      display: flex;
      gap: 12px;
    }
    .filter-tab {
      padding: 10px 20px;
      background: rgba(255,255,255,0.05);
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 8px;
      color: #8b949e;
      text-decoration: none;
      font-size: 14px;
      transition: all 0.2s;
    }
    .filter-tab:hover {
      background: rgba(255,255,255,0.1);
      color: #fff;
    }
    .filter-tab.active {
      background: #1484ff;
      color: #fff;
      border-color: #1484ff;
    }
    .informe-card {
      background: rgba(255,255,255,0.02);
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 12px;
      padding: 20px;
      margin-bottom: 20px;
    }
    .informe-card.aprobado {
      border-left: 4px solid #3df073;
      background: rgba(61,240,115,0.05);
    }
    .informe-card.suspenso {
      border-left: 4px solid #ff5a5a;
      background: rgba(255,90,90,0.05);
    }
    .informe-header {
      display: flex;
      justify-content: space-between;
      align-items: start;
      margin-bottom: 16px;
    }
    .alumno-info h3 {
      margin: 0 0 8px 0;
      font-size: 18px;
    }
    .alumno-details {
      font-size: 13px;
      color: #8b949e;
      line-height: 1.6;
    }
    .notas-resumen {
      background: rgba(255,255,255,0.05);
      padding: 12px;
      border-radius: 8px;
      margin: 16px 0;
      font-size: 14px;
    }
    .notas-resumen div {
      display: flex;
      justify-content: space-between;
      padding: 4px 0;
    }
    .archivo-box {
      background: rgba(20,132,255,0.1);
      border: 1px solid rgba(20,132,255,0.3);
      border-radius: 8px;
      padding: 16px;
      margin: 16px 0;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .archivo-info {
      flex: 1;
    }
    .archivo-nombre {
      font-weight: 600;
      margin-bottom: 4px;
    }
    .archivo-meta {
      font-size: 12px;
      color: #8b949e;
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
    .btn-success {
      background: rgba(61,240,115,0.2);
      color: #3df073;
      border: 1px solid #3df073;
    }
    .btn-success:hover { background: rgba(61,240,115,0.3); }
    .form-calificar {
      display: flex;
      gap: 12px;
      align-items: end;
      margin-top: 16px;
      padding-top: 16px;
      border-top: 1px solid rgba(255,255,255,0.1);
    }
    .form-group {
      flex: 1;
    }
    label {
      display: block;
      font-size: 13px;
      color: #8b949e;
      margin-bottom: 6px;
    }
    select, input {
      width: 100%;
      padding: 10px 12px;
      background: rgba(255,255,255,0.05);
      border: 1px solid rgba(255,255,255,0.2);
      border-radius: 8px;
      color: #fff;
      font-size: 14px;
    }
    .badge {
      display: inline-block;
      padding: 6px 12px;
      border-radius: 6px;
      font-size: 12px;
      font-weight: 700;
    }
    .badge-aprobado {
      background: rgba(61,240,115,0.2);
      color: #3df073;
    }
    .badge-suspenso {
      background: rgba(255,90,90,0.2);
      color: #ff5a5a;
    }
    .badge-pendiente {
      background: rgba(255,200,90,0.2);
      color: #ffc85a;
    }
    .comentario-box {
      background: rgba(255,255,255,0.05);
      padding: 12px;
      border-radius: 6px;
      margin-top: 12px;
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
      <h1>📄 Calificar Informes</h1>
      <p style="color:#8b949e; margin-top:8px">Descarga y califica los informes finales</p>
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
        <div class="stat-value"><?= $stats['total_informes'] ?></div>
        <div class="stat-label">Total Informes</div>
      </div>

      <div class="stat-box">
        <div class="stat-value" style="color:#ffc85a"><?= $stats['pendientes'] ?></div>
        <div class="stat-label">Pendientes</div>
      </div>

      <div class="stat-box">
        <div class="stat-value" style="color:#3df073"><?= $stats['aprobados'] ?></div>
        <div class="stat-label">Aprobados</div>
      </div>

      <div class="stat-box">
        <div class="stat-value" style="color:#ff5a5a"><?= $stats['suspensos'] ?></div>
        <div class="stat-label">Suspensos</div>
      </div>
    </div>

    <div class="filters">
      <div class="filter-tabs">
        <a href="?estado=pendientes" class="filter-tab <?= $filtro_estado === 'pendientes' ? 'active' : '' ?>">
          Pendientes (<?= $stats['pendientes'] ?>)
        </a>
        <a href="?estado=todos" class="filter-tab <?= $filtro_estado === 'todos' ? 'active' : '' ?>">
          Todos (<?= $stats['total_informes'] ?>)
        </a>
        <a href="?estado=aprobados" class="filter-tab <?= $filtro_estado === 'aprobados' ? 'active' : '' ?>">
          Aprobados (<?= $stats['aprobados'] ?>)
        </a>
        <a href="?estado=suspensos" class="filter-tab <?= $filtro_estado === 'suspensos' ? 'active' : '' ?>">
          Suspensos (<?= $stats['suspensos'] ?>)
        </a>
      </div>
    </div>

    <?php if (empty($alumnos_con_informe)): ?>
      <div class="empty-state">
        <div style="font-size:64px; margin-bottom:20px">📭</div>
        <h2 style="margin-bottom:10px">No hay informes</h2>
        <p>No se encontraron informes con los filtros seleccionados.</p>
      </div>
    <?php else: ?>
      <?php foreach ($alumnos_con_informe as $alumno): ?>
        <div class="informe-card <?= !empty($alumno['nota_informe']) ? $alumno['nota_informe'] : '' ?>">
          <div class="informe-header">
            <div class="alumno-info">
              <h3><?= h($alumno['nombre'] . ' ' . $alumno['apellidos']) ?></h3>
              <div class="alumno-details">
                <strong>DNI:</strong> <?= h($alumno['dni']) ?> |
                <strong>Email:</strong> <?= h($alumno['email']) ?><br>
                <strong>Finalizado el:</strong> <?= date('d/m/Y H:i', strtotime($alumno['informe_finalizado_at'])) ?>
              </div>
            </div>

            <div>
              <?php if (empty($alumno['nota_informe'])): ?>
                <span class="badge badge-pendiente">Pendiente</span>
              <?php elseif ($alumno['nota_informe'] === 'aprobado'): ?>
                <span class="badge badge-aprobado">✓ Aprobado</span>
              <?php else: ?>
                <span class="badge badge-suspenso">✗ Suspenso</span>
              <?php endif; ?>
            </div>
          </div>

          <div class="notas-resumen">
            <div>
              <span>Fase 1 (Test):</span>
              <strong><?= number_format($alumno['nota_test'], 2) ?> / 80</strong>
            </div>
            <div>
              <span>Fase 2 (CTF):</span>
              <strong><?= number_format($alumno['nota_ctf'], 2) ?> / 75</strong>
            </div>
            <div>
              <span>Fase 3 (Informe):</span>
              <strong><?= !empty($alumno['nota_informe']) ? ucfirst($alumno['nota_informe']) : 'Pendiente' ?></strong>
            </div>
          </div>

          <?php if (!empty($alumno['ruta_archivo'])): ?>
            <div class="archivo-box">
              <div class="archivo-info">
                <div class="archivo-nombre">
                  <?= h($alumno['nombre_original']) ?>
                </div>
                <div class="archivo-meta">
                  Tamaño: <?= number_format($alumno['tamanio_bytes'] / 1024, 2) ?> KB |
                  Subido: <?= date('d/m/Y H:i', strtotime($alumno['subida_at'])) ?>
                </div>
              </div>
              <a href="../<?= h($alumno['ruta_archivo']) ?>" download class="btn btn-success">
                📥 Descargar
              </a>
            </div>
          <?php else: ?>
            <div style="padding:12px; background:rgba(255,90,90,0.1); border-radius:6px; color:#ff5a5a">
              ⚠️ No se encontró archivo de informe para este alumno
            </div>
          <?php endif; ?>

          <?php if (!empty($alumno['comentario_informe'])): ?>
            <div class="comentario-box">
              💬 Comentario: <?= h($alumno['comentario_informe']) ?>
            </div>
          <?php endif; ?>

          <?php if (empty($alumno['nota_informe'])): ?>
            <form method="post" class="form-calificar">
              <?= csrf_field() ?>
              <input type="hidden" name="accion" value="calificar_informe">
              <input type="hidden" name="alumno_id" value="<?= $alumno['id'] ?>">

              <div class="form-group" style="max-width:200px">
                <label>Calificación</label>
                <select name="nota" required>
                  <option value="">Selecciona...</option>
                  <option value="aprobado">✓ Aprobado</option>
                  <option value="suspenso">✗ Suspenso</option>
                </select>
              </div>

              <div class="form-group">
                <label>Comentario (opcional)</label>
                <input type="text" name="comentario" placeholder="Comentario para el alumno...">
              </div>

              <button type="submit" class="btn">Guardar Calificación</button>
            </form>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</body>
</html>
