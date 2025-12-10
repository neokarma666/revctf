<?php
/**
 * test.php - Fase 1: Test con sistema de bloques
 * Sistema v2.0
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

init_session();
require_auth('login.php');

$alumno_id = get_current_alumno_id();
$pdo = get_db();

// VALIDAR INTEGRIDAD DE SESIÓN (prevenir que usuarios compartan sesión)
if (!validate_session_integrity($alumno_id)) {
    log_message('ERROR', "Sesión corrupta detectada en test.php para alumno {$alumno_id}");
    logout_alumno();
    header('Location: login.php?error=session_corrupted');
    exit;
}

// Cargar alumno
$alumno = get_alumno_by_id($alumno_id);

if (!$alumno) {
    logout_alumno();
    header('Location: login.php');
    exit;
}

// Verificar que ha iniciado el test
if ($alumno['test_iniciado_at'] === null) {
    header('Location: bienvenida.php');
    exit;
}

// Si ya finalizó, redirigir a resultados
if ($alumno['test_finalizado_at'] !== null) {
    header('Location: test_resultados.php');
    exit;
}

// Cargar preguntas ordenadas por orden_importacion
$preguntas = db_fetch_all(
    "SELECT * FROM preguntas_test
     WHERE edicion_id = ? AND activa = 1
     ORDER BY orden_importacion ASC, id ASC",
    [$alumno['edicion_id']]
);

// Separar por tipo
$preguntas_test = [];
$preguntas_cortas = [];

foreach ($preguntas as $p) {
    if ($p['tipo'] === 'test') {
        $p['opciones_array'] = json_decode($p['opciones'] ?? '[]', true);
        $preguntas_test[] = $p;
    } else {
        $preguntas_cortas[] = $p;
    }
}

$total_test = count($preguntas_test);
$total_cortas = count($preguntas_cortas);
$total_preguntas = $total_test + $total_cortas;

// VERIFICAR QUE EXISTEN PREGUNTAS
if ($total_preguntas === 0) {
    log_message('ERROR', "No hay preguntas disponibles para edición {$alumno['edicion_id']}");
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
      <meta charset="utf-8">
      <title>Error - Sin Preguntas</title>
      <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
      <link rel="stylesheet" href="assets/css/main.css" />
    </head>
    <body>
      <div class="container" style="max-width:600px; margin-top:100px; text-align:center;">
        <div style="background:rgba(255,90,90,0.1); border:2px solid #ff5a5a; border-radius:16px; padding:40px;">
          <h1 style="color:#ff5a5a; font-size:48px; margin:0 0 20px 0;">⚠️</h1>
          <h2 style="margin:0 0 16px 0;">No hay preguntas disponibles</h2>
          <p style="color:var(--muted); margin-bottom:24px;">
            El administrador aún no ha cargado las preguntas del examen para esta edición.<br>
            Por favor, contacta con el profesor.
          </p>
          <div style="display:flex; gap:12px; justify-content:center;">
            <a href="bienvenida.php" class="btn btn--primary">Volver a Bienvenida</a>
            <a href="javascript:logout()" class="btn btn--ghost">Cerrar Sesión</a>
          </div>
        </div>
        <p style="margin-top:20px; font-size:13px; color:var(--muted);">
          <strong>Debug Info:</strong> Edición ID: <?= $alumno['edicion_id'] ?> | Alumno ID: <?= $alumno_id ?> | Email: <?= h($_SESSION['alumno_email'] ?? 'N/A') ?>
        </p>
      </div>
      <script>
        function logout() {
          if (confirm('¿Seguro que quieres cerrar sesión?')) {
            window.location.href = 'logout.php';
          }
        }
      </script>
    </body>
    </html>
    <?php
    exit;
}

// Cargar respuestas guardadas
$respuestas = db_fetch_all(
    "SELECT pregunta_id, respuesta FROM respuestas_test WHERE alumno_id = ?",
    [$alumno_id]
);

$respuestas_guardadas = [];
foreach ($respuestas as $r) {
    $respuestas_guardadas[$r['pregunta_id']] = $r['respuesta'];
}

// ============================================================================
// PROCESAR AJAX
// ============================================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'error' => 'Token inválido']);
        exit;
    }

    $accion = $_POST['accion'] ?? '';

    // Guardar respuesta
    if ($accion === 'guardar_respuesta') {
        $pregunta_id = (int)($_POST['pregunta_id'] ?? 0);
        $respuesta = trim($_POST['respuesta'] ?? '');

        try {
            db_execute(
                "INSERT INTO respuestas_test (alumno_id, pregunta_id, respuesta, requiere_revision, updated_at)
                 VALUES (?, ?, ?, 0, NOW())
                 ON DUPLICATE KEY UPDATE respuesta = VALUES(respuesta), updated_at = NOW()",
                [$alumno_id, $pregunta_id, $respuesta]
            );

            // Actualizar requiere_revision para preguntas cortas
            db_execute(
                "UPDATE respuestas_test
                 SET requiere_revision = (SELECT IF(tipo = 'corta', 1, 0) FROM preguntas_test WHERE id = ?)
                 WHERE alumno_id = ? AND pregunta_id = ?",
                [$pregunta_id, $alumno_id, $pregunta_id]
            );

            echo json_encode(['success' => true]);
            exit;
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Error guardando']);
            exit;
        }
    }

    // Finalizar test
    if ($accion === 'finalizar_test') {
        try {
            marcar_test_finalizado($alumno_id);
            echo json_encode(['success' => true]);
            exit;
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Error finalizando']);
            exit;
        }
    }

    echo json_encode(['success' => false, 'error' => 'Acción no válida']);
    exit;
}

// Calcular progreso
$respondidas = count($respuestas_guardadas);
$progreso = $total_preguntas > 0 ? round(($respondidas / $total_preguntas) * 100) : 0;

// Sistema de bloques
$bloque_size = 20;
$bloque_actual = max(1, (int)($_GET['b'] ?? 1));

// Calcular bloques totales (3 de test + 2 de cortas)
$bloques_test = (int)ceil($total_test / $bloque_size); // 3 bloques
$bloques_cortas = (int)ceil($total_cortas / 10); // 2 bloques de 10
$total_bloques = $bloques_test + $bloques_cortas;

if ($bloque_actual > $total_bloques) $bloque_actual = $total_bloques;

// Obtener preguntas del bloque actual
$preguntas_bloque = [];
$numero_inicio = 0;

if ($bloque_actual <= $bloques_test) {
    // Bloques de test (20 cada uno)
    $inicio = ($bloque_actual - 1) * $bloque_size;
    $preguntas_bloque = array_slice($preguntas_test, $inicio, $bloque_size);
    $numero_inicio = $inicio;
    $tipo_bloque = 'test';
} else {
    // Bloques de preguntas cortas (10 cada uno)
    $bloque_corta = $bloque_actual - $bloques_test;
    $inicio = ($bloque_corta - 1) * 10;
    $preguntas_bloque = array_slice($preguntas_cortas, $inicio, 10);
    $numero_inicio = $total_test + $inicio;
    $tipo_bloque = 'corta';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Fase 1: Test — OCC Examen</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/main.css" />
  <style>
    .test-header {
      background: rgba(255,255,255,0.02);
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 12px;
      padding: 20px;
      margin-bottom: 20px;
      position: sticky;
      top: 0;
      z-index: 100;
      backdrop-filter: blur(10px);
    }
    .nav-blocks {
      display: flex;
      gap: 8px;
      margin-bottom: 20px;
      flex-wrap: wrap;
    }
    .btn-block {
      padding: 10px 16px;
      background: rgba(255,255,255,0.03);
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 8px;
      color: var(--muted);
      text-decoration: none;
      font-size: 13px;
      font-weight: 600;
      transition: all 0.2s;
    }
    .btn-block:hover {
      background: rgba(20,132,255,0.1);
      border-color: rgba(20,132,255,0.3);
      color: #1484ff;
    }
    .btn-block.active {
      background: #1484ff;
      border-color: #1484ff;
      color: #fff;
    }
    .progress-bar {
      width: 100%;
      height: 8px;
      background: rgba(255,255,255,0.1);
      border-radius: 4px;
      overflow: hidden;
      margin-top: 10px;
    }
    .progress-fill {
      height: 100%;
      background: linear-gradient(90deg, #1484ff, #00d4ff);
      transition: width 0.3s ease;
    }
    .pregunta-box {
      background: rgba(255,255,255,0.02);
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 12px;
      padding: 24px;
      margin-bottom: 20px;
    }
    .pregunta-numero {
      display: inline-block;
      background: rgba(20,132,255,0.2);
      color: #1484ff;
      padding: 4px 12px;
      border-radius: 6px;
      font-size: 13px;
      font-weight: 700;
      margin-bottom: 12px;
    }
    .pregunta-titulo {
      margin: 10px 0 16px 0;
      font-size: 16px;
      line-height: 1.6;
      color: var(--text);
    }
    .opcion-box {
      background: rgba(255,255,255,0.03);
      border: 2px solid rgba(255,255,255,0.1);
      border-radius: 10px;
      padding: 12px 16px;
      margin-bottom: 10px;
      cursor: pointer;
      transition: all 0.2s;
      display: flex;
      align-items: center;
      gap: 12px;
    }
    .opcion-box:hover {
      border-color: rgba(20,132,255,0.5);
      background: rgba(20,132,255,0.1);
    }
    .opcion-box.selected {
      border-color: #1484ff;
      background: rgba(20,132,255,0.15);
    }
    .opcion-box input[type="radio"] {
      width: 18px;
      height: 18px;
      cursor: pointer;
    }
    .opcion-texto {
      flex: 1;
      line-height: 1.5;
    }
    .textarea-respuesta {
      width: 100%;
      min-height: 120px;
      padding: 12px;
      background: rgba(255,255,255,0.05);
      border: 2px solid rgba(255,255,255,0.1);
      border-radius: 10px;
      color: var(--text);
      font-family: 'Inter', sans-serif;
      font-size: 14px;
      resize: vertical;
      line-height: 1.6;
    }
    .textarea-respuesta:focus {
      outline: none;
      border-color: #1484ff;
      background: rgba(20,132,255,0.05);
    }
    .nav-buttons {
      display: flex;
      justify-content: space-between;
      margin-top: 30px;
      padding: 20px;
      background: rgba(255,255,255,0.02);
      border-radius: 12px;
    }
    .autosave-indicator {
      position: fixed;
      bottom: 20px;
      right: 20px;
      background: rgba(61,240,115,0.9);
      color: #fff;
      padding: 10px 16px;
      border-radius: 8px;
      font-size: 13px;
      font-weight: 600;
      opacity: 0;
      transition: opacity 0.3s;
      pointer-events: none;
      z-index: 1000;
    }
    .autosave-indicator.visible {
      opacity: 1;
    }
    .bloque-header {
      background: rgba(20,132,255,0.1);
      border-left: 4px solid #1484ff;
      padding: 16px 20px;
      border-radius: 8px;
      margin-bottom: 24px;
    }
    .bloque-header h2 {
      margin: 0 0 4px 0;
      font-size: 20px;
      color: #1484ff;
    }
    .bloque-header p {
      margin: 0;
      color: var(--muted);
      font-size: 14px;
    }
  </style>
</head>
<body>
  <header class="nav">
    <div class="nav__wrap">
      <div class="brand">
        <img src="assets/img/occlogo.jpg" alt="OCC" class="brand__logo" />
        <div class="brand__txt">
          <span class="brand__title">Operation Cyberintelligence</span>
          <span class="brand__sub">Fase 1: Test</span>
        </div>
      </div>
    </div>
  </header>

  <main class="container" style="max-width:900px; padding:20px">
    <div class="test-header">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px">
        <div>
          <h1 style="margin:0 0 4px 0; font-size:24px">📝 Examen Tipo Test</h1>
          <p style="margin:0; color:var(--muted); font-size:14px">
            <strong><?= h($alumno['nombre'] . ' ' . $alumno['apellidos']) ?></strong>
          </p>
        </div>
        <div style="text-align:right">
          <div style="font-size:13px; color:var(--muted)">
            Respondidas: <strong id="count-respondidas"><?= $respondidas ?></strong>/<?= $total_preguntas ?>
          </div>
        </div>
      </div>
      <div class="progress-bar">
        <div class="progress-fill" id="progress-fill" style="width: <?= $progreso ?>%"></div>
      </div>
    </div>

    <!-- Navegación por bloques -->
    <div class="nav-blocks">
      <?php for ($i = 1; $i <= $bloques_test; $i++): ?>
        <a href="?b=<?= $i ?>" class="btn-block <?= $bloque_actual === $i ? 'active' : '' ?>">
          Bloque <?= $i ?>
        </a>
      <?php endfor; ?>
      <?php for ($i = 1; $i <= $bloques_cortas; $i++): ?>
        <a href="?b=<?= $bloques_test + $i ?>" class="btn-block <?= $bloque_actual === ($bloques_test + $i) ? 'active' : '' ?>">
          Preguntas Cortas <?= $i ?>
        </a>
      <?php endfor; ?>
    </div>

    <!-- Cabecera del bloque -->
    <?php if ($tipo_bloque === 'corta'): ?>
      <div class="bloque-header">
        <h2>✍️ Preguntas de Desarrollo Corto</h2>
        <p>Responde de forma concisa y técnica. Estas preguntas serán revisadas manualmente.</p>
      </div>
    <?php else: ?>
      <div class="bloque-header">
        <h2>📋 Bloque <?= $bloque_actual ?> - Preguntas Tipo Test</h2>
        <p>Selecciona la respuesta correcta para cada pregunta.</p>
      </div>
    <?php endif; ?>

    <!-- Preguntas del bloque actual -->
    <?php
    $numero = $numero_inicio;
    foreach ($preguntas_bloque as $p):
      $numero++;
      $respuesta_actual = $respuestas_guardadas[$p['id']] ?? '';
    ?>
      <div class="pregunta-box" data-pregunta-id="<?= $p['id'] ?>">
        <div class="pregunta-numero">Pregunta <?= $numero ?> de <?= $total_preguntas ?></div>
        <h3 class="pregunta-titulo"><?= h($p['enunciado']) ?></h3>

        <?php if ($p['tipo'] === 'test'): ?>
          <!-- Opciones tipo test -->
          <?php foreach ($p['opciones_array'] as $idx => $opcion): ?>
            <label class="opcion-box <?= $respuesta_actual === (string)$idx ? 'selected' : '' ?>" data-pregunta-id="<?= $p['id'] ?>">
              <input
                type="radio"
                name="pregunta_<?= $p['id'] ?>"
                value="<?= $idx ?>"
                <?= $respuesta_actual === (string)$idx ? 'checked' : '' ?>
                data-pregunta-id="<?= $p['id'] ?>"
              />
              <span class="opcion-texto"><?= h($opcion['texto']) ?></span>
            </label>
          <?php endforeach; ?>

        <?php else: ?>
          <!-- Textarea para pregunta corta -->
          <textarea
            class="textarea-respuesta"
            data-pregunta-id="<?= $p['id'] ?>"
            placeholder="Escribe tu respuesta aquí (máx. 500 caracteres)..."
            maxlength="500"
          ><?= h($respuesta_actual) ?></textarea>
          <div style="text-align:right; font-size:12px; color:var(--muted); margin-top:4px">
            <span id="charcount_<?= $p['id'] ?>"><?= mb_strlen($respuesta_actual) ?></span> / 500
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>

    <!-- Navegación inferior -->
    <div class="nav-buttons">
      <div>
        <?php if ($bloque_actual > 1): ?>
          <a href="?b=<?= $bloque_actual - 1 ?>" class="btn btn--ghost btn--lg">← Bloque Anterior</a>
        <?php endif; ?>
      </div>

      <div>
        <?php if ($bloque_actual < $total_bloques): ?>
          <a href="?b=<?= $bloque_actual + 1 ?>" class="btn btn--primary btn--lg">Siguiente Bloque →</a>
        <?php else: ?>
          <button id="btn-finalizar" class="btn btn--primary btn--lg" style="background:#3df073">
            Finalizar Test ✓
          </button>
        <?php endif; ?>
      </div>
    </div>
  </main>

  <!-- Indicador de autoguardado -->
  <div id="autosave-indicator" class="autosave-indicator">
    ✓ Guardado automáticamente
  </div>

  <script>
    const csrfToken = '<?= csrf_token() ?>';
    let saveTimeout = null;

    // Auto-guardar cuando cambia una respuesta
    document.addEventListener('change', (e) => {
      if (e.target.matches('input[type="radio"]') || e.target.matches('textarea')) {
        const preguntaId = e.target.getAttribute('data-pregunta-id');
        const respuesta = e.target.type === 'radio' ? e.target.value : e.target.value;

        // Actualizar UI de selección para radios
        if (e.target.type === 'radio') {
          document.querySelectorAll(`.opcion-box[data-pregunta-id="${preguntaId}"]`).forEach(box => {
            box.classList.remove('selected');
          });
          e.target.closest('.opcion-box').classList.add('selected');
        }

        // Guardar con delay
        clearTimeout(saveTimeout);
        saveTimeout = setTimeout(() => {
          guardarRespuesta(preguntaId, respuesta);
        }, 500);
      }
    });

    // Contador de caracteres para textareas
    document.querySelectorAll('.textarea-respuesta').forEach(textarea => {
      const preguntaId = textarea.getAttribute('data-pregunta-id');
      const counter = document.getElementById('charcount_' + preguntaId);

      textarea.addEventListener('input', () => {
        if (counter) {
          counter.textContent = textarea.value.length;
        }
      });
    });

    function guardarRespuesta(preguntaId, respuesta) {
      const formData = new FormData();
      formData.append('accion', 'guardar_respuesta');
      formData.append('csrf_token', csrfToken);
      formData.append('pregunta_id', preguntaId);
      formData.append('respuesta', respuesta);

      fetch('test.php', {
        method: 'POST',
        body: formData
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          mostrarGuardado();
        }
      })
      .catch(err => console.error('Error:', err));
    }

    function mostrarGuardado() {
      const indicator = document.getElementById('autosave-indicator');
      indicator.classList.add('visible');
      setTimeout(() => {
        indicator.classList.remove('visible');
      }, 2000);
    }

    // Finalizar test
    document.getElementById('btn-finalizar')?.addEventListener('click', () => {
      if (!confirm('¿Estás seguro de finalizar el test? No podrás modificar tus respuestas después.')) {
        return;
      }

      const formData = new FormData();
      formData.append('accion', 'finalizar_test');
      formData.append('csrf_token', csrfToken);

      fetch('test.php', {
        method: 'POST',
        body: formData
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          window.location.href = 'test_resultados.php';
        } else {
          alert('Error al finalizar el test. Inténtalo de nuevo.');
        }
      });
    });

    // Prevenir cierre accidental
    window.addEventListener('beforeunload', (e) => {
      e.preventDefault();
      e.returnValue = '';
    });
  </script>
</body>
</html>
