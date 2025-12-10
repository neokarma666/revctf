<?php
/**
 * informe.php - Fase 3: Informe Final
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

// VALIDAR INTEGRIDAD DE SESIÓN
if (!validate_session_integrity($alumno_id)) {
    logout_alumno();
    header('Location: login.php?error=session_corrupted');
    exit;
}

// Cargar datos del alumno
$alumno = get_alumno_by_id($alumno_id);

if (!$alumno) {
    header('Location: login.php');
    exit;
}

// Verificar que ha finalizado el CTF
if ($alumno['ctf_finalizado_at'] === null) {
    header('Location: bienvenida.php');
    exit;
}

// Si ya finalizó el informe, redirigir a finalizado
if ($alumno['informe_finalizado_at'] !== null) {
    header('Location: finalizado.php');
    exit;
}

$errores = [];
$mensaje = '';

// Marcar informe como iniciado si es la primera vez
if ($alumno['informe_iniciado_at'] === null) {
    db_execute(
        "UPDATE alumnos SET informe_iniciado_at = NOW() WHERE id = ?",
        [$alumno_id]
    );
    log_message('INFO', "Informe iniciado: alumno_id={$alumno_id}");
}

// Verificar si ya subió un archivo
$archivo_existente = db_fetch_one(
    "SELECT nombre_original, subida_at FROM archivos_entregas
     WHERE alumno_id = ? AND tipo = 'informe'
     ORDER BY id DESC LIMIT 1",
    [$alumno_id]
);

// Procesar finalización
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        $errores[] = 'Token de seguridad inválido.';
    } else {
        $accion = $_POST['accion'];

        if ($accion === 'finalizar') {
            // Verificar que hay archivo subido
            if (!$archivo_existente) {
                $errores[] = 'Debes subir el archivo del informe antes de finalizar.';
            } else {
                try {
                    db_execute(
                        "UPDATE alumnos SET informe_finalizado_at = NOW() WHERE id = ?",
                        [$alumno_id]
                    );

                    log_message('INFO', "Informe finalizado: alumno_id={$alumno_id}");

                    header('Location: finalizado.php');
                    exit;
                } catch (Exception $e) {
                    log_message('ERROR', "Error finalizando informe: " . $e->getMessage());
                    $errores[] = 'Error al finalizar el informe.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Fase 3: Informe Final — OCC</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/main.css" />
  <style>
    .informe-container {
      max-width: 900px;
      margin: 40px auto;
      padding: 0 20px;
    }
    .header-box {
      background: linear-gradient(135deg, rgba(20,132,255,0.2), rgba(61,240,115,0.1));
      border: 2px solid rgba(20,132,255,0.3);
      border-radius: 16px;
      padding: 40px;
      margin-bottom: 40px;
      text-align: center;
    }
    .header-box h1 {
      margin: 0 0 16px 0;
      font-size: 32px;
      color: #fff;
    }
    .header-box p {
      color: var(--muted);
      font-size: 15px;
      line-height: 1.6;
      margin: 0;
    }
    .instructions {
      background: rgba(255,255,255,0.03);
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 12px;
      padding: 30px;
      margin-bottom: 30px;
    }
    .instructions h2 {
      margin: 0 0 16px 0;
      font-size: 20px;
      color: #3df073;
    }
    .instructions ul {
      margin: 16px 0;
      padding-left: 24px;
    }
    .instructions li {
      margin-bottom: 12px;
      line-height: 1.6;
      color: var(--muted);
    }
    .upload-zone {
      background: rgba(255,255,255,0.02);
      border: 2px dashed rgba(255,255,255,0.2);
      border-radius: 12px;
      padding: 40px;
      text-align: center;
      margin-bottom: 30px;
      transition: all 0.3s ease;
    }
    .upload-zone:hover {
      border-color: rgba(20,132,255,0.5);
      background: rgba(20,132,255,0.05);
    }
    .upload-zone.has-file {
      border-color: rgba(61,240,115,0.5);
      background: rgba(61,240,115,0.05);
    }
    .upload-icon {
      font-size: 48px;
      margin-bottom: 16px;
    }
    .file-input-wrapper {
      position: relative;
      display: inline-block;
      margin-top: 16px;
    }
    input[type="file"] {
      display: none;
    }
    .file-label {
      display: inline-block;
      padding: 12px 32px;
      background: #1484ff;
      color: #fff;
      border-radius: 8px;
      cursor: pointer;
      font-weight: 600;
      transition: all 0.2s;
    }
    .file-label:hover {
      background: #0066dd;
      transform: translateY(-2px);
    }
    .file-status {
      margin-top: 20px;
      padding: 16px;
      border-radius: 8px;
      font-size: 14px;
    }
    .file-status.success {
      background: rgba(61,240,115,0.1);
      border: 1px solid rgba(61,240,115,0.3);
      color: #3df073;
    }
    .file-status.error {
      background: rgba(255,90,90,0.1);
      border: 1px solid rgba(255,90,90,0.3);
      color: #ff5a5a;
    }
    .existing-file {
      background: rgba(61,240,115,0.1);
      border: 1px solid rgba(61,240,115,0.3);
      border-radius: 12px;
      padding: 24px;
      margin-bottom: 30px;
    }
    .existing-file-header {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-bottom: 12px;
    }
    .existing-file-icon {
      font-size: 32px;
    }
    .existing-file-info h3 {
      margin: 0 0 4px 0;
      color: #3df073;
      font-size: 16px;
    }
    .existing-file-info p {
      margin: 0;
      color: var(--muted);
      font-size: 13px;
    }
    .alert {
      padding: 16px;
      border-radius: 8px;
      margin-bottom: 24px;
      font-size: 14px;
    }
    .alert-error {
      background: rgba(255,90,90,0.1);
      border-left: 4px solid #ff5a5a;
      color: #ffb3b3;
    }
    .alert-success {
      background: rgba(61,240,115,0.1);
      border-left: 4px solid #3df073;
      color: #a0f0c3;
    }
    .actions {
      display: flex;
      gap: 16px;
      justify-content: center;
      margin-top: 40px;
    }
    .upload-progress {
      margin-top: 16px;
      display: none;
    }
    .progress-bar {
      width: 100%;
      height: 8px;
      background: rgba(255,255,255,0.1);
      border-radius: 4px;
      overflow: hidden;
    }
    .progress-fill {
      height: 100%;
      background: linear-gradient(90deg, #1484ff, #3df073);
      width: 0%;
      transition: width 0.3s ease;
    }
    .spinner {
      display: inline-block;
      width: 20px;
      height: 20px;
      border: 3px solid rgba(255,255,255,0.3);
      border-radius: 50%;
      border-top-color: #1484ff;
      animation: spin 1s ease-in-out infinite;
    }
    @keyframes spin {
      to { transform: rotate(360deg); }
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
          <span class="brand__sub">Fase 3: Informe Final</span>
        </div>
      </div>
      <div class="nav__user">
        <span><?= h($alumno['nombre']) ?></span>
        <a href="logout.php" class="btn btn--ghost btn--sm">Salir</a>
      </div>
    </div>
  </header>

  <main class="informe-container">
    <div class="header-box">
      <div style="font-size:64px; margin-bottom:20px">📋</div>
      <h1>Fase 3: Informe Final</h1>
      <p>
        Elabora un informe completo que documente tu trabajo en las Fases 1 y 2.<br>
        Este documento es crucial para la evaluación final del examen.
      </p>
    </div>

    <?php if ($errores): ?>
      <div class="alert alert-error">
        <?php foreach ($errores as $e): ?>
          <div>⚠ <?= h($e) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($mensaje): ?>
      <div class="alert alert-success">
        ✓ <?= h($mensaje) ?>
      </div>
    <?php endif; ?>

    <div class="instructions">
      <h2>📝 Requisitos del Informe</h2>
      <p>Tu informe debe incluir:</p>
      <ul>
        <li><strong>Introducción:</strong> Breve descripción del contexto y objetivos del examen</li>
        <li><strong>Fase 1 (Test de Conocimientos):</strong> Reflexión sobre las preguntas y conceptos clave</li>
        <li><strong>Fase 2 (CTF):</strong> Documentación detallada de tu metodología y hallazgos en cada misión</li>
        <li><strong>Conclusiones:</strong> Resumen de aprendizajes y dificultades encontradas</li>
        <li><strong>Bibliografía:</strong> Fuentes consultadas durante el examen</li>
      </ul>
      <p style="margin-top:20px; padding-top:20px; border-top:1px solid rgba(255,255,255,0.1)">
        <strong>Formato aceptado:</strong> PDF, DOC o DOCX<br>
        <strong>Tamaño máximo:</strong> 15 MB
      </p>
    </div>

    <?php if ($archivo_existente): ?>
      <div class="existing-file">
        <div class="existing-file-header">
          <div class="existing-file-icon">✅</div>
          <div class="existing-file-info">
            <h3>✓ Informe Recibido Correctamente</h3>
            <p style="font-weight:600; color:#3df073"><?= h($archivo_existente['nombre_original']) ?></p>
            <p style="font-size:12px; margin-top:4px">
              Subido el <?= date('d/m/Y H:i', strtotime($archivo_existente['subida_at'])) ?>
            </p>
          </div>
        </div>

        <div style="margin-top:20px; padding:16px; background:rgba(61,240,115,0.1); border-radius:8px; border:1px solid rgba(61,240,115,0.3)">
          <p style="margin:0 0 12px 0; font-size:14px; line-height:1.6">
            <strong>✓ Tu informe está guardado de forma segura.</strong><br>
            Como sabemos que puedes tener dudas sobre si se ha enviado correctamente,
            puedes hacer clic en el botón de abajo para descargar y verificar tu archivo.
            Es exactamente el mismo archivo que verá el profesor.
          </p>
          <a
            href="<?= h($archivo_existente['ruta_archivo']) ?>"
            download
            class="btn btn--primary"
            style="display:inline-block"
            target="_blank"
          >
            📥 Descargar mi informe para verificar
          </a>
        </div>

        <p style="margin-top:16px; color:var(--muted); font-size:13px">
          ℹ️ Si necesitas hacer alguna corrección, puedes subir un nuevo archivo para reemplazar el anterior.
        </p>
      </div>
    <?php endif; ?>

    <div class="upload-zone" id="uploadZone">
      <div class="upload-icon" id="uploadIcon">📤</div>
      <h3 style="margin:0 0 8px 0">
        <?= $archivo_existente ? 'Reemplazar Informe' : 'Subir Informe' ?>
      </h3>
      <p style="color:var(--muted); margin:0 0 16px 0">
        Arrastra el archivo aquí o haz clic para seleccionarlo
      </p>

      <div class="file-input-wrapper">
        <input
          type="file"
          id="archivoInforme"
          accept=".pdf,.doc,.docx"
        />
        <label for="archivoInforme" class="file-label">
          Seleccionar Archivo
        </label>
      </div>

      <div class="upload-progress" id="uploadProgress">
        <div style="margin-bottom:8px; color:var(--muted); font-size:13px">
          <span class="spinner"></span> Subiendo archivo...
        </div>
        <div class="progress-bar">
          <div class="progress-fill" id="progressFill"></div>
        </div>
      </div>

      <div id="uploadStatus"></div>
    </div>

    <div class="actions">
      <a href="bienvenida.php" class="btn btn--ghost btn--lg">
        Volver al Portal
      </a>

      <?php if ($archivo_existente): ?>
        <form method="post" style="display:inline">
          <?= csrf_field() ?>
          <input type="hidden" name="accion" value="finalizar">
          <button
            type="submit"
            class="btn btn--primary btn--lg"
            onclick="return confirm('¿Estás seguro de finalizar la Fase 3? No podrás realizar más cambios después.')"
          >
            Finalizar Fase 3
          </button>
        </form>
      <?php endif; ?>
    </div>
  </main>

  <script>
    const uploadZone = document.getElementById('uploadZone');
    const uploadIcon = document.getElementById('uploadIcon');
    const fileInput = document.getElementById('archivoInforme');
    const uploadStatus = document.getElementById('uploadStatus');
    const uploadProgress = document.getElementById('uploadProgress');
    const progressFill = document.getElementById('progressFill');
    const csrfToken = '<?= csrf_token() ?>';

    // Drag and drop
    uploadZone.addEventListener('dragover', (e) => {
      e.preventDefault();
      uploadZone.style.borderColor = 'rgba(20,132,255,0.8)';
      uploadZone.style.background = 'rgba(20,132,255,0.1)';
    });

    uploadZone.addEventListener('dragleave', () => {
      uploadZone.style.borderColor = '';
      uploadZone.style.background = '';
    });

    uploadZone.addEventListener('drop', (e) => {
      e.preventDefault();
      uploadZone.style.borderColor = '';
      uploadZone.style.background = '';

      const files = e.dataTransfer.files;
      if (files.length > 0) {
        handleFileUpload(files[0]);
      }
    });

    // File input change
    fileInput.addEventListener('change', (e) => {
      if (e.target.files.length > 0) {
        handleFileUpload(e.target.files[0]);
      }
    });

    function handleFileUpload(file) {
      // Validar extensión
      const ext = file.name.split('.').pop().toLowerCase();
      if (!['pdf', 'doc', 'docx'].includes(ext)) {
        showStatus('error', 'Solo se permiten archivos PDF, DOC o DOCX');
        return;
      }

      // Validar tamaño (15 MB)
      if (file.size > 15 * 1024 * 1024) {
        showStatus('error', 'El archivo no puede superar los 15 MB');
        return;
      }

      // Mostrar confirmación
      const confirmMsg = <?= $archivo_existente ? 'true' : 'false' ?>
        ? '¿Deseas reemplazar el archivo anterior con este nuevo archivo?'
        : '¿Confirmas la subida de este archivo?';

      if (!confirm(confirmMsg + '\n\nArchivo: ' + file.name)) {
        return;
      }

      // Subir archivo
      uploadFile(file);
    }

    function uploadFile(file) {
      const formData = new FormData();
      formData.append('archivo', file);
      formData.append('csrf_token', csrfToken);

      // Mostrar progreso
      uploadProgress.style.display = 'block';
      uploadStatus.innerHTML = '';

      const xhr = new XMLHttpRequest();

      xhr.upload.addEventListener('progress', (e) => {
        if (e.lengthComputable) {
          const percentComplete = (e.loaded / e.total) * 100;
          progressFill.style.width = percentComplete + '%';
        }
      });

      xhr.addEventListener('load', () => {
        uploadProgress.style.display = 'none';
        progressFill.style.width = '0%';

        if (xhr.status === 200) {
          try {
            const response = JSON.parse(xhr.responseText);
            if (response.success) {
              showStatus('success', '✓ Archivo subido correctamente: ' + response.filename);
              uploadZone.classList.add('has-file');
              uploadIcon.textContent = '✓';

              // Recargar página después de 2 segundos
              setTimeout(() => {
                window.location.reload();
              }, 2000);
            } else {
              showStatus('error', response.error || 'Error al subir el archivo');
            }
          } catch (e) {
            showStatus('error', 'Error al procesar la respuesta del servidor');
          }
        } else {
          showStatus('error', 'Error de conexión con el servidor');
        }
      });

      xhr.addEventListener('error', () => {
        uploadProgress.style.display = 'none';
        progressFill.style.width = '0%';
        showStatus('error', 'Error de red al subir el archivo');
      });

      xhr.open('POST', '../api/subir_informe.php');
      xhr.send(formData);
    }

    function showStatus(type, message) {
      uploadStatus.innerHTML = `<div class="file-status ${type}">${message}</div>`;
    }

    // Prevenir cierre accidental
    window.addEventListener('beforeunload', (e) => {
      <?php if (!$archivo_existente): ?>
        e.preventDefault();
        e.returnValue = '';
      <?php endif; ?>
    });
  </script>
</body>
</html>
