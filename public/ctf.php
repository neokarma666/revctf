<?php
/**
 * ctf.php - Fase 2: Capture The Flag
 * Sistema v2.0
 *
 * MISIÓN 1: Subida de archivo Word/PDF con 5 submisiones explicadas
 * MISIÓN 2 y 3: Sistema de flags con:
 *   - 5 intentos máximo por submisión
 *   - Sistema de pistas (-50% puntos)
 *   - Textarea de explicación si se agotan intentos
 *
 * CRÍTICO: Guardado automático de progreso en cada acción
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

init_session();
require_auth('login.php');

$alumno_id = get_current_alumno_id();
$pdo = get_db();

// VALIDAR INTEGRIDAD DE SESIÓN
if (!validate_session_integrity($alumno_id)) {
    logout_alumno();
    header('Location: login.php?error=session_corrupted');
    exit;
}

// Verificar que el alumno ha iniciado el CTF
$alumno = get_alumno_by_id($alumno_id);

if (!$alumno || $alumno['ctf_iniciado_at'] === null) {
    header('Location: bienvenida.php');
    exit;
}

// Si ya finalizó el CTF, redirigir a resultados
if ($alumno['ctf_finalizado_at'] !== null) {
    header('Location: ctf_resultados.php');
    exit;
}

$edicion_id = (int)$alumno['edicion_id'];

// ============================================================================
// DEFINICIÓN DE LAS MISIONES Y FLAGS
// ============================================================================

// Aquí defines tus flags reales (en producción deberían estar en la BD)
$MISSIONS = [
    1 => [
        'id' => 1,
        'title' => 'Misión 1 · Operación BLACK WALLET',
        'type' => 'file_upload',
        'submisiones' => 5,
        'description' => 'Análisis forense completo. Debes resolver 5 submisiones y explicarlas en un documento Word/PDF.'
    ],
    2 => [
        'id' => 2,
        'title' => 'Misión 2 · Operación DARK CIPHER',
        'type' => 'flags',
        'submisiones' => [
            ['id' => 1, 'title' => 'Submisión 2.1', 'flag' => 'flag{dark_cipher_2025}', 'pista' => 'El cifrado está en base64'],
            ['id' => 2, 'title' => 'Submisión 2.2', 'flag' => 'flag{crypto_master}', 'pista' => 'Busca en el código fuente de la página'],
            ['id' => 3, 'title' => 'Submisión 2.3', 'flag' => 'flag{steganography_win}', 'pista' => 'La imagen oculta texto en sus metadatos'],
            ['id' => 4, 'title' => 'Submisión 2.4', 'flag' => 'flag{hidden_message}', 'pista' => 'ROT13 es tu amigo'],
            ['id' => 5, 'title' => 'Submisión 2.5', 'flag' => 'flag{final_boss_m2}', 'pista' => 'Combina todas las técnicas anteriores'],
        ]
    ],
    3 => [
        'id' => 3,
        'title' => 'Misión 3 · Operación NETWORK HUNTER',
        'type' => 'flags',
        'submisiones' => [
            ['id' => 1, 'title' => 'Submisión 3.1', 'flag' => 'flag{network_recon}', 'pista' => 'Wireshark es tu aliado'],
            ['id' => 2, 'title' => 'Submisión 3.2', 'flag' => 'flag{packet_analysis}', 'pista' => 'Filtra por protocolo HTTP'],
            ['id' => 3, 'title' => 'Submisión 3.3', 'flag' => 'flag{dns_tunneling}', 'pista' => 'Los registros TXT ocultan información'],
            ['id' => 4, 'title' => 'Submisión 3.4', 'flag' => 'flag{traffic_decrypt}', 'pista' => 'La clave está en el certificado SSL'],
            ['id' => 5, 'title' => 'Submisión 3.5', 'flag' => 'flag{master_hunter}', 'pista' => 'Analiza el flujo TCP completo'],
        ]
    ]
];

// ============================================================================
// CARGAR PROGRESO ACTUAL DEL ALUMNO
// ============================================================================

$progreso = [];

// Cargar todo el progreso de ctf_progreso
$progreso_db = db_fetch_all(
    "SELECT * FROM ctf_progreso WHERE alumno_id = ?",
    [$alumno_id]
);

foreach ($progreso_db as $p) {
    $key = "{$p['mision_id']}_{$p['submision_id']}";
    $progreso[$key] = $p;
}

// Función helper para obtener progreso de una submisión
function get_progreso($mision_id, $submision_id) {
    global $progreso;
    $key = "{$mision_id}_{$submision_id}";
    return $progreso[$key] ?? null;
}

// ============================================================================
// PROCESAR ACCIONES (AJAX)
// ============================================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
    header('Content-Type: application/json');

    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'error' => 'Token inválido']);
        exit;
    }

    $accion = $_POST['accion'];

    // ACCIÓN: Usar pista
    if ($accion === 'usar_pista') {
        $mision_id = (int)($_POST['mision_id'] ?? 0);
        $submision_id = (int)($_POST['submision_id'] ?? 0);

        if ($mision_id < 1 || $mision_id > 3 || $submision_id < 1 || $submision_id > 5) {
            echo json_encode(['success' => false, 'error' => 'IDs inválidos']);
            exit;
        }

        // Crear registro si no existe
        $prog = get_progreso($mision_id, $submision_id);

        if (!$prog) {
            db_insert(
                "INSERT INTO ctf_progreso (alumno_id, mision_id, submision_id, pista_usada)
                 VALUES (?, ?, ?, 1)",
                [$alumno_id, $mision_id, $submision_id]
            );
        } else {
            db_execute(
                "UPDATE ctf_progreso SET pista_usada = 1 WHERE alumno_id = ? AND mision_id = ? AND submision_id = ?",
                [$alumno_id, $mision_id, $submision_id]
            );
        }

        echo json_encode(['success' => true]);
        exit;
    }

    // ACCIÓN: Enviar flag
    if ($accion === 'enviar_flag') {
        $mision_id = (int)($_POST['mision_id'] ?? 0);
        $submision_id = (int)($_POST['submision_id'] ?? 0);
        $flag = trim($_POST['flag'] ?? '');

        if ($mision_id < 2 || $mision_id > 3 || $submision_id < 1 || $submision_id > 5) {
            echo json_encode(['success' => false, 'error' => 'IDs inválidos']);
            exit;
        }

        // Obtener flag correcto
        $flag_correcto = $MISSIONS[$mision_id]['submisiones'][$submision_id - 1]['flag'] ?? '';

        if (!$flag_correcto) {
            echo json_encode(['success' => false, 'error' => 'Flag no configurado']);
            exit;
        }

        // Obtener progreso actual
        $prog = get_progreso($mision_id, $submision_id);
        $intentos_actuales = $prog ? (int)$prog['intentos_usados'] : 0;
        $pista_usada = $prog ? (bool)$prog['pista_usada'] : false;

        // Verificar si ya agotó intentos
        if ($intentos_actuales >= MAX_INTENTOS_FLAG) {
            echo json_encode(['success' => false, 'error' => 'Intentos agotados. Debes enviar una explicación.']);
            exit;
        }

        // Incrementar intentos
        $intentos_nuevos = $intentos_actuales + 1;

        // Verificar si el flag es correcto
        $es_correcto = ($flag === $flag_correcto);
        $puntaje = 0.0;
        $estado = 'pendiente';

        if ($es_correcto) {
            $puntaje = $pista_usada ? PUNTOS_FLAG_CON_PISTA : PUNTOS_FLAG_DIRECTO;
            $estado = 'completado';
        } elseif ($intentos_nuevos >= MAX_INTENTOS_FLAG) {
            $estado = 'bloqueado';
        }

        // Guardar o actualizar
        if (!$prog) {
            db_insert(
                "INSERT INTO ctf_progreso
                 (alumno_id, mision_id, submision_id, flag_enviado, intentos_usados, pista_usada, flag_correcto, estado, puntaje_asignado)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [$alumno_id, $mision_id, $submision_id, $flag, $intentos_nuevos, $pista_usada ? 1 : 0, $es_correcto ? 1 : 0, $estado, $puntaje]
            );
        } else {
            db_execute(
                "UPDATE ctf_progreso
                 SET flag_enviado = ?, intentos_usados = ?, flag_correcto = ?, estado = ?, puntaje_asignado = ?, updated_at = NOW()
                 WHERE alumno_id = ? AND mision_id = ? AND submision_id = ?",
                [$flag, $intentos_nuevos, $es_correcto ? 1 : 0, $estado, $puntaje, $alumno_id, $mision_id, $submision_id]
            );
        }

        // Recalcular nota del CTF
        recalcular_notas_alumno($alumno_id);

        echo json_encode([
            'success' => true,
            'correcto' => $es_correcto,
            'intentos' => $intentos_nuevos,
            'bloqueado' => $intentos_nuevos >= MAX_INTENTOS_FLAG,
            'puntaje' => $puntaje
        ]);
        exit;
    }

    // ACCIÓN: Enviar explicación (cuando se agotan intentos)
    if ($accion === 'enviar_explicacion') {
        $mision_id = (int)($_POST['mision_id'] ?? 0);
        $submision_id = (int)($_POST['submision_id'] ?? 0);
        $explicacion = trim($_POST['explicacion'] ?? '');

        if (empty($explicacion)) {
            echo json_encode(['success' => false, 'error' => 'La explicación no puede estar vacía']);
            exit;
        }

        // Actualizar con la explicación
        db_execute(
            "UPDATE ctf_progreso
             SET texto_explicacion = ?, explicacion_enviada_at = NOW(), updated_at = NOW()
             WHERE alumno_id = ? AND mision_id = ? AND submision_id = ?",
            [$explicacion, $alumno_id, $mision_id, $submision_id]
        );

        echo json_encode(['success' => true]);
        exit;
    }

    // ACCIÓN: Finalizar CTF
    if ($accion === 'finalizar_ctf') {
        marcar_ctf_finalizado($alumno_id);
        echo json_encode(['success' => true]);
        exit;
    }

    echo json_encode(['success' => false, 'error' => 'Acción no válida']);
    exit;
}

// Calcular estadísticas
$total_submisiones = 15; // 5 por cada misión
$completadas = 0;
$puntos_actuales = (float)$alumno['nota_ctf'];

foreach ($progreso as $p) {
    if ($p['flag_correcto'] == 1 || $p['revision_manual'] == 1) {
        $completadas++;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Fase 2: CTF — OCC Examen</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/main.css" />
  <style>
    .ctf-header {
      background: linear-gradient(135deg, rgba(20,132,255,0.2), rgba(46,230,255,0.1));
      border: 1px solid rgba(20,132,255,0.3);
      border-radius: 12px;
      padding: 20px;
      margin-bottom: 20px;
      position: sticky;
      top: 0;
      z-index: 100;
      backdrop-filter: blur(10px);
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
    .mision-card {
      background: rgba(255,255,255,0.02);
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 12px;
      padding: 24px;
      margin-bottom: 30px;
    }
    .mision-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 20px;
      padding-bottom: 16px;
      border-bottom: 1px solid rgba(255,255,255,0.1);
    }
    .mision-title {
      font-size: 20px;
      font-weight: 700;
      color: #1484ff;
    }
    .submision-box {
      background: rgba(255,255,255,0.03);
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 10px;
      padding: 20px;
      margin-bottom: 16px;
    }
    .submision-box.completada {
      border-left: 4px solid #3df073;
      background: rgba(61,240,115,0.05);
    }
    .submision-box.bloqueada {
      border-left: 4px solid #ff5a5a;
      background: rgba(255,90,90,0.05);
    }
    .flag-input-group {
      display: flex;
      gap: 10px;
      margin-top: 12px;
    }
    .flag-input {
      flex: 1;
      padding: 10px;
      background: rgba(255,255,255,0.05);
      border: 2px solid rgba(255,255,255,0.2);
      border-radius: 8px;
      color: #fff;
      font-family: monospace;
      font-size: 14px;
    }
    .flag-input:focus {
      outline: none;
      border-color: #1484ff;
    }
    .flag-input:disabled {
      opacity: 0.5;
      cursor: not-allowed;
    }
    .btn-flag {
      padding: 10px 20px;
      background: #1484ff;
      border: none;
      border-radius: 8px;
      color: #fff;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.2s;
    }
    .btn-flag:hover { background: #0066dd; }
    .btn-flag:disabled {
      opacity: 0.5;
      cursor: not-allowed;
    }
    .btn-pista {
      padding: 8px 16px;
      background: rgba(255,200,90,0.2);
      border: 1px solid rgba(255,200,90,0.5);
      border-radius: 6px;
      color: #ffc85a;
      font-size: 13px;
      cursor: pointer;
      transition: all 0.2s;
    }
    .btn-pista:hover { background: rgba(255,200,90,0.3); }
    .pista-box {
      background: rgba(255,200,90,0.1);
      border-left: 3px solid #ffc85a;
      padding: 12px;
      border-radius: 6px;
      margin-top: 12px;
      font-size: 13px;
      color: #ffc85a;
    }
    .intentos-badge {
      display: inline-block;
      padding: 4px 10px;
      background: rgba(255,255,255,0.1);
      border-radius: 6px;
      font-size: 12px;
      font-weight: 600;
    }
    .intentos-badge.warning { background: rgba(255,200,90,0.2); color: #ffc85a; }
    .intentos-badge.danger { background: rgba(255,90,90,0.2); color: #ff5a5a; }
    .textarea-explicacion {
      width: 100%;
      min-height: 120px;
      padding: 12px;
      background: rgba(255,255,255,0.05);
      border: 2px solid rgba(255,255,255,0.1);
      border-radius: 8px;
      color: #fff;
      font-family: 'Inter', sans-serif;
      font-size: 14px;
      resize: vertical;
      margin-top: 12px;
    }
    .textarea-explicacion:focus {
      outline: none;
      border-color: #1484ff;
    }
    .file-upload-box {
      background: rgba(255,255,255,0.03);
      border: 2px dashed rgba(255,255,255,0.2);
      border-radius: 12px;
      padding: 30px;
      text-align: center;
      margin-top: 20px;
      transition: all 0.2s;
    }
    .file-upload-box:hover {
      border-color: #1484ff;
      background: rgba(20,132,255,0.05);
    }
    .file-upload-box.uploaded {
      border-color: #3df073;
      border-style: solid;
      background: rgba(61,240,115,0.05);
    }
    input[type="file"] {
      display: none;
    }
    .save-indicator {
      position: fixed;
      bottom: 20px;
      right: 20px;
      background: rgba(61,240,115,0.9);
      color: white;
      padding: 12px 20px;
      border-radius: 10px;
      font-size: 14px;
      font-weight: 600;
      opacity: 0;
      transform: translateY(20px);
      transition: all 0.3s;
      pointer-events: none;
      z-index: 1000;
    }
    .save-indicator.show {
      opacity: 1;
      transform: translateY(0);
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
          <span class="brand__sub">Fase 2: CTF</span>
        </div>
      </div>
    </div>
  </header>

  <main class="container" style="max-width:1000px; padding:20px">
    <div class="ctf-header">
      <h1 style="margin:0 0 8px 0; font-size:24px">🛡️ Capture The Flag</h1>
      <p style="margin:0; color:var(--muted); font-size:14px">
        Alumno: <strong><?= h($alumno['nombre'] . ' ' . $alumno['apellidos']) ?></strong> ·
        Completadas: <strong id="count-completadas"><?= $completadas ?></strong>/<?= $total_submisiones ?> ·
        Puntos: <strong id="count-puntos"><?= number_format($puntos_actuales, 1) ?></strong>/75
      </p>
      <div class="progress-bar">
        <div class="progress-fill" id="progress-fill" style="width: <?= round(($completadas / $total_submisiones) * 100) ?>%"></div>
      </div>
    </div>

    <?php
    // MISIÓN 1: Subida de archivo
    $mision1 = $MISSIONS[1];
    $archivo_subido = false;
    $archivo_info = null;

    // Verificar si ya subió archivo
    $archivo_db = db_fetch_one(
        "SELECT * FROM archivos_entregas WHERE alumno_id = ? AND tipo = 'mision1' ORDER BY id DESC LIMIT 1",
        [$alumno_id]
    );

    if ($archivo_db) {
        $archivo_subido = true;
        $archivo_info = $archivo_db;

        // Marcar como archivo_subido en ctf_progreso
        for ($i = 1; $i <= 5; $i++) {
            $prog = get_progreso(1, $i);
            if (!$prog) {
                db_insert(
                    "INSERT INTO ctf_progreso (alumno_id, mision_id, submision_id, archivo_subido, archivo_ruta)
                     VALUES (?, 1, ?, 1, ?)",
                    [$alumno_id, $i, $archivo_db['ruta_archivo']]
                );
            }
        }
    }
    ?>

    <!-- MISIÓN 1 -->
    <div class="mision-card">
      <div class="mision-header">
        <div>
          <div class="mision-title"><?= h($mision1['title']) ?></div>
          <p style="margin:4px 0 0 0; color:var(--muted); font-size:13px">
            <?= h($mision1['description']) ?>
          </p>
        </div>
        <a href="mision1_enunciado.php" target="_blank" class="btn btn--primary">
          📄 Ver Enunciado
        </a>
      </div>

      <?php if ($archivo_subido): ?>
        <div class="file-upload-box uploaded">
          <div style="font-size:50px; margin-bottom:12px">✅</div>
          <h3 style="margin:0 0 8px 0">Archivo Subido Correctamente</h3>
          <p style="color:var(--muted); font-size:14px; margin:0">
            <strong><?= h($archivo_info['nombre_servidor']) ?></strong><br>
            Subido el <?= date('d/m/Y H:i', strtotime($archivo_info['fecha_subida'])) ?>
          </p>
          <p style="margin-top:12px; font-size:13px; color:#3df073">
            Las 5 submisiones de la Misión 1 serán calificadas manualmente por el profesor.
          </p>
        </div>
      <?php else: ?>
        <div class="file-upload-box" id="file-upload-box">
          <div style="font-size:40px; margin-bottom:12px">📤</div>
          <h3 style="margin:0 0 8px 0">Subir Documento</h3>
          <p style="color:var(--muted); font-size:14px; margin:0 0 16px 0">
            Sube un documento Word o PDF con las 5 submisiones resueltas y explicadas.
          </p>
          <form id="form-mision1" enctype="multipart/form-data">
            <input type="file" id="file-mision1" accept=".doc,.docx,.pdf" required>
            <label for="file-mision1" class="btn btn--primary">
              Seleccionar Archivo
            </label>
            <div id="file-name" style="margin-top:12px; font-size:13px; color:#8b949e"></div>
            <button type="submit" class="btn btn--primary" style="margin-top:16px; display:none" id="btn-subir">
              Confirmar y Subir
            </button>
          </form>
        </div>
      <?php endif; ?>
    </div>

    <?php
    // MISIÓN 2 y 3: Flags
    for ($m = 2; $m <= 3; $m++):
      $mision = $MISSIONS[$m];
    ?>
      <div class="mision-card">
        <div class="mision-header">
          <div class="mision-title"><?= h($mision['title']) ?></div>
        </div>

        <?php foreach ($mision['submisiones'] as $sub):
          $prog = get_progreso($m, $sub['id']);
          $intentos = $prog ? (int)$prog['intentos_usados'] : 0;
          $pista_usada = $prog ? (bool)$prog['pista_usada'] : false;
          $flag_correcto = $prog ? (bool)$prog['flag_correcto'] : false;
          $bloqueado = $intentos >= MAX_INTENTOS_FLAG && !$flag_correcto;
          $tiene_explicacion = $prog && !empty($prog['texto_explicacion']);
        ?>
          <div class="submision-box <?= $flag_correcto ? 'completada' : ($bloqueado ? 'bloqueada' : '') ?>"
               data-mision="<?= $m ?>" data-submision="<?= $sub['id'] ?>">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px">
              <h4 style="margin:0; font-size:16px"><?= h($sub['title']) ?></h4>
              <div>
                <?php if ($intentos > 0): ?>
                  <span class="intentos-badge <?= $intentos >= 4 ? 'danger' : ($intentos >= 2 ? 'warning' : '') ?>">
                    Intentos: <?= $intentos ?>/5
                  </span>
                <?php endif; ?>
                <?php if ($flag_correcto): ?>
                  <span class="intentos-badge" style="background:rgba(61,240,115,0.2); color:#3df073; margin-left:8px">
                    ✓ <?= $pista_usada ? '2.5' : '5' ?> pts
                  </span>
                <?php endif; ?>
              </div>
            </div>

            <?php if ($flag_correcto): ?>
              <div style="color:#3df073; font-weight:600">
                ✅ Flag correcto! <?= $pista_usada ? '(con pista: 2.5 pts)' : '(5 pts)' ?>
              </div>

            <?php elseif ($bloqueado): ?>
              <?php if ($tiene_explicacion): ?>
                <div style="background:rgba(255,200,90,0.1); padding:12px; border-radius:8px">
                  <strong style="color:#ffc85a">⏳ Explicación enviada</strong>
                  <p style="margin:8px 0 0 0; font-size:13px; color:var(--muted)">
                    Tu explicación será revisada por el profesor.
                  </p>
                </div>
              <?php else: ?>
                <div style="background:rgba(255,90,90,0.1); padding:12px; border-radius:8px; margin-bottom:12px">
                  <strong style="color:#ff5a5a">❌ Intentos agotados</strong>
                  <p style="margin:8px 0 0 0; font-size:13px">
                    Explica tu procedimiento y razonamiento para esta submisión:
                  </p>
                </div>
                <textarea class="textarea-explicacion" placeholder="Explica cómo intentaste resolver esta submisión..." data-mision="<?= $m ?>" data-submision="<?= $sub['id'] ?>"></textarea>
                <button class="btn btn--primary" style="margin-top:10px" onclick="enviarExplicacion(<?= $m ?>, <?= $sub['id'] ?>)">
                  Enviar Explicación
                </button>
              <?php endif; ?>

            <?php else: ?>
              <?php if (!$pista_usada): ?>
                <button class="btn-pista" onclick="usarPista(<?= $m ?>, <?= $sub['id'] ?>)">
                  💡 Usar Pista (-50% puntos)
                </button>
              <?php endif; ?>

              <div id="pista-<?= $m ?>-<?= $sub['id'] ?>" class="pista-box" style="display:<?= $pista_usada ? 'block' : 'none' ?>">
                <strong>💡 Pista:</strong> <?= h($sub['pista']) ?>
              </div>

              <div class="flag-input-group">
                <input
                  type="text"
                  class="flag-input"
                  placeholder="flag{...}"
                  data-mision="<?= $m ?>"
                  data-submision="<?= $sub['id'] ?>"
                />
                <button class="btn-flag" onclick="enviarFlag(<?= $m ?>, <?= $sub['id'] ?>)">
                  Enviar Flag
                </button>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endfor; ?>

    <!-- Botón finalizar -->
    <div style="margin:40px 0; text-align:center; padding:30px; background:rgba(255,255,255,0.02); border-radius:12px">
      <p style="margin:0 0 20px 0; color:var(--muted)">
        ⚠️ <strong>Importante:</strong> Asegúrate de haber completado todas las submisiones posibles antes de finalizar.
      </p>
      <button class="btn btn--primary btn--lg" onclick="finalizarCTF()">
        Finalizar CTF y Continuar
      </button>
    </div>
  </main>

  <div id="save-indicator" class="save-indicator">✓ Guardado</div>

  <input type="hidden" id="csrf-token" value="<?= csrf_token() ?>">

  <script>
    const csrfToken = document.getElementById('csrf-token').value;
    const saveIndicator = document.getElementById('save-indicator');

    function showSave() {
      saveIndicator.classList.add('show');
      setTimeout(() => saveIndicator.classList.remove('show'), 2000);
    }

    function usarPista(mision, submision) {
      if (!confirm('¿Usar pista? El flag valdrá solo 2.5 puntos en lugar de 5.')) return;

      const formData = new FormData();
      formData.append('accion', 'usar_pista');
      formData.append('csrf_token', csrfToken);
      formData.append('mision_id', mision);
      formData.append('submision_id', submision);

      fetch('ctf.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
          if (data.success) {
            document.getElementById(`pista-${mision}-${submision}`).style.display = 'block';
            showSave();
          }
        });
    }

    function enviarFlag(mision, submision) {
      const input = document.querySelector(`input[data-mision="${mision}"][data-submision="${submision}"]`);
      const flag = input.value.trim();

      if (!flag) {
        alert('Introduce un flag');
        return;
      }

      const formData = new FormData();
      formData.append('accion', 'enviar_flag');
      formData.append('csrf_token', csrfToken);
      formData.append('mision_id', mision);
      formData.append('submision_id', submision);
      formData.append('flag', flag);

      fetch('ctf.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
          if (data.success) {
            if (data.correcto) {
              alert(`✅ Flag correcto! +${data.puntaje} puntos`);
              location.reload();
            } else {
              if (data.bloqueado) {
                alert(`❌ Flag incorrecto. Has agotado los 5 intentos.\n\nAhora debes explicar tu procedimiento.`);
                location.reload();
              } else {
                alert(`❌ Flag incorrecto. Te quedan ${5 - data.intentos} intentos.`);
                input.value = '';
              }
            }
            showSave();
          } else {
            alert('Error: ' + (data.error || 'Desconocido'));
          }
        });
    }

    function enviarExplicacion(mision, submision) {
      const textarea = document.querySelector(`textarea[data-mision="${mision}"][data-submision="${submision}"]`);
      const explicacion = textarea.value.trim();

      if (!explicacion) {
        alert('Debes escribir una explicación');
        return;
      }

      const formData = new FormData();
      formData.append('accion', 'enviar_explicacion');
      formData.append('csrf_token', csrfToken);
      formData.append('mision_id', mision);
      formData.append('submision_id', submision);
      formData.append('explicacion', explicacion);

      fetch('ctf.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
          if (data.success) {
            alert('✓ Explicación enviada. Será revisada por el profesor.');
            location.reload();
          }
        });
    }

    function finalizarCTF() {
      if (!confirm('¿Finalizar el CTF? No podrás modificar tus respuestas después.')) return;

      const formData = new FormData();
      formData.append('accion', 'finalizar_ctf');
      formData.append('csrf_token', csrfToken);

      fetch('ctf.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
          if (data.success) {
            window.location.href = 'ctf_resultados.php';
          }
        });
    }

    // Manejo de subida de archivo Misión 1
    document.getElementById('file-mision1')?.addEventListener('change', function() {
      const fileName = this.files[0]?.name;
      if (fileName) {
        document.getElementById('file-name').textContent = '📎 ' + fileName;
        document.getElementById('btn-subir').style.display = 'inline-block';
      }
    });

    document.getElementById('form-mision1')?.addEventListener('submit', function(e) {
      e.preventDefault();

      if (!confirm('¿Confirmas que este documento contiene las 5 submisiones de la Misión 1 resueltas y explicadas?')) {
        return;
      }

      const formData = new FormData();
      formData.append('archivo', document.getElementById('file-mision1').files[0]);
      formData.append('csrf_token', csrfToken);

      fetch('api/subir_mision1.php', {
        method: 'POST',
        body: formData
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          alert('✓ Archivo subido correctamente');
          location.reload();
        } else {
          alert('Error: ' + (data.error || 'Error al subir archivo'));
        }
      });
    });
  </script>
</body>
</html>
