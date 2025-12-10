<?php
/**
 * admin/index.php - Dashboard Principal del Administrador
 * Sistema v2.0
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

init_session();
require_admin('login.php');

$pdo = get_db();

// Obtener estadísticas generales
$stats = [];

// Total de alumnos
$stats['total_alumnos'] = (int)db_fetch_value("SELECT COUNT(*) FROM alumnos WHERE deleted_at IS NULL");

// Alumnos por fase
$stats['en_test'] = (int)db_fetch_value(
    "SELECT COUNT(*) FROM alumnos WHERE test_iniciado_at IS NOT NULL AND test_finalizado_at IS NULL"
);
$stats['en_ctf'] = (int)db_fetch_value(
    "SELECT COUNT(*) FROM alumnos WHERE ctf_iniciado_at IS NOT NULL AND ctf_finalizado_at IS NULL"
);
$stats['en_informe'] = (int)db_fetch_value(
    "SELECT COUNT(*) FROM alumnos WHERE informe_iniciado_at IS NOT NULL AND informe_finalizado_at IS NULL"
);
$stats['finalizados'] = (int)db_fetch_value(
    "SELECT COUNT(*) FROM alumnos WHERE informe_finalizado_at IS NOT NULL"
);

// Total de preguntas
$stats['total_preguntas'] = (int)db_fetch_value("SELECT COUNT(*) FROM preguntas_test WHERE activa = 1");
$stats['preguntas_test'] = (int)db_fetch_value("SELECT COUNT(*) FROM preguntas_test WHERE tipo = 'test' AND activa = 1");
$stats['preguntas_cortas'] = (int)db_fetch_value("SELECT COUNT(*) FROM preguntas_test WHERE tipo = 'corta' AND activa = 1");

// Pendientes de revisión
$stats['cortas_pendientes'] = (int)db_fetch_value(
    "SELECT COUNT(*) FROM respuestas_test WHERE requiere_revision = 1 AND revisada = 0"
);

$admin_user = $_SESSION['admin_user'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin Panel — OCC</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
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
      background: linear-gradient(135deg, #1e3a5f 0%, #0f1a2e 100%);
      border-radius: 16px;
      padding: 30px;
      margin-bottom: 30px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.3);
    }
    .header h1 { font-size: 32px; margin-bottom: 8px; }
    .header p { color: #8b949e; }
    .logout {
      float: right;
      padding: 8px 16px;
      background: rgba(255,90,90,0.2);
      border: 1px solid rgba(255,90,90,0.5);
      border-radius: 8px;
      color: #ff5a5a;
      text-decoration: none;
      font-size: 13px;
    }
    .logout:hover { background: rgba(255,90,90,0.3); }
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 20px;
      margin-bottom: 30px;
    }
    .stat-card {
      background: rgba(255,255,255,0.03);
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 12px;
      padding: 24px;
      transition: transform 0.2s;
    }
    .stat-card:hover { transform: translateY(-4px); }
    .stat-value {
      font-size: 40px;
      font-weight: 700;
      color: #1484ff;
      margin: 10px 0;
    }
    .stat-label {
      font-size: 13px;
      color: #8b949e;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    .menu-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 20px;
    }
    .menu-card {
      background: rgba(255,255,255,0.03);
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 12px;
      padding: 24px;
      text-decoration: none;
      color: inherit;
      display: block;
      transition: all 0.2s;
    }
    .menu-card:hover {
      border-color: #1484ff;
      background: rgba(20,132,255,0.1);
      transform: translateY(-4px);
    }
    .menu-icon {
      font-size: 40px;
      margin-bottom: 12px;
    }
    .menu-title {
      font-size: 18px;
      font-weight: 700;
      margin-bottom: 8px;
    }
    .menu-desc {
      font-size: 13px;
      color: #8b949e;
      line-height: 1.5;
    }
    .badge {
      display: inline-block;
      background: rgba(255,90,90,0.2);
      color: #ff5a5a;
      padding: 4px 8px;
      border-radius: 6px;
      font-size: 11px;
      font-weight: 700;
      margin-left: 8px;
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="header">
      <a href="logout.php" class="logout">🚪 Cerrar sesión</a>
      <h1>👨‍💼 Panel de Administración</h1>
      <p>Bienvenido, <?= h($admin_user) ?></p>
    </div>

    <h2 style="margin-bottom:16px; font-size:20px">📊 Estadísticas Generales</h2>
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-label">Total Alumnos</div>
        <div class="stat-value"><?= $stats['total_alumnos'] ?></div>
      </div>

      <div class="stat-card">
        <div class="stat-label">En Test</div>
        <div class="stat-value"><?= $stats['en_test'] ?></div>
      </div>

      <div class="stat-card">
        <div class="stat-label">En CTF</div>
        <div class="stat-value"><?= $stats['en_ctf'] ?></div>
      </div>

      <div class="stat-card">
        <div class="stat-label">En Informe</div>
        <div class="stat-value"><?= $stats['en_informe'] ?></div>
      </div>

      <div class="stat-card">
        <div class="stat-label">Finalizados</div>
        <div class="stat-value" style="color:#3df073"><?= $stats['finalizados'] ?></div>
      </div>

      <div class="stat-card">
        <div class="stat-label">Pendientes Revisión</div>
        <div class="stat-value" style="color:#ffc85a"><?= $stats['cortas_pendientes'] ?></div>
      </div>
    </div>

    <h2 style="margin:30px 0 16px 0; font-size:20px">🛠️ Herramientas</h2>
    <div class="menu-grid">
      <a href="importar_gift.php" class="menu-card">
        <div class="menu-icon">📥</div>
        <div class="menu-title">Importar Preguntas GIFT</div>
        <div class="menu-desc">
          Importa preguntas tipo test y cortas desde formato GIFT.
          El orden de importación se preserva.
        </div>
        <div style="margin-top:12px; font-size:12px; color:#8b949e">
          <strong><?= $stats['preguntas_test'] ?></strong> test · <strong><?= $stats['preguntas_cortas'] ?></strong> cortas
        </div>
      </a>

      <a href="calificar_test.php" class="menu-card">
        <div class="menu-icon">📝</div>
        <div class="menu-title">
          Calificar Test
          <?php if ($stats['cortas_pendientes'] > 0): ?>
            <span class="badge"><?= $stats['cortas_pendientes'] ?></span>
          <?php endif; ?>
        </div>
        <div class="menu-desc">
          Revisa y califica preguntas cortas. Aprueba o rechaza respuestas tipo test manualmente.
        </div>
      </a>

      <a href="calificar_ctf.php" class="menu-card">
        <div class="menu-icon">🛡️</div>
        <div class="menu-title">Calificar CTF</div>
        <div class="menu-desc">
          Revisa submisiones del CTF. Descarga archivos de Misión 1 y califica explicaciones.
        </div>
      </a>

      <a href="calificar_informe.php" class="menu-card">
        <div class="menu-icon">📄</div>
        <div class="menu-title">Calificar Informes</div>
        <div class="menu-desc">
          Descarga y califica los informes finales. Marca como aprobado o suspenso.
        </div>
      </a>

      <a href="alumnos.php" class="menu-card">
        <div class="menu-icon">👥</div>
        <div class="menu-title">Gestionar Alumnos</div>
        <div class="menu-desc">
          Lista completa de alumnos con sus calificaciones y progreso.
        </div>
      </a>

      <a href="ediciones.php" class="menu-card">
        <div class="menu-icon">📅</div>
        <div class="menu-title">Gestionar Ediciones</div>
        <div class="menu-desc">
          Crea y configura ediciones del examen. Establece códigos de acceso y fechas.
        </div>
      </a>
    </div>
  </div>
</body>
</html>
