<?php
/**
 * finalizado.php - Página de finalización del examen
 * Sistema v2.0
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

// Cargar datos del alumno
$alumno = get_alumno_by_id($alumno_id);

if (!$alumno) {
    logout_alumno();
    header('Location: login.php');
    exit;
}

// Cargar edición
$edicion = db_fetch_one("SELECT nombre FROM ediciones WHERE id = ?", [$alumno['edicion_id']]);
$edicion_nombre = $edicion ? $edicion['nombre'] : 'Desconocida';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Examen Finalizado — OCC</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/main.css" />
  <style>
    .success-box {
      background: linear-gradient(180deg, rgba(61,240,115,0.15), rgba(46,230,255,0.1));
      border: 2px solid rgba(61,240,115,0.3);
      border-radius: 20px;
      padding: 40px;
      text-align: center;
      max-width: 600px;
      margin: 60px auto;
    }
    .check-icon {
      font-size: 80px;
      line-height: 1;
      margin-bottom: 20px;
      animation: scaleIn 0.5s ease-out;
    }
    @keyframes scaleIn {
      from { transform: scale(0); opacity: 0; }
      to { transform: scale(1); opacity: 1; }
    }
    .stats-grid {
      display: grid;
      grid-template-columns: 1fr 1fr 1fr;
      gap: 20px;
      margin: 30px 0;
    }
    .stat-box {
      background: rgba(255,255,255,0.03);
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 12px;
      padding: 20px;
    }
    .stat-label {
      font-size: 12px;
      color: var(--muted);
      text-transform: uppercase;
      letter-spacing: 0.5px;
      margin-bottom: 8px;
    }
    .stat-value {
      font-size: 28px;
      font-weight: 700;
      color: #3df073;
    }
    @media (max-width: 768px) {
      .stats-grid { grid-template-columns: 1fr; }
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
          <span class="brand__sub">Examen Oficial</span>
        </div>
      </div>
    </div>
  </header>

  <main class="container">
    <div class="success-box">
      <div class="check-icon">🎉</div>
      <h1 style="margin:0 0 10px 0; font-size:32px">¡Felicidades, <?= h($alumno['nombre']) ?>!</h1>
      <p style="font-size:18px; color:#3df073; margin:10px 0; font-weight:600">
        Has completado con éxito el examen OCC
      </p>
      <p style="font-size:14px; color:var(--muted); margin:0; line-height:1.6">
        Tres fases, múltiples desafíos, y aquí estás.<br>
        Buen trabajo, agente. 🛡️
      </p>

      <div style="margin:40px 0; padding:30px; background:rgba(61,240,115,0.1); border-radius:12px">
        <div style="font-size:48px; margin-bottom:16px">✓</div>
        <h2 style="margin:0 0 12px 0; font-size:20px; color:#3df073">Misión Cumplida</h2>
        <p style="font-size:14px; color:var(--muted); line-height:1.8; margin:0">
          Has demostrado tus habilidades en:<br>
          <strong>🧠 Análisis teórico</strong> · <strong>🔍 Investigación OSINT</strong> · <strong>📊 Documentación técnica</strong>
        </p>
      </div>

      <div style="margin-top:30px; padding-top:30px; border-top:1px solid rgba(255,255,255,0.1)">
        <h3 style="margin:0 0 10px 0; font-size:16px">¿Y ahora qué?</h3>
        <p style="font-size:14px; color:var(--muted); line-height:1.6">
          Tu trabajo ha sido registrado correctamente en el sistema.<br>
          Los profesores revisarán tus respuestas y te comunicarán los resultados oficiales próximamente.
        </p>

        <div style="margin-top:20px; padding:16px; background:rgba(255,255,255,0.03); border-radius:8px">
          <p style="font-size:13px; color:var(--muted); margin:0">
            <strong>📅 Edición:</strong> <?= h($edicion_nombre) ?><br>
            <strong>🕐 Finalizado el:</strong> <?= date('d/m/Y') ?> a las <?= date('H:i') ?>
          </p>
        </div>

        <div style="margin-top:24px; padding:16px; background:rgba(20,132,255,0.1); border-radius:8px; border-left:3px solid #1484ff">
          <p style="font-size:13px; color:var(--muted); line-height:1.6; margin:0">
            💡 <strong>Consejo:</strong> Mientras esperas los resultados, es buen momento para repasar
            las técnicas de OSINT que utilizaste durante el CTF y explorar nuevas herramientas.
            La curiosidad es el mejor aliado en ciberseguridad.
          </p>
        </div>
      </div>

      <div style="margin-top:30px">
        <p style="font-size:12px; color:#8b949e; margin-bottom:16px">
          Puedes cerrar esta ventana de forma segura.
        </p>
        <a href="logout.php" class="btn btn--ghost">Cerrar sesión</a>
      </div>
    </div>
  </main>

  <footer class="footer" style="margin-top:40px">
    <div class="container footer__wrap">
      <div class="footer__brand">
        <img src="assets/img/occm1.jpg" alt="" class="footer__logo">
        <div>
          <strong>Colegio Profesional de la Criminología de Madrid</strong><br>
          Operation Cyberintelligence Certificate
        </div>
      </div>
    </div>
  </footer>
</body>
</html>
