<?php
/**
 * registro.php - Alta del alumno
 * Sistema v2.0 - Arquitectura refactorizada con validación robusta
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
$form_data = [
    'nombre' => '',
    'apellidos' => '',
    'dni' => '',
    'email' => '',
];

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        $errores[] = 'Token de seguridad caducado. Actualiza la página.';
    } else {
        // Recoger y limpiar datos
        $form_data = [
            'nombre' => trim($_POST['nombre'] ?? ''),
            'apellidos' => trim($_POST['apellidos'] ?? ''),
            'dni' => trim($_POST['dni'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'pin' => trim($_POST['pin'] ?? ''),
            'pin_confirm' => trim($_POST['pin_confirm'] ?? ''),
        ];

        // Validaciones
        if (empty($form_data['nombre']) || mb_strlen($form_data['nombre']) < 2) {
            $errores[] = 'El nombre es obligatorio (mínimo 2 caracteres).';
        }

        if (empty($form_data['apellidos']) || mb_strlen($form_data['apellidos']) < 2) {
            $errores[] = 'Los apellidos son obligatorios (mínimo 2 caracteres).';
        }

        if (empty($form_data['dni']) || mb_strlen($form_data['dni']) < 5) {
            $errores[] = 'El DNI/NIE es obligatorio.';
        }

        if (empty($form_data['email'])) {
            $errores[] = 'El email es obligatorio.';
        } elseif (!filter_var($form_data['email'], FILTER_VALIDATE_EMAIL)) {
            $errores[] = 'El formato del email no es válido.';
        }

        if (empty($form_data['pin'])) {
            $errores[] = 'El PIN es obligatorio.';
        } elseif (!preg_match('/^\d{4}$/', $form_data['pin'])) {
            $errores[] = 'El PIN debe tener exactamente 4 dígitos.';
        } elseif ($form_data['pin'] !== $form_data['pin_confirm']) {
            $errores[] = 'Los PINs no coinciden.';
        }

        // Intentar registro
        if (empty($errores)) {
            try {
                $alumno_id = register_alumno($form_data);

                if ($alumno_id) {
                    // Registro exitoso - cargar alumno y establecer sesión
                    $alumno = get_alumno_by_id($alumno_id);

                    if ($alumno) {
                        set_alumno_session($alumno);

                        // Redirigir a bienvenida
                        header('Location: bienvenida.php');
                        exit;
                    }
                } else {
                    $errores[] = 'No se pudo completar el registro. El email podría estar ya registrado.';
                }
            } catch (Exception $e) {
                log_message('ERROR', 'Error en registro: ' . $e->getMessage());
                $errores[] = 'Error al procesar el registro. Inténtalo de nuevo.';
            }
        }
    }
}

// Obtener nombre de la edición activa
$edicion_nombre = 'edición activa';
try {
    $pdo = get_db();
    $edicion_id = get_active_edition_id($pdo);
    $edicion = db_fetch_one("SELECT nombre FROM ediciones WHERE id = ?", [$edicion_id]);
    if ($edicion) {
        $edicion_nombre = $edicion['nombre'];
    }
} catch (Exception $e) {
    log_message('ERROR', 'Error obteniendo edición: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Registro — OCC Examen</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="stylesheet" href="assets/css/main.css" />
  <style>
    .note { font-size:13px; color:var(--muted); margin-top:6px; }
    .input {
      width:100%; padding:12px; border-radius:12px;
      border:1px solid rgba(255,255,255,.15);
      background:rgba(255,255,255,.06); color:var(--text);
    }
    .input:focus { outline:2px solid var(--accent); }
    .alert {
      padding:12px; border-radius:8px; margin:14px 0;
      border-left:4px solid var(--danger);
      background:rgba(255,90,90,.1); color:#ffb3b3;
    }
    .alert div { margin-bottom: 4px; }
    .alert div:last-child { margin-bottom: 0; }
    .form-grid {
      display:grid; grid-template-columns:1fr 1fr; gap:12px;
    }
    @media (max-width: 768px) {
      .form-grid { grid-template-columns: 1fr; }
    }
    .info-box {
      background: rgba(20, 132, 255, 0.1);
      border-left: 4px solid #1484ff;
      padding: 12px;
      border-radius: 8px;
      margin-bottom: 20px;
      font-size: 14px;
      color: #8bb4e0;
    }
  </style>
</head>
<body>
  <header class="nav">
    <div class="nav__wrap">
      <div class="brand">
        <img src="assets/img/occlogo.jpg" alt="OCC" class="brand__logo" />
        <div class="brand__txt">
          <span class="brand__title">Operation Cyberintelligence Certificate</span>
          <span class="brand__sub">Examen oficial · Registro</span>
        </div>
      </div>
      <nav class="nav__links">
        <a href="index.html" class="nav__link">Inicio</a>
        <a href="login.php" class="btn btn--ghost">Reingresar</a>
      </nav>
    </div>
  </header>

  <main class="container" style="max-width:760px; padding:32px 20px">
    <h1 style="margin:0 0 10px 0">Registro de alumno</h1>
    <p class="hero__lead">
      Introduce tus datos. Se asociarán a la <strong><?= h($edicion_nombre) ?></strong>.
    </p>

    <div class="info-box">
      <strong>ℹ️ Importante:</strong> Memoriza tu PIN de 4 dígitos. Lo necesitarás junto con tu email
      para volver a entrar si se cierra la sesión o cambias de ordenador.
    </div>

    <?php if ($errores): ?>
      <div class="alert">
        <?php foreach ($errores as $error): ?>
          <div>⚠ <?= h($error) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="post" class="card glass" style="padding:20px; margin-top:10px">
      <?= csrf_field() ?>

      <div class="form-grid">
        <div>
          <label for="nombre">Nombre *</label>
          <input
            id="nombre"
            name="nombre"
            class="input"
            value="<?= h($form_data['nombre']) ?>"
            required
            maxlength="100"
          />
        </div>
        <div>
          <label for="apellidos">Apellidos *</label>
          <input
            id="apellidos"
            name="apellidos"
            class="input"
            value="<?= h($form_data['apellidos']) ?>"
            required
            maxlength="150"
          />
        </div>
      </div>

      <div class="form-grid" style="margin-top:12px">
        <div>
          <label for="dni">DNI/NIE *</label>
          <input
            id="dni"
            name="dni"
            class="input"
            value="<?= h($form_data['dni']) ?>"
            required
            maxlength="20"
            placeholder="12345678A"
          />
        </div>
        <div>
          <label for="email">Email *</label>
          <input
            id="email"
            name="email"
            type="email"
            class="input"
            value="<?= h($form_data['email']) ?>"
            required
            maxlength="190"
            placeholder="alumno@ejemplo.com"
          />
        </div>
      </div>

      <div style="margin-top:20px; padding-top:20px; border-top:1px solid rgba(255,255,255,0.1)">
        <h3 style="margin:0 0 12px 0; font-size:16px">PIN de reingreso</h3>

        <div class="form-grid">
          <div>
            <label for="pin">PIN (4 dígitos) *</label>
            <input
              id="pin"
              name="pin"
              type="password"
              inputmode="numeric"
              pattern="\d{4}"
              maxlength="4"
              class="input"
              placeholder="••••"
              required
            />
          </div>
          <div>
            <label for="pin_confirm">Confirmar PIN *</label>
            <input
              id="pin_confirm"
              name="pin_confirm"
              type="password"
              inputmode="numeric"
              pattern="\d{4}"
              maxlength="4"
              class="input"
              placeholder="••••"
              required
            />
          </div>
        </div>

        <div class="note">
          <strong>⚠️ Importante:</strong> Memoriza este PIN. Lo necesitarás junto con tu email
          para entrar si se cierra la sesión.
        </div>
      </div>

      <div style="display:flex; gap:12px; margin-top:24px">
        <button class="btn btn--primary" type="submit">Registrarme</button>
        <a class="btn btn--ghost" href="index.html">Cancelar</a>
      </div>
    </form>
  </main>

  <script>
    // Auto-formatear campos de PIN para que solo acepten números
    const pinFields = document.querySelectorAll('#pin, #pin_confirm');
    pinFields.forEach(field => {
      field.addEventListener('input', function() {
        this.value = this.value.replace(/\D/g, '');
      });
    });

    // Validar que los PINs coincidan antes de enviar
    document.querySelector('form').addEventListener('submit', function(e) {
      const pin = document.getElementById('pin').value;
      const pinConfirm = document.getElementById('pin_confirm').value;

      if (pin !== pinConfirm) {
        e.preventDefault();
        alert('Los PINs no coinciden. Por favor, verifica.');
        document.getElementById('pin_confirm').focus();
      }
    });
  </script>
</body>
</html>
