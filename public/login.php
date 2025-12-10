<?php
/**
 * login.php - Reingreso al examen con Email + PIN
 * Sistema v2.0 - Arquitectura refactorizada
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

// Iniciar sesión
init_session();

// Si ya está autenticado, redirigir a recuperar
if (is_authenticated()) {
    header('Location: recuperar.php');
    exit;
}

$errores = [];
$email_value = '';

// Mostrar mensaje de error si viene del parámetro URL
if (isset($_GET['error'])) {
    if ($_GET['error'] === 'session_corrupted') {
        $errores[] = '⚠️ SESIÓN CORRUPTA DETECTADA: Otro usuario ha iniciado sesión en este navegador. Por favor, ingresa de nuevo con tus credenciales.';
    } elseif ($_GET['error'] === 'session_invalid') {
        $errores[] = 'Tu sesión ha expirado o no es válida. Por favor, ingresa de nuevo.';
    }
}

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        $errores[] = 'Sesión caducada. Por favor, recarga la página.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $pin = trim($_POST['pin'] ?? '');

        $email_value = $email; // Para mantener el valor en el formulario

        // Validaciones básicas
        if (empty($email)) {
            $errores[] = 'El email es obligatorio.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errores[] = 'Formato de email incorrecto.';
        }

        if (empty($pin)) {
            $errores[] = 'El PIN es obligatorio.';
        } elseif (!preg_match('/^\d{4}$/', $pin)) {
            $errores[] = 'El PIN debe tener 4 dígitos.';
        }

        // Intentar autenticación
        if (empty($errores)) {
            $alumno = authenticate_alumno($email, $pin);

            if ($alumno) {
                // Login exitoso
                set_alumno_session($alumno);

                // Redirigir al recuperador para que detecte dónde estaba
                header('Location: recuperar.php');
                exit;
            } else {
                $errores[] = 'Credenciales no válidas. Verifica tu email y PIN.';

                // Pequeña pausa para prevenir ataques de fuerza bruta
                usleep(500000); // 0.5 segundos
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
  <title>Acceso — OCC Examen</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/main.css" />
  <style>
    /* Estilos específicos para login */
    body { display: flex; flex-direction: column; min-height: 100vh; }
    .main-login { flex: 1; display: flex; align-items: center; justify-content: center; padding: 20px; }
    .card-login {
      max-width: 400px; width: 100%; padding: 30px; border-radius: 16px;
      background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.1);
      backdrop-filter: blur(10px);
    }

    .input-group { margin-bottom: 16px; }
    .input-group label {
      display: block; font-size: 13px; color: var(--muted);
      margin-bottom: 6px; font-weight: 600;
    }
    .input-field {
      width: 100%; padding: 12px 14px; border-radius: 10px;
      border: 1px solid rgba(255,255,255,0.15);
      background: rgba(0,0,0,0.2); color: white; font-size: 15px;
      transition: border-color 0.2s;
    }
    .input-field:focus {
      outline: none; border-color: var(--accent); background: rgba(0,0,0,0.4);
    }

    .btn-full { width: 100%; margin-top: 10px; font-size: 15px; padding: 12px; }
    .brand-center {
      display: flex; flex-direction: column; align-items: center;
      margin-bottom: 24px; text-align: center;
    }
    .brand-center img { height: 40px; margin-bottom: 12px; border-radius: 6px; }
    .brand-center h1 { font-size: 20px; margin: 0; font-weight: 700; color: #fff; }
    .brand-center p { font-size: 13px; color: var(--muted); margin: 4px 0 0 0; }

    .alert-box {
      background: rgba(255, 90, 90, 0.1); border-left: 3px solid #ff5a5a;
      padding: 12px; border-radius: 8px; font-size: 13px; margin-bottom: 20px;
      color: #ffb3b3;
    }
    .alert-box div { margin-bottom: 4px; }
    .alert-box div:last-child { margin-bottom: 0; }
  </style>
</head>
<body>
  <header class="nav">
    <div class="nav__wrap">
      <div class="brand">
        <img src="assets/img/occlogo.jpg" alt="OCC" class="brand__logo" />
        <div class="brand__txt">
          <span class="brand__title">Operation Cyberintelligence</span>
          <span class="brand__sub">Portal de Examen Oficial</span>
        </div>
      </div>
      <nav class="nav__links">
        <a href="index.html" class="nav__link">Volver</a>
      </nav>
    </div>
  </header>

  <div class="main-login">
    <form method="post" class="card-login">
      <div class="brand-center">
        <img src="assets/img/occlogo.jpg" alt="Logo">
        <h1>Reingreso Seguro</h1>
        <p>Introduce tus credenciales para restaurar sesión.</p>
      </div>

      <?php if ($errores): ?>
        <div class="alert-box">
          <?php foreach ($errores as $error): ?>
            <div>⚠ <?= h($error) ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?= csrf_field() ?>

      <div class="input-group">
        <label for="email">Correo electrónico</label>
        <input
          id="email"
          name="email"
          type="email"
          class="input-field"
          placeholder="alumno@ejemplo.com"
          value="<?= h($email_value) ?>"
          required
          autofocus
        />
      </div>

      <div class="input-group">
        <label for="pin">PIN de acceso (4 dígitos)</label>
        <input
          id="pin"
          name="pin"
          type="password"
          inputmode="numeric"
          pattern="\d{4}"
          maxlength="4"
          class="input-field"
          placeholder="••••"
          required
        />
      </div>

      <button class="btn btn--primary btn-full" type="submit">Restaurar Sesión</button>

      <div style="text-align:center; margin-top:16px;">
        <a href="registro.php" style="font-size:13px; color:var(--muted); text-decoration:none;">
          ¿Aún no tienes cuenta? Regístrate
        </a>
      </div>
    </form>
  </div>

  <script>
    // Auto-formatear PIN para que solo acepte números
    document.getElementById('pin').addEventListener('input', function(e) {
      this.value = this.value.replace(/\D/g, '');
    });
  </script>
</body>
</html>
