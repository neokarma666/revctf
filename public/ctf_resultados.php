<?php
/**
 * ctf_resultados.php - Resultados del CTF
 * Sistema v2.0
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

init_session();
require_auth('login.php');

$alumno_id = get_current_alumno_id();
$alumno = get_alumno_by_id($alumno_id);

if (!$alumno || $alumno['ctf_finalizado_at'] === null) {
    header('Location: bienvenida.php');
    exit;
}

$pdo = get_db();

// Obtener estadísticas
$stats = db_fetch_one(
    "SELECT
        COUNT(*) as total,
        SUM(CASE WHEN flag_correcto = 1 THEN 1 ELSE 0 END) as completadas_flags,
        SUM(CASE WHEN archivo_subido = 1 THEN 1 ELSE 0 END) as archivo_mision1,
        SUM(CASE WHEN estado = 'bloqueado' THEN 1 ELSE 0 END) as bloqueadas,
        SUM(puntaje_asignado) as puntos
     FROM ctf_progreso
     WHERE alumno_id = ?",
    [$alumno_id]
);

$mision1_subida = (int)($stats['archivo_mision1'] ?? 0) > 0;
$nota_actual = $alumno['nota_ctf'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Resultados del CTF — OCC</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/main.css" />
  <style>
    .results-box {
      background: linear-gradient(180deg, rgba(61,240,115,0.1), rgba(46,230,255,0.05));
      border: 2px solid rgba(61,240,115,0.3);
      border-radius: 16px;
      padding: 40px;
      text-align: center;
      margin: 40px auto;
      max-width: 600px;
    }
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 20px;
      margin-top: 30px;
    }
    .stat-card {
      background: rgba(255,255,255,0.03);
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 12px;
      padding: 20px;
    }
    .stat-value {
      font-size: 32px;
      font-weight: 700;
      color: #3df073;
      margin: 10px 0;
    }
    .stat-label {
      font-size: 12px;
      color: var(--muted);
      text-transform: uppercase;
      letter-spacing: 0.5px;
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
          <span class="brand__sub">Resultados del CTF</span>
        </div>
      </div>
    </div>
  </header>

  <main class="container">
    <div class="results-box">
      <div style="font-size:60px; margin-bottom:20px">🛡️</div>
      <h1 style="margin:0 0 10px 0; font-size:28px">CTF Finalizado</h1>
      <p style="color:var(--muted); margin:0">
        Has completado la Fase 2 del examen, <?= h($alumno['nombre']) ?>.
      </p>

      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-label">Misión 1</div>
          <div class="stat-value"><?= $mision1_subida ? '✓' : '✗' ?></div>
          <div style="font-size:11px; color:var(--muted); margin-top:4px">
            <?= $mision1_subida ? 'Archivo subido' : 'No subido' ?>
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-label">Flags Correctos</div>
          <div class="stat-value"><?= $stats['completadas_flags'] ?? 0 ?>/10</div>
        </div>

        <div class="stat-card">
          <div class="stat-label">Bloqueadas</div>
          <div class="stat-value" style="color:#ffc85a"><?= $stats['bloqueadas'] ?? 0 ?></div>
          <div style="font-size:11px; color:var(--muted); margin-top:4px">pendientes revisión</div>
        </div>

        <div class="stat-card">
          <div class="stat-label">Puntuación Total</div>
          <div class="stat-value"><?= number_format($nota_actual, 1) ?></div>
          <div style="font-size:11px; color:var(--muted); margin-top:4px">de 75 puntos</div>
        </div>
      </div>

      <div style="margin-top:40px; padding-top:30px; border-top:1px solid rgba(255,255,255,0.1)">
        <h3 style="font-size:16px; margin:0 0 10px 0">Próximos pasos</h3>
        <p style="font-size:14px; color:var(--muted); line-height:1.6">
          El profesor revisará manualmente:
        </p>
        <ul style="font-size:14px; color:var(--muted); text-align:left; max-width:400px; margin:10px auto">
          <li>Las 5 submisiones de la Misión 1</li>
          <li>Tus explicaciones de las submisiones bloqueadas</li>
        </ul>
        <p style="font-size:14px; color:var(--muted); line-height:1.6">
          Tu nota final se actualizará después de la corrección.
          Ahora puedes continuar con la <strong>Fase 3: Informe</strong>.
        </p>

        <div style="margin-top:30px">
          <a href="bienvenida.php" class="btn btn--primary btn--lg">
            Continuar a Fase 3 (Informe)
          </a>
        </div>
      </div>
    </div>
  </main>
</body>
</html>
