<?php
/**
 * admin/importar_gift.php - Importador GIFT Inteligente
 * Sistema v2.0
 *
 * Detecta automáticamente el tipo de pregunta:
 * - Con opciones (=, ~) -> Pregunta tipo test
 * - Llaves vacías {} -> Pregunta corta
 *
 * MANTIENE EL ORDEN DE IMPORTACIÓN (campo orden_importacion)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

init_session();
require_admin('login.php');

$pdo = get_db();

/**
 * Parsea y importa preguntas GIFT
 */
function importar_gift_mixto(PDO $pdo, int $edicion_id, string $gift, float $puntos_defecto = 1.0): array {
    $ok_test = 0;
    $ok_cortas = 0;
    $fail = 0;
    $log = [];

    // Normalizar saltos de línea
    $text = str_replace(["\r\n", "\r"], "\n", $gift);
    // Quitar comentarios de línea //
    $text = preg_replace('/^\/\/.*$/m', '', $text);

    // Dividir por bloques (patrón: texto{contenido})
    preg_match_all('/(.*?)\{(.*?)\}/s', $text, $bloques, PREG_SET_ORDER);

    if (empty($bloques)) {
        return [0, 0, 1, ["No se encontraron preguntas válidas con formato {...}"]];
    }

    // Obtener el último orden_importacion para continuar la secuencia
    $ultimo_orden = (int)db_fetch_value(
        "SELECT COALESCE(MAX(orden_importacion), 0) FROM preguntas_test WHERE edicion_id = ?",
        [$edicion_id]
    );

    foreach ($bloques as $i => $match) {
        $rawHeader = trim($match[1]);
        $rawBody = trim($match[2]);

        // Limpiar título ::Titulo::
        $enunciado = preg_replace('/::.*?::/', '', $rawHeader);
        $enunciado = trim($enunciado);

        if ($enunciado === '') continue;

        $ultimo_orden++;

        try {
            // CASO 1: PREGUNTA CORTA (llaves vacías)
            if (empty($rawBody)) {
                db_insert(
                    "INSERT INTO preguntas_test
                     (edicion_id, tipo, enunciado, respuesta_modelo, puntos, orden_importacion, activa)
                     VALUES (?, 'corta', ?, '', ?, ?, 1)",
                    [$edicion_id, $enunciado, $puntos_defecto, $ultimo_orden]
                );

                $ok_cortas++;
                $log[] = "Bloque " . ($i + 1) . ": Pregunta CORTA insertada (orden: {$ultimo_orden})";
            }
            // CASO 2: PREGUNTA TIPO TEST (con opciones)
            else {
                // Procesar opciones
                $lines = explode("\n", $rawBody);
                $opciones = [];
                $correctas = [];

                foreach ($lines as $line) {
                    $line = trim($line);
                    if ($line === '' || $line[0] === '#') continue;

                    $is_correct = ($line[0] === '=');
                    if ($line[0] === '=' || $line[0] === '~') {
                        $txt_opt = trim(substr($line, 1));
                        // Limpiar feedback inline si lo hubiera
                        $parts = explode('#', $txt_opt);
                        $texto_opcion = trim($parts[0]);

                        $idx = count($opciones);
                        $opciones[] = [
                            'texto' => $texto_opcion,
                            'correcta' => $is_correct
                        ];

                        if ($is_correct) {
                            $correctas[] = $idx;
                        }
                    }
                }

                if (count($opciones) > 0) {
                    // Guardar opciones como JSON
                    $opciones_json = json_encode($opciones, JSON_UNESCAPED_UNICODE);
                    $respuesta_correcta = implode(',', $correctas);

                    db_insert(
                        "INSERT INTO preguntas_test
                         (edicion_id, tipo, enunciado, opciones, respuesta_correcta, puntos, orden_importacion, activa)
                         VALUES (?, 'test', ?, ?, ?, ?, ?, 1)",
                        [
                            $edicion_id,
                            $enunciado,
                            $opciones_json,
                            $respuesta_correcta,
                            $puntos_defecto,
                            $ultimo_orden
                        ]
                    );

                    $ok_test++;
                    $log[] = "Bloque " . ($i + 1) . ": Pregunta TEST insertada con " . count($opciones) . " opciones (orden: {$ultimo_orden})";
                } else {
                    $fail++;
                    $log[] = "Bloque " . ($i + 1) . ": Error - Tiene llaves pero no encontré opciones válidas";
                }
            }
        } catch (Exception $e) {
            $fail++;
            $log[] = "Bloque " . ($i + 1) . ": Error SQL - " . $e->getMessage();
        }
    }

    return [$ok_test, $ok_cortas, $fail, $log];
}

// ============================================================================
// CONTROLADOR
// ============================================================================

$errores = [];
$mensaje = '';
$detalle = [];

// Cargar ediciones
$ediciones = db_fetch_all("SELECT id, nombre FROM ediciones ORDER BY id DESC");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        $errores[] = 'Token CSRF inválido.';
    } else {
        $accion = $_POST['accion'] ?? '';

        if ($accion === 'import') {
            $edicion_id = (int)($_POST['edicion_id'] ?? 0);
            $gift = trim($_POST['gift'] ?? '');
            $puntos = (float)($_POST['puntos'] ?? 1.0);

            if ($edicion_id <= 0) $errores[] = 'Selecciona una edición.';
            if ($gift === '') $errores[] = 'El contenido GIFT está vacío.';

            if (!$errores) {
                [$okT, $okC, $fail, $log] = importar_gift_mixto($pdo, $edicion_id, $gift, $puntos);
                $mensaje = "Proceso finalizado. Test insertadas: $okT. Cortas insertadas: $okC. Fallos: $fail.";
                $detalle = $log;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Importador GIFT — Admin OCC</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    * { margin:0; padding:0; box-sizing:border-box; }
    body {
      font-family: 'Inter', sans-serif;
      background: #0a0e14;
      color: #e0e6ed;
      padding: 20px;
    }
    .wrap {
      max-width: 1200px;
      margin: 0 auto;
    }
    .header {
      background: rgba(255,255,255,0.03);
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 12px;
      padding: 20px;
      margin-bottom: 20px;
    }
    .card {
      background: rgba(255,255,255,0.03);
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 12px;
      padding: 24px;
      margin-bottom: 20px;
    }
    textarea {
      width: 100%;
      min-height: 400px;
      padding: 16px;
      background: #000;
      color: #0f0;
      border: 1px solid #333;
      border-radius: 8px;
      font-family: 'Courier New', monospace;
      font-size: 13px;
      resize: vertical;
    }
    textarea:focus { outline: none; border-color: #1484ff; }
    .input-group { margin-bottom: 16px; }
    label {
      display: block;
      font-size: 13px;
      font-weight: 600;
      margin-bottom: 6px;
      color: #aaa;
    }
    select, input {
      width: 100%;
      padding: 10px;
      background: rgba(255,255,255,0.05);
      border: 1px solid rgba(255,255,255,0.2);
      border-radius: 8px;
      color: #fff;
      font-size: 14px;
    }
    select:focus, input:focus { outline: none; border-color: #1484ff; }
    .btn {
      padding: 12px 24px;
      background: #1484ff;
      border: none;
      border-radius: 8px;
      color: #fff;
      font-size: 15px;
      font-weight: 600;
      cursor: pointer;
      margin-top: 8px;
    }
    .btn:hover { background: #0066dd; }
    .btn-secondary {
      background: rgba(255,255,255,0.1);
      margin-left: 8px;
    }
    .btn-secondary:hover { background: rgba(255,255,255,0.15); }
    .alert {
      padding: 16px;
      border-radius: 8px;
      margin-bottom: 20px;
      font-size: 14px;
    }
    .alert-success {
      background: rgba(61,240,115,0.1);
      border-left: 4px solid #3df073;
      color: #a0f0c3;
    }
    .alert-error {
      background: rgba(255,90,90,0.1);
      border-left: 4px solid #ff5a5a;
      color: #ffb3b3;
    }
    .log-box {
      background: #000;
      padding: 16px;
      border-radius: 8px;
      max-height: 300px;
      overflow-y: auto;
      font-family: 'Courier New', monospace;
      font-size: 12px;
      border: 1px solid #333;
    }
    .log-box div { padding: 2px 0; }
    .info-box {
      background: rgba(20,132,255,0.1);
      border-left: 4px solid #1484ff;
      padding: 16px;
      border-radius: 8px;
      margin-bottom: 20px;
      font-size: 14px;
      line-height: 1.6;
    }
  </style>
</head>
<body>
  <div class="wrap">
    <div class="header">
      <h1>📥 Importador GIFT Inteligente</h1>
      <p style="color:#aaa; margin-top:8px">Sistema v2.0 - Mantiene el orden de importación</p>
      <a href="index.php" style="color:#1484ff; text-decoration:none; font-size:13px">← Volver al panel</a>
    </div>

    <div class="info-box">
      <strong>ℹ️ Cómo funciona:</strong><br>
      Este sistema detecta automáticamente el tipo de pregunta:<br>
      • Si tiene opciones <code>{ =A ~B }</code> → Pregunta tipo <strong>test</strong><br>
      • Si tiene llaves vacías <code>{}</code> → Pregunta <strong>corta</strong><br>
      <br>
      <strong>Importante:</strong> El orden de las preguntas se preserva exactamente como las pegas aquí.
    </div>

    <?php if ($mensaje): ?>
      <div class="alert alert-success">
        <strong>✓ <?= h($mensaje) ?></strong>
      </div>
    <?php endif; ?>

    <?php if ($errores): ?>
      <div class="alert alert-error">
        <?php foreach ($errores as $e): ?>
          <div>⚠ <?= h($e) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($detalle): ?>
      <div class="card">
        <h3 style="margin-bottom:12px">Log de importación:</h3>
        <div class="log-box">
          <?php foreach ($detalle as $line): ?>
            <div><?= h($line) ?></div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <form method="post" class="card">
      <?= csrf_field() ?>
      <input type="hidden" name="accion" value="import">

      <div class="input-group">
        <label for="edicion_id">Edición</label>
        <select id="edicion_id" name="edicion_id" required>
          <option value="">Selecciona una edición...</option>
          <?php foreach ($ediciones as $ed): ?>
            <option value="<?= $ed['id'] ?>"><?= h($ed['nombre']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="input-group">
        <label for="puntos">Puntos por pregunta</label>
        <input id="puntos" name="puntos" type="number" step="0.1" value="1.0" required>
      </div>

      <div class="input-group">
        <label for="gift">Contenido GIFT</label>
        <textarea id="gift" name="gift" required placeholder="Pega aquí las preguntas en formato GIFT..."></textarea>
      </div>

      <button type="submit" class="btn">Importar Preguntas</button>
      <a href="index.php" class="btn btn-secondary">Cancelar</a>
    </form>

    <div class="card">
      <h3 style="margin-bottom:12px">Ejemplo de formato GIFT:</h3>
      <pre style="background:#000; padding:16px; border-radius:8px; color:#0f0; font-size:12px; overflow-x:auto">
::Pregunta Test::
¿Cuál es la capital de España? {
=Madrid
~Barcelona
~Sevilla
~Valencia
}

::Pregunta Corta::
Explica brevemente qué es OSINT. {}
      </pre>
    </div>
  </div>
</body>
</html>
