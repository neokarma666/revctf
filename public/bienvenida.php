<?php
/**
 * bienvenida.php - Portal de Acceso a Fases
 * Sistema v2.0
 *
 * Aquí el alumno introduce los códigos de acceso para cada fase:
 * - Fase 1 (Test)
 * - Fase 2 (CTF)
 * - Fase 3 (Informe)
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
    logout_alumno();
    header('Location: login.php?error=session_corrupted');
    exit;
}

// Cargar datos del alumno
$alumno = get_alumno_by_id($alumno_id);

if (!$alumno) {
    logout_alumno();
    header('Location: login.php?error=session_invalid');
    exit;
}

// Cargar edición
$edicion = db_fetch_one("SELECT * FROM ediciones WHERE id = ?", [$alumno['edicion_id']]);

if (!$edicion) {
    die('Error: Edición no encontrada.');
}

$errores = [];
$mensaje_exito = '';

// ============================================================================
// PROCESAR CÓDIGOS DE ACCESO
// ============================================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        $errores[] = 'Token de seguridad caducado. Recarga la página.';
    } else {
        $accion = $_POST['accion'] ?? '';

        // ACCESO AL TEST (Fase 1)
        if ($accion === 'acceder_test') {
            $codigo = strtoupper(trim($_POST['codigo_test'] ?? ''));
            $codigo_esperado = strtoupper(trim($edicion['codigo_acceso_test'] ?? ''));

            if (empty($codigo_esperado)) {
                $errores[] = 'No hay código configurado para el test en esta edición.';
            } elseif ($codigo !== $codigo_esperado) {
                $errores[] = 'Código de acceso al test incorrecto.';
            } else {
                // Código correcto - marcar inicio del test
                marcar_test_iniciado($alumno_id);
                header('Location: test.php');
                exit;
            }
        }

        // ACCESO AL CTF (Fase 2)
        elseif ($accion === 'acceder_ctf') {
            // Verificar que ha completado el test
            if ($alumno['test_finalizado_at'] === null) {
                $errores[] = 'Debes completar el test antes de acceder al CTF.';
            } else {
                $codigo = strtoupper(trim($_POST['codigo_ctf'] ?? ''));
                $codigo_esperado = strtoupper(trim($edicion['codigo_acceso_ctf'] ?? ''));

                if (empty($codigo_esperado)) {
                    $errores[] = 'No hay código configurado para el CTF en esta edición.';
                } elseif ($codigo !== $codigo_esperado) {
                    $errores[] = 'Código de acceso al CTF incorrecto.';
                } else {
                    // Código correcto - marcar inicio del CTF
                    marcar_ctf_iniciado($alumno_id);
                    header('Location: ctf.php');
                    exit;
                }
            }
        }

        // ACCESO AL INFORME (Fase 3)
        elseif ($accion === 'acceder_informe') {
            // Verificar que ha completado el CTF
            if ($alumno['ctf_finalizado_at'] === null) {
                $errores[] = 'Debes completar el CTF antes de acceder al informe.';
            } else {
                $codigo = strtoupper(trim($_POST['codigo_informe'] ?? ''));
                $codigo_esperado = strtoupper(trim($edicion['codigo_acceso_informe'] ?? ''));

                if (empty($codigo_esperado)) {
                    $errores[] = 'No hay código configurado para el informe en esta edición.';
                } elseif ($codigo !== $codigo_esperado) {
                    $errores[] = 'Código de acceso al informe incorrecto.';
                } else {
                    // Código correcto - marcar inicio del informe
                    marcar_informe_iniciado($alumno_id);
                    header('Location: informe.php');
                    exit;
                }
            }
        }
    }
}

// Determinar estado de cada fase
$fase1_completada = $alumno['test_finalizado_at'] !== null;
$fase2_disponible = $fase1_completada;
$fase2_completada = $alumno['ctf_finalizado_at'] !== null;
$fase3_disponible = $fase2_completada;
$fase3_completada = $alumno['informe_finalizado_at'] !== null;
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Bienvenida — OCC Examen</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="stylesheet" href="assets/css/main.css" />
  <style>
    .verify {
      background: linear-gradient(180deg, rgba(92,255,181,0.5), rgba(46,230,255,0.3));
      border: 1px solid rgba(255,255,255,0.10);
      backdrop-filter: blur(10px) saturate(130%);
      border-radius: 16px;
      padding: 14px 16px;
    }
    .verify .item { display:flex; justify-content:space-between; align-items:center; padding:4px 0 }
    .verify .label { font-size:13px; color:var(--muted) }
    .verify .val { font-size:13px; font-weight:700; color:var(--text); font-family:monospace }

    .access-wrap { margin-top:16px }
    .access-field {
      position:relative; display:flex; align-items:center; gap:8px;
      border-radius:12px; overflow:hidden; border:1px solid rgba(255,255,255,0.20)
    }
    .access-input {
      flex:1; border:none; background:rgba(255,255,255,0.04); color:var(--text);
      padding:10px 12px; font-size:14px; text-transform:uppercase;
    }
    .access-input:focus { outline:none; background:rgba(255,255,255,0.08) }
    .access-icon { padding-left:12px; font-size:18px; color:var(--muted) }

    .alert-danger {
      border-left:4px solid #ff5a5a;
      background:rgba(255,90,90,0.1);
      color:#ffb3b3;
      padding:12px;
      border-radius:8px;
      margin-bottom:16px;
      font-size:14px;
    }
    .alert-success {
      border-left:4px solid #3df073;
      background:rgba(61,240,115,0.1);
      color:#a0f0c3;
      padding:12px;
      border-radius:8px;
      margin-bottom:16px;
      font-size:14px;
    }
    .fase-box {
      background: rgba(255,255,255,0.02);
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 12px;
      padding: 20px;
      margin-bottom: 20px;
    }
    .fase-completada {
      border-left: 4px solid #3df073;
      background: rgba(61,240,115,0.05);
    }
    .fase-bloqueada {
      opacity: 0.5;
      pointer-events: none;
    }
    .logout-btn {
      position: absolute;
      top: 20px;
      right: 20px;
      padding: 8px 16px;
      background: rgba(255,90,90,0.2);
      border: 1px solid rgba(255,90,90,0.5);
      border-radius: 8px;
      color: #ff5a5a;
      text-decoration: none;
      font-size: 13px;
      transition: all 0.2s;
    }
    .logout-btn:hover {
      background: rgba(255,90,90,0.3);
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
          <span class="brand__sub">Portal de Examen</span>
        </div>
      </div>
    </div>
  </header>

  <main class="container" style="max-width:900px; margin:0 auto; padding:26px 20px; position:relative;">
    <a href="logout.php" class="logout-btn">🚪 Cerrar sesión</a>

    <section class="hero" style="text-align:center; padding:26px 20px">
      <h1 class="hero__title">Bienvenido, <?= h($alumno['nombre']) ?> 👋</h1>
      <p class="hero__lead" style="max-width:600px; margin:10px auto 0">
        Estás a punto de comenzar el proceso de certificación oficial.
      </p>
    </section>

    <section class="card" style="margin-top:20px; padding:18px 20px">
      <div class="verify">
        <div class="item"><span class="label">Alumno</span><span class="val"><?= h($alumno['nombre'] . ' ' . $alumno['apellidos']) ?></span></div>
        <div class="item"><span class="label">DNI</span><span class="val"><?= h($alumno['dni']) ?></span></div>
        <div class="item"><span class="label">Email</span><span class="val"><?= h($alumno['email']) ?></span></div>
        <div class="item"><span class="label">Edición</span><span class="val"><?= h($edicion['nombre']) ?></span></div>
      </div>

      <h2 style="margin:24px 0 10px 0; font-size:18px">Estado del Examen</h2>

      <?php if ($errores): ?>
        <div class="alert-danger">
          <?php foreach ($errores as $error): ?>
            <div>⚠ <?= h($error) ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if ($mensaje_exito): ?>
        <div class="alert-success">
          ✅ <?= h($mensaje_exito) ?>
        </div>
      <?php endif; ?>

      <!-- FASE 1: TEST -->
      <div class="fase-box <?= $fase1_completada ? 'fase-completada' : '' ?>">
        <h3>📝 Fase 1: Test (100 preguntas)</h3>

        <?php if ($fase1_completada): ?>
          <div style="color:#3df073; font-weight:600; margin-top:10px">
            ✅ Fase completada · Nota: <?= number_format($alumno['nota_test'], 2) ?> / 80
          </div>
        <?php else: ?>
          <p style="font-size:14px; color:var(--muted); margin-bottom:20px">
            Introduce el código proporcionado por el instructor para desbloquear la Fase 1.
          </p>
          <form method="post" class="access-wrap">
            <?= csrf_field() ?>
            <input type="hidden" name="accion" value="acceder_test">

            <div class="access-field">
              <span class="access-icon">🔒</span>
              <input
                name="codigo_test"
                class="access-input"
                placeholder="Código de acceso"
                autocomplete="off"
                required
              />
            </div>

            <button class="btn btn--primary" style="margin-top:10px" type="submit">
              Comenzar Test
            </button>
          </form>
        <?php endif; ?>
      </div>

      <!-- FASE 2: CTF -->
      <div class="fase-box <?= $fase2_completada ? 'fase-completada' : '' ?> <?= !$fase2_disponible ? 'fase-bloqueada' : '' ?>">
        <h3>🛡️ Fase 2: CTF (Capture The Flag)</h3>

        <?php if (!$fase2_disponible): ?>
          <p style="font-size:13px; color:var(--muted)">
            ⏳ Pendiente de completar Fase 1
          </p>
        <?php elseif ($fase2_completada): ?>
          <div style="color:#3df073; font-weight:600; margin-top:10px">
            ✅ Fase completada · Nota: <?= number_format($alumno['nota_ctf'], 2) ?> / 75
          </div>
          <a href="ctf.php" class="btn btn--ghost" style="margin-top:10px">
            Ver resultados CTF
          </a>
        <?php else: ?>
          <p style="font-size:14px; color:var(--muted); margin-bottom:20px">
            Introduce el código proporcionado por el instructor para acceder al CTF.
          </p>
          <form method="post" class="access-wrap">
            <?= csrf_field() ?>
            <input type="hidden" name="accion" value="acceder_ctf">

            <div class="access-field">
              <span class="access-icon">🚩</span>
              <input
                name="codigo_ctf"
                class="access-input"
                placeholder="Código Fase 2"
                autocomplete="off"
                required
              />
            </div>

            <button class="btn btn--primary" style="margin-top:10px" type="submit">
              Acceder al CTF
            </button>
          </form>
        <?php endif; ?>
      </div>

      <!-- FASE 3: INFORME -->
      <div class="fase-box <?= $fase3_completada ? 'fase-completada' : '' ?> <?= !$fase3_disponible ? 'fase-bloqueada' : '' ?>">
        <h3>📄 Fase 3: Informe de Investigación</h3>

        <?php if (!$fase3_disponible): ?>
          <p style="font-size:13px; color:var(--muted)">
            ⏳ Pendiente de completar Fase 2
          </p>
        <?php elseif ($fase3_completada): ?>
          <div style="color:#3df073; font-weight:600; margin-top:10px">
            ✅ Informe entregado · Estado: <?= h(ucfirst($alumno['nota_informe'])) ?>
          </div>
        <?php else: ?>
          <p style="font-size:14px; color:var(--muted); margin-bottom:20px">
            Introduce el código para acceder a la entrega del informe final.
          </p>
          <form method="post" class="access-wrap">
            <?= csrf_field() ?>
            <input type="hidden" name="accion" value="acceder_informe">

            <div class="access-field">
              <span class="access-icon">📋</span>
              <input
                name="codigo_informe"
                class="access-input"
                placeholder="Código Fase 3"
                autocomplete="off"
                required
              />
            </div>

            <button class="btn btn--primary" style="margin-top:10px" type="submit">
              Acceder al Informe
            </button>
          </form>
        <?php endif; ?>
      </div>

    </section>
  </main>
</body>
</html>
