<?php
/**
 * config.php - Configuración central del sistema CTF v2.0
 *
 * SEGURIDAD: Este archivo NO debe ser accesible desde web
 * Verificar que el servidor bloquea acceso a /includes/
 */

declare(strict_types=1);

// ============================================================================
// CONFIGURACIÓN DE ENTORNO
// ============================================================================

// Modo debug (DESACTIVAR EN PRODUCCIÓN)
define('DEBUG_MODE', true);
define('LOG_DIR', dirname(__DIR__) . '/storage/logs');

// Zona horaria
date_default_timezone_set('Europe/Madrid');

// ============================================================================
// CONFIGURACIÓN DE BASE DE DATOS
// ============================================================================

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'colegi57_ctf999');
define('DB_USER', getenv('DB_USER') ?: 'colegi57_ctf999');
define('DB_PASS', getenv('DB_PASS') ?: 'L0#P(¿h1i#bIM0+59');
define('DB_CHARSET', 'utf8mb4');




// ============================================================================
// CONFIGURACIÓN DE SEGURIDAD
// ============================================================================

// Clave secreta para tokens CSRF y cookies (CAMBIAR EN PRODUCCIÓN)
define('SECRET_KEY', getenv('SECRET_KEY') ?: 'CAMBIAR_ESTO_EN_PRODUCCION_' . bin2hex(random_bytes(16)));

// Configuración de sesiones
define('SESSION_LIFETIME', 38800); // 8 horas (duración del examen completo)
define('SESSION_NAME', 'OCC_SESSID_V2');

// Configuración de cookies de recuperación
define('RECOVERY_COOKIE_NAME', 'OCC_RECOVERY');
define('RECOVERY_TOKEN_LIFETIME', 86400); // 24 horas

// ============================================================================
// CONFIGURACIÓN DE ADMINISTRACIÓN
// ============================================================================

define('ADMIN_USER', getenv('ADMIN_USER') ?: 'profesor');
define('ADMIN_PASS_HASH', password_hash(getenv('ADMIN_PASS') ?: '1234qwert', PASSWORD_ARGON2ID));

// ============================================================================
// CONFIGURACIÓN DE ARCHIVOS
// ============================================================================

// Directorio de uploads
define('UPLOAD_DIR', dirname(__DIR__) . '/uploads');
define('UPLOAD_MAX_SIZE', 15 * 1024 * 1024); // 15 MB
define('ALLOWED_EXTENSIONS', ['pdf', 'doc', 'docx']);

// ============================================================================
// CONFIGURACIÓN DEL SISTEMA DE PUNTUACIÓN
// ============================================================================

// Puntuaciones
define('PUNTOS_FLAG_DIRECTO', 5.0);
define('PUNTOS_FLAG_CON_PISTA', 2.5);
define('MAX_INTENTOS_FLAG', 5);

// ============================================================================
// FUNCIONES DE UTILIDAD
// ============================================================================

/**
 * Registra un mensaje en el log del sistema
 */
function log_message(string $level, string $message, array $context = []): void {
    if (!DEBUG_MODE) return;

    $logDir = LOG_DIR;
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }

    $logFile = $logDir . '/ctf_' . date('Y-m-d') . '.log';
    $timestamp = date('Y-m-d H:i:s');
    $contextStr = !empty($context) ? ' ' . json_encode($context) : '';
    $line = "[{$timestamp}] [{$level}] {$message}{$contextStr}\n";

    @file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);
}

/**
 * Obtiene la edición activa del sistema
 */
function get_active_edition_id(\PDO $pdo): int {
    static $cache = null;

    if ($cache !== null) {
        return $cache;
    }

    try {
        $stmt = $pdo->query("SELECT id FROM ediciones WHERE activa = 1 ORDER BY id DESC LIMIT 1");
        $id = (int)$stmt->fetchColumn();
        $cache = $id > 0 ? $id : 1;
        return $cache;
    } catch (\Exception $e) {
        log_message('ERROR', 'Error obteniendo edición activa: ' . $e->getMessage());
        return 1;
    }
}

/**
 * Sanitiza una cadena para uso en HTML
 */
function h(?string $str): string {
    return htmlspecialchars($str ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Sanitiza y valida un email
 */
function sanitize_email(string $email): ?string {
    $email = strtolower(trim($email));
    return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
}

/**
 * Genera un nombre de archivo seguro
 */
function generate_safe_filename(string $nombre, string $apellidos, string $edicion, string $tipo, string $extension): string {
    // Limpiar caracteres especiales
    $nombre = preg_replace('/[^a-zA-Z0-9]/', '', $nombre);
    $apellidos = preg_replace('/[^a-zA-Z0-9]/', '', $apellidos);
    $edicion = preg_replace('/[^a-zA-Z0-9]/', '', $edicion);

    $nombreCompleto = $nombre . $apellidos;
    $nombreCompleto = mb_substr($nombreCompleto, 0, 50); // Limitar longitud

    return strtolower($nombreCompleto . '_' . $edicion . '_' . $tipo . '.' . $extension);
}

/**
 * Verifica que un directorio existe y es escribible
 */
function ensure_directory(string $path): bool {
    if (!is_dir($path)) {
        if (!@mkdir($path, 0755, true)) {
            log_message('ERROR', "No se pudo crear directorio: {$path}");
            return false;
        }
    }

    if (!is_writable($path)) {
        log_message('ERROR', "Directorio no escribible: {$path}");
        return false;
    }

    return true;
}

/**
 * Calcula el hash SHA-256 de un archivo
 */
function file_hash(string $filepath): ?string {
    if (!file_exists($filepath)) {
        return null;
    }

    return hash_file('sha256', $filepath) ?: null;
}

/**
 * Obtiene la IP real del cliente (considerando proxies)
 */
function get_client_ip(): string {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

    // Verificar headers de proxy
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        $ip = trim($ips[0]);
    } elseif (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    }

    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

/**
 * Obtiene el User-Agent del cliente
 */
function get_user_agent(): string {
    return $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
}

// ============================================================================
// MODO MANTENIMIENTO
// ============================================================================

define('MAINTENANCE_MODE', false);
define('MAINTENANCE_MESSAGE', 'Sistema en mantenimiento. Vuelve pronto.');

if (MAINTENANCE_MODE && php_sapi_name() !== 'cli') {
    // Permitir acceso al admin
    $current_file = basename($_SERVER['SCRIPT_FILENAME'] ?? '');
    if (strpos($_SERVER['REQUEST_URI'] ?? '', '/admin/') === false) {
        http_response_code(503);
        echo '<!DOCTYPE html>
        <html><head><meta charset="utf-8"><title>Mantenimiento</title>
        <style>body{font-family:sans-serif;text-align:center;padding-top:100px;background:#050609;color:#fff}
        h1{color:#1484ff}</style></head><body>
        <h1>🔧 Mantenimiento</h1><p>' . h(MAINTENANCE_MESSAGE) . '</p>
        </body></html>';
        exit;
    }
}
