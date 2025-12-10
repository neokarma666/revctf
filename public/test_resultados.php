<?php
/**
 * test_resultados.php - Resultados del Test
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

if (!$alumno || $alumno['test_finalizado_at'] === null) {
    header('Location: bienvenida.php');
    exit;
}

// Obtener estadísticas
$pdo = get_db();

$stats_test = db_fetch_one(
    "SELECT
        COUNT(*) as total,
        SUM(CASE WHEN es_correcta = 1 THEN 1 ELSE 0 END) as correctas,
        SUM(puntaje) as puntos
     FROM respuestas_test rt
     INNER JOIN preguntas_test pt ON rt.pregunta_id = pt.id
     WHERE rt.alumno_id = ? AND pt.tipo = 'test'",
    [$alumno_id]
);

$stats_cortas = db_fetch_one(
    "SELECT
        COUNT(*) as total,
        SUM(CASE WHEN revisada = 1 AND correccion_manual = 1 THEN 1 ELSE 0 END) as correctas,
        SUM(CASE WHEN revisada = 1 THEN 1 ELSE 0 END) as revisadas
     FROM respuestas_test rt
     INNER JOIN preguntas_test pt ON rt.pregunta_id = pt.id
     WHERE rt.alumno_id = ? AND pt.tipo = 'corta'",
    [$alumno_id]
);

$total_correctas = ($stats_test['correctas'] ?? 0) + ($stats_cortas['correctas'] ?? 0);
$nota_actual = $alumno['nota_test'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Resultados del Test — OCC</title>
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
      grid-template-columns: repeat(3, 1fr);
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
          <span class="brand__sub">Resultados del Test</span>
        </div>
      </div>
    </div>
  </header>

  <main class="container">
    <div class="results-box">
      <div style="font-size:60px; margin-bottom:20px">✅</div>
      <h1 style="margin:0 0 10px 0; font-size:28px">Test Finalizado</h1>
      <p style="color:var(--muted); margin:0">
        Has completado la Fase 1 del examen, <?= h($alumno['nombre']) ?>.
      </p>

      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-label">Preguntas Test</div>
          <div class="stat-value"><?= $stats_test['correctas'] ?? 0 ?>/<?= $stats_test['total'] ?? 0 ?></div>
        </div>

        <div class="stat-card">
          <div class="stat-label">Preguntas Cortas</div>
          <div class="stat-value"><?= $stats_cortas['revisadas'] ?? 0 ?>/<?= $stats_cortas['total'] ?? 0 ?></div>
          <div style="font-size:11px; color:var(--muted); margin-top:4px">revisadas</div>
        </div>

        <div class="stat-card">
          <div class="stat-label">Puntuación Total</div>
          <div class="stat-value"><?= number_format($nota_actual, 1) ?></div>
          <div style="font-size:11px; color:var(--muted); margin-top:4px">de 80 puntos</div>
        </div>
      </div>

      <div style="margin-top:40px; padding-top:30px; border-top:1px solid rgba(255,255,255,0.1)">
        <h3 style="font-size:16px; margin:0 0 10px 0">Próximos pasos</h3>
        <p style="font-size:14px; color:var(--muted); line-height:1.6">
          Las preguntas cortas serán revisadas manualmente por el profesor.
          Tu nota final se actualizará después de la corrección.
        </p>
        <p style="font-size:14px; color:var(--muted); line-height:1.6">
          Ahora puedes continuar con la <strong>Fase 2: CTF</strong>.
        </p>

        <div style="margin-top:30px">
          <a href="bienvenida.php" class="btn btn--primary btn--lg">
            Continuar a Fase 2 (CTF)
          </a>
        </div>
      </div>
    </div>
  </main>
</body>
</html>
