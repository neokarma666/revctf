<?php
/**
 * auth.php - Sistema de autenticación y gestión de sesiones
 *
 * Sistema robusto con recuperación de sesión basada en cookies persistentes
 * y tokens seguros. NO depende únicamente de $_SESSION para permitir que
 * los alumnos puedan volver después de cerrar el navegador.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

// ============================================================================
// CONFIGURACIÓN DE SESIONES
// ============================================================================

/**
 * Configura las opciones de sesión de forma segura
 * DEBE llamarse ANTES de session_start()
 */
function configure_session(): void {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_secure', '0'); // Cambiar a '1' en producción con HTTPS
    ini_set('session.cookie_samesite', 'Strict');
    ini_set('session.use_trans_sid', '0');
    ini_set('session.cache_limiter', 'nocache');
    ini_set('session.gc_maxlifetime', (string)SESSION_LIFETIME);
    ini_set('session.name', SESSION_NAME);
}

/**
 * Inicia la sesión de forma segura
 */
function init_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    configure_session();
    session_start();

    // Validar integridad de la sesión
    $user_agent = get_user_agent();

    if (!isset($_SESSION['__security'])) {
        $_SESSION['__security'] = [
            'user_agent' => $user_agent,
            'created_at' => time(),
            'last_activity' => time(),
        ];
        return;
    }

    // Verificar User-Agent (detectar session hijacking)
    if (($_SESSION['__security']['user_agent'] ?? '') !== $user_agent) {
        log_message('WARNING', 'Posible session hijacking detectado', [
            'stored_ua' => $_SESSION['__security']['user_agent'] ?? 'none',
            'current_ua' => $user_agent
        ]);

        destroy_session();
        init_session();
        return;
    }

    // Actualizar última actividad
    $_SESSION['__security']['last_activity'] = time();

    // Regenerar ID cada 15 minutos
    $last_regen = $_SESSION['__security']['last_regen'] ?? 0;
    if (time() - $last_regen > 900) {
        session_regenerate_id(true);
        $_SESSION['__security']['last_regen'] = time();
    }
}

/**
 * Destruye completamente la sesión
 */
function destroy_session(): void {
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

// ============================================================================
// SISTEMA DE RECUPERACIÓN DE SESIÓN
// ============================================================================

/**
 * Genera un token seguro de recuperación
 */
function generate_recovery_token(): string {
    return bin2hex(random_bytes(32));
}

/**
 * Crea una cookie de recuperación para el alumno
 * Esto permite que vuelvan a entrar después de cerrar el navegador
 */
function create_recovery_cookie(int $alumno_id): bool {
    try {
        $token = generate_recovery_token();
        $token_hash = hash_hmac('sha256', $token, SECRET_KEY);
        $expires_at = date('Y-m-d H:i:s', time() + RECOVERY_TOKEN_LIFETIME);

        // Guardar en BD
        db_query(
            "INSERT INTO sesiones_recuperacion (alumno_id, token_hash, ip, user_agent, expires_at)
             VALUES (?, ?, ?, ?, ?)",
            [$alumno_id, $token_hash, get_client_ip(), get_user_agent(), $expires_at]
        );

        // Crear cookie
        $cookie_value = base64_encode(json_encode([
            'alumno_id' => $alumno_id,
            'token' => $token
        ]));

        setcookie(
            RECOVERY_COOKIE_NAME,
            $cookie_value,
            time() + RECOVERY_TOKEN_LIFETIME,
            '/',
            '',
            false, // Cambiar a true en HTTPS
            true // HttpOnly
        );

        log_message('INFO', "Cookie de recuperación creada para alumno {$alumno_id}");

        return true;
    } catch (Exception $e) {
        log_message('ERROR', "Error creando cookie de recuperación: " . $e->getMessage());
        return false;
    }
}

/**
 * Valida y recupera sesión desde cookie persistente
 */
function recover_session_from_cookie(): ?int {
    if (empty($_COOKIE[RECOVERY_COOKIE_NAME])) {
        return null;
    }

    try {
        $cookie_data = json_decode(base64_decode($_COOKIE[RECOVERY_COOKIE_NAME]), true);

        if (!$cookie_data || !isset($cookie_data['alumno_id'], $cookie_data['token'])) {
            return null;
        }

        $alumno_id = (int)$cookie_data['alumno_id'];
        $token = $cookie_data['token'];
        $token_hash = hash_hmac('sha256', $token, SECRET_KEY);

        // Verificar token en BD
        $recovery = db_fetch_one(
            "SELECT * FROM sesiones_recuperacion
             WHERE alumno_id = ? AND token_hash = ? AND expires_at > NOW()
             ORDER BY id DESC LIMIT 1",
            [$alumno_id, $token_hash]
        );

        if (!$recovery) {
            log_message('WARNING', "Intento de recuperación con token inválido o expirado");
            delete_recovery_cookie();
            return null;
        }

        // Actualizar último uso
        db_execute(
            "UPDATE sesiones_recuperacion SET last_used_at = NOW() WHERE id = ?",
            [$recovery['id']]
        );

        log_message('INFO', "Sesión recuperada exitosamente para alumno {$alumno_id}");

        return $alumno_id;
    } catch (Exception $e) {
        log_message('ERROR', "Error recuperando sesión desde cookie: " . $e->getMessage());
        return null;
    }
}

/**
 * Elimina la cookie de recuperación
 */
function delete_recovery_cookie(): void {
    setcookie(
        RECOVERY_COOKIE_NAME,
        '',
        time() - 42000,
        '/',
        '',
        false,
        true
    );
}

/**
 * Limpia tokens de recuperación expirados
 */
function cleanup_expired_recovery_tokens(): void {
    try {
        $deleted = db_execute("DELETE FROM sesiones_recuperacion WHERE expires_at < NOW()");
        if ($deleted > 0) {
            log_message('INFO', "Eliminados {$deleted} tokens de recuperación expirados");
        }
    } catch (Exception $e) {
        log_message('ERROR', "Error limpiando tokens expirados: " . $e->getMessage());
    }
}

// ============================================================================
// AUTENTICACIÓN DE ALUMNOS
// ============================================================================

/**
 * Registra un nuevo alumno
 */
function register_alumno(array $data): ?int {
    try {
        $edicion_id = get_active_edition_id(get_db());

        // Validar datos
        $email = sanitize_email($data['email'] ?? '');
        if (!$email) {
            throw new Exception('Email no válido');
        }

        $nombre = trim($data['nombre'] ?? '');
        $apellidos = trim($data['apellidos'] ?? '');
        $dni = strtoupper(trim($data['dni'] ?? ''));
        $pin = preg_replace('/\D/', '', $data['pin'] ?? '');

        if (strlen($pin) !== 4) {
            throw new Exception('El PIN debe tener 4 dígitos');
        }

        // Verificar si ya existe
        $existe = get_alumno_by_email($email, $edicion_id);
        if ($existe) {
            throw new Exception('Ya existe un alumno registrado con este email en esta edición');
        }

        // Hash del PIN
        $pin_hash = password_hash($pin, PASSWORD_ARGON2ID);

        // Insertar alumno
        $alumno_id = db_insert(
            "INSERT INTO alumnos
             (edicion_id, nombre, apellidos, dni, email, pin_hash, ip_registro, user_agent, fase_actual)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'bienvenida')",
            [
                $edicion_id,
                $nombre,
                $apellidos,
                $dni,
                $email,
                $pin_hash,
                get_client_ip(),
                get_user_agent()
            ]
        );

        log_message('INFO', "Alumno registrado: {$email} (ID: {$alumno_id})");

        return $alumno_id;
    } catch (Exception $e) {
        log_message('ERROR', "Error en registro: " . $e->getMessage());
        return null;
    }
}

/**
 * Autentica un alumno con email y PIN
 */
function authenticate_alumno(string $email, string $pin): ?array {
    try {
        $edicion_id = get_active_edition_id(get_db());
        $email = sanitize_email($email);

        if (!$email) {
            return null;
        }

        $alumno = get_alumno_by_email($email, $edicion_id);

        if (!$alumno) {
            log_message('WARNING', "Intento de login con email no registrado: {$email}");
            return null;
        }

        // Verificar PIN
        if (!password_verify($pin, $alumno['pin_hash'])) {
            log_message('WARNING', "PIN incorrecto para: {$email}");
            return null;
        }

        log_message('INFO', "Login exitoso: {$email}");

        return $alumno;
    } catch (Exception $e) {
        log_message('ERROR', "Error en autenticación: " . $e->getMessage());
        return null;
    }
}

/**
 * Establece la sesión del alumno autenticado
 */
function set_alumno_session(array $alumno): void {
    // Regenerar ID de sesión por seguridad
    session_regenerate_id(true);

    // Limpiar sesión anterior
    $_SESSION = [];

    // Establecer datos de seguridad
    $_SESSION['__security'] = [
        'user_agent' => get_user_agent(),
        'created_at' => time(),
        'last_activity' => time(),
        'last_regen' => time(),
    ];

    // Establecer datos del alumno
    $_SESSION['alumno_id'] = (int)$alumno['id'];
    $_SESSION['alumno_email'] = $alumno['email']; // Para validación de sesión
    $_SESSION['alumno_nombre'] = $alumno['nombre'];
    $_SESSION['alumno_apellidos'] = $alumno['apellidos'];
    $_SESSION['edicion_id'] = (int)$alumno['edicion_id'];
    $_SESSION['fase_actual'] = $alumno['fase_actual'];

    // Crear cookie de recuperación
    create_recovery_cookie((int)$alumno['id']);

    log_message('INFO', "Sesión establecida para alumno " . $alumno['id']);
}

/**
 * Obtiene el ID del alumno de la sesión actual
 */
function get_current_alumno_id(): ?int {
    return isset($_SESSION['alumno_id']) ? (int)$_SESSION['alumno_id'] : null;
}

/**
 * Verifica si hay un alumno autenticado
 */
function is_authenticated(): bool {
    return get_current_alumno_id() !== null;
}

/**
 * Valida que la sesión coincida con los datos del alumno en BD
 * Previene que múltiples usuarios compartan la misma sesión
 */
function validate_session_integrity(int $alumno_id): bool {
    $alumno = get_alumno_by_id($alumno_id);

    if (!$alumno) {
        log_message('WARNING', "Sesión inválida: alumno {$alumno_id} no existe");
        return false;
    }

    // Verificar que el email de la sesión coincida con el de la BD
    $session_email = $_SESSION['alumno_email'] ?? '';

    if ($session_email !== $alumno['email']) {
        log_message('WARNING', "Sesión corrupta detectada: email de sesión '{$session_email}' no coincide con BD '{$alumno['email']}' para alumno {$alumno_id}");
        return false;
    }

    return true;
}

/**
 * Requiere que haya un alumno autenticado (redirige si no)
 */
function require_auth(string $redirect_url = '/public/login.php'): void {
    if (!is_authenticated()) {
        // Intentar recuperar desde cookie
        $alumno_id = recover_session_from_cookie();

        if ($alumno_id) {
            $alumno = get_alumno_by_id($alumno_id);
            if ($alumno) {
                set_alumno_session($alumno);
                // Redirigir a recuperador para que detecte dónde estaba
                header('Location: /public/recuperar.php');
                exit;
            }
        }

        header('Location: ' . $redirect_url);
        exit;
    }
}

/**
 * Cierra la sesión del alumno
 */
function logout_alumno(): void {
    $alumno_id = get_current_alumno_id();

    if ($alumno_id) {
        log_message('INFO', "Logout de alumno {$alumno_id}");

        // Eliminar tokens de recuperación
        db_execute(
            "DELETE FROM sesiones_recuperacion WHERE alumno_id = ?",
            [$alumno_id]
        );
    }

    delete_recovery_cookie();
    destroy_session();
}

// ============================================================================
// TOKENS CSRF
// ============================================================================

/**
 * Genera un token CSRF
 */
function csrf_token(): string {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        init_session();
    }

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Valida un token CSRF
 */
function csrf_validate(string $token): bool {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        init_session();
    }

    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Genera un campo oculto con el token CSRF
 */
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

// ============================================================================
// AUTENTICACIÓN DE ADMINISTRADORES
// ============================================================================

/**
 * Autentica un administrador
 */
function authenticate_admin(string $username, string $password): bool {
    if ($username === ADMIN_USER && password_verify($password, ADMIN_PASS_HASH)) {
        $_SESSION['admin'] = true;
        $_SESSION['admin_user'] = $username;
        $_SESSION['admin_login_at'] = time();

        log_message('INFO', "Admin autenticado: {$username}");

        return true;
    }

    log_message('WARNING', "Intento de login admin fallido: {$username}");

    return false;
}

/**
 * Verifica si hay un admin autenticado
 */
function is_admin(): bool {
    return !empty($_SESSION['admin']) && !empty($_SESSION['admin_user']);
}

/**
 * Requiere autenticación de admin
 */
function require_admin(string $redirect_url = '/admin/login.php'): void {
    if (!is_admin()) {
        header('Location: ' . $redirect_url);
        exit;
    }
}

/**
 * Cierra sesión de admin
 */
function logout_admin(): void {
    $admin_user = $_SESSION['admin_user'] ?? 'unknown';
    log_message('INFO', "Logout de admin: {$admin_user}");

    unset($_SESSION['admin'], $_SESSION['admin_user'], $_SESSION['admin_login_at']);
}
