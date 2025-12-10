<?php
/**
 * api/subir_mision1.php - API para subida de archivo Misión 1
 * Sistema v2.0
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

init_session();

// Verificar autenticación
if (!is_authenticated()) {
    echo json_encode(['success' => false, 'error' => 'No autenticado']);
    exit;
}

// Verificar CSRF
if (!csrf_validate($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'error' => 'Token inválido']);
    exit;
}

$alumno_id = get_current_alumno_id();
$pdo = get_db();

// Cargar datos del alumno
$alumno = get_alumno_by_id($alumno_id);

if (!$alumno) {
    echo json_encode(['success' => false, 'error' => 'Alumno no encontrado']);
    exit;
}

// Verificar que ha iniciado el CTF
if ($alumno['ctf_iniciado_at'] === null) {
    echo json_encode(['success' => false, 'error' => 'CTF no iniciado']);
    exit;
}

// Verificar que hay archivo
if (empty($_FILES['archivo'])) {
    echo json_encode(['success' => false, 'error' => 'No se recibió ningún archivo']);
    exit;
}

$file = $_FILES['archivo'];

// Validar errores de subida
if ($file['error'] !== UPLOAD_ERR_OK) {
    $error_msg = 'Error al subir archivo';
    switch ($file['error']) {
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            $error_msg = 'El archivo supera el tamaño máximo permitido (15 MB)';
            break;
        case UPLOAD_ERR_PARTIAL:
            $error_msg = 'El archivo se subió parcialmente. Inténtalo de nuevo';
            break;
    }
    echo json_encode(['success' => false, 'error' => $error_msg]);
    exit;
}

// Validar tamaño
if ($file['size'] > UPLOAD_MAX_SIZE) {
    echo json_encode(['success' => false, 'error' => 'El archivo no puede superar los 15 MB']);
    exit;
}

// Validar extensión
$extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if (!in_array($extension, ALLOWED_EXTENSIONS)) {
    echo json_encode(['success' => false, 'error' => 'Solo se permiten archivos PDF, DOC o DOCX']);
    exit;
}

try {
    // Obtener edición
    $edicion = db_fetch_one("SELECT nombre FROM ediciones WHERE id = ?", [$alumno['edicion_id']]);
    $edicion_nombre = $edicion ? $edicion['nombre'] : 'desconocida';

    // Generar nombre seguro del archivo
    $nombre_servidor = generate_safe_filename(
        $alumno['nombre'],
        $alumno['apellidos'],
        $edicion_nombre,
        'mision1',
        $extension
    );

    // Directorio de destino
    $upload_dir = UPLOAD_DIR . '/mision1';
    if (!ensure_directory($upload_dir)) {
        throw new Exception('No se pudo crear el directorio de uploads');
    }

    $ruta_completa = $upload_dir . '/' . $nombre_servidor;

    // Mover archivo
    if (!move_uploaded_file($file['tmp_name'], $ruta_completa)) {
        throw new Exception('Error al mover el archivo');
    }

    // Calcular hash para integridad
    $hash = file_hash($ruta_completa);

    // Guardar en BD
    db_transaction(function($pdo) use ($alumno_id, $file, $nombre_servidor, $ruta_completa, $hash) {
        // Insertar en archivos_entregas
        db_insert(
            "INSERT INTO archivos_entregas
             (alumno_id, tipo, nombre_original, nombre_servidor, ruta_archivo, tamanio_bytes, mime_type, hash_sha256, ip_subida)
             VALUES (?, 'mision1', ?, ?, ?, ?, ?, ?, ?)",
            [
                $alumno_id,
                $file['name'],
                $nombre_servidor,
                $ruta_completa,
                $file['size'],
                $file['type'],
                $hash,
                get_client_ip()
            ]
        );

        // Marcar las 5 submisiones de la Misión 1 como archivo subido
        for ($i = 1; $i <= 5; $i++) {
            // Verificar si ya existe
            $existe = db_fetch_one(
                "SELECT id FROM ctf_progreso WHERE alumno_id = ? AND mision_id = 1 AND submision_id = ?",
                [$alumno_id, $i]
            );

            if ($existe) {
                db_execute(
                    "UPDATE ctf_progreso
                     SET archivo_subido = 1, archivo_ruta = ?, updated_at = NOW()
                     WHERE alumno_id = ? AND mision_id = 1 AND submision_id = ?",
                    [$ruta_completa, $alumno_id, $i]
                );
            } else {
                db_insert(
                    "INSERT INTO ctf_progreso
                     (alumno_id, mision_id, submision_id, archivo_subido, archivo_ruta)
                     VALUES (?, 1, ?, 1, ?)",
                    [$alumno_id, $i, $ruta_completa]
                );
            }
        }
    });

    log_message('INFO', "Archivo Misión 1 subido: alumno={$alumno_id}, archivo={$nombre_servidor}");

    echo json_encode([
        'success' => true,
        'filename' => $nombre_servidor
    ]);

} catch (Exception $e) {
    log_message('ERROR', "Error subiendo archivo Misión 1: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Error al procesar el archivo']);
}
