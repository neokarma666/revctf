<?php
/**
 * recuperar.php - Cerebro de Recuperación y Redirección Inteligente
 * Sistema v2.0
 *
 * Este archivo detecta automáticamente dónde estaba el alumno y lo redirige:
 * - Si no ha finalizado el test -> test.php
 * - Si no ha finalizado el CTF -> ctf.php
 * - Si no ha finalizado el informe -> informe.php
 * - Si no ha empezado nada -> bienvenida.php
 * - Si ha terminado todo -> finalizado.php
 *
 * CRÍTICO: Este es el punto de entrada después de login/registro
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

// Iniciar sesión
init_session();

// Requerir autenticación
require_auth('login.php');

$alumno_id = get_current_alumno_id();
$pdo = get_db();

// VALIDAR INTEGRIDAD DE SESIÓN
if (!validate_session_integrity($alumno_id)) {
    log_message('ERROR', "Sesión corrupta en recuperar.php para alumno {$alumno_id}");
    logout_alumno();
    header('Location: login.php?error=session_corrupted');
    exit;
}

// Cargar datos del alumno
$alumno = get_alumno_by_id($alumno_id);

if (!$alumno) {
    log_message('ERROR', "Alumno no encontrado en recuperar.php: {$alumno_id}");
    logout_alumno();
    header('Location: login.php?error=session_invalid');
    exit;
}

$nombre_alumno = $alumno['nombre'];

// ============================================================================
// LÓGICA DE REDIRECCIÓN INTELIGENTE
// ============================================================================

$target_url = 'bienvenida.php'; // Por defecto

// CASO 1: Test en curso o no finalizado
if ($alumno['test_iniciado_at'] !== null && $alumno['test_finalizado_at'] === null) {
    $target_url = 'test.php';
}
// CASO 2: Test finalizado, CTF en curso o no finalizado
elseif ($alumno['test_finalizado_at'] !== null && $alumno['ctf_iniciado_at'] !== null && $alumno['ctf_finalizado_at'] === null) {
    $target_url = 'ctf.php';
}
// CASO 3: CTF finalizado, Informe en curso o no finalizado
elseif ($alumno['ctf_finalizado_at'] !== null && $alumno['informe_iniciado_at'] !== null && $alumno['informe_finalizado_at'] === null) {
    $target_url = 'informe.php';
}
// CASO 4: Todo finalizado
elseif ($alumno['informe_finalizado_at'] !== null) {
    $target_url = 'finalizado.php';
}
// CASO 5: Test finalizado pero CTF no iniciado -> Volver a bienvenida para introducir código
elseif ($alumno['test_finalizado_at'] !== null && $alumno['ctf_iniciado_at'] === null) {
    $target_url = 'bienvenida.php';
}
// CASO 6: CTF finalizado pero Informe no iniciado -> Volver a bienvenida para introducir código
elseif ($alumno['ctf_finalizado_at'] !== null && $alumno['informe_iniciado_at'] === null) {
    $target_url = 'bienvenida.php';
}

// Actualizar fase actual en sesión
$_SESSION['fase_actual'] = $alumno['fase_actual'];

log_message('INFO', "Recuperación de sesión - Alumno {$alumno_id} redirigido a: {$target_url}");
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Restaurando sesión...</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg: #050609;
      --accent: #1484ff;
      --text: #e0e6ed;
    }
    body {
      background-color: var(--bg);
      color: var(--text);
      font-family: 'Inter', sans-serif;
      display: flex;
      align-items: center;
      justify-content: center;
      height: 100vh;
      margin: 0;
      overflow: hidden;
    }
    .loader-box {
      text-align: center;
      animation: fadeIn 0.8s ease-out;
    }
    h2 {
      font-size: 22px;
      margin-bottom: 8px;
      font-weight: 700;
    }
    p {
      color: #8b949e;
      font-size: 14px;
      margin-top: 0;
    }
    .spinner {
      width: 50px;
      height: 50px;
      border: 4px solid rgba(20, 132, 255, 0.2);
      border-radius: 50%;
      border-top-color: var(--accent);
      animation: spin 1s ease-in-out infinite;
      margin: 0 auto 24px auto;
    }
    @keyframes spin {
      to { transform: rotate(360deg); }
    }
    @keyframes fadeIn {
      from {
        opacity: 0;
        transform: translateY(10px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }
    .progress-bar {
      width: 300px;
      height: 4px;
      background: rgba(255,255,255,0.1);
      border-radius: 2px;
      margin: 20px auto 0;
      overflow: hidden;
    }
    .progress-bar-fill {
      height: 100%;
      background: linear-gradient(90deg, #1484ff, #00d4ff);
      width: 0%;
      animation: progress 1.5s ease-out forwards;
    }
    @keyframes progress {
      to { width: 100%; }
    }
  </style>
  <meta http-equiv="refresh" content="1.5;url=<?= h($target_url) ?>">
</head>
<body>
  <div class="loader-box">
    <div class="spinner"></div>
    <h2>Hola de nuevo, <?= h($nombre_alumno) ?> 👋</h2>
    <p>Recuperando tus datos y restaurando sesión segura...</p>
    <div class="progress-bar">
      <div class="progress-bar-fill"></div>
    </div>
  </div>

  <script>
    // Redirigir después de 1.5 segundos (backup por si el meta refresh falla)
    setTimeout(function() {
      window.location.href = '<?= h($target_url) ?>';
    }, 1500);
  </script>
</body>
</html>
