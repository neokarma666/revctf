<?php
/**
 * db.php - Gestión de conexión a base de datos
 *
 * Sistema de conexión PDO con prepared statements y manejo de errores
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Obtiene la conexión PDO a la base de datos (Singleton)
 */
function get_db(): PDO {
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    try {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_NAME,
            DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_PERSISTENT => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET,
        ];

        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);

        log_message('INFO', 'Conexión a base de datos establecida');

        return $pdo;
    } catch (PDOException $e) {
        log_message('CRITICAL', 'Error de conexión a base de datos: ' . $e->getMessage());

        // En producción, mostrar mensaje genérico
        if (!DEBUG_MODE) {
            http_response_code(500);
            die('Error de conexión al sistema. Contacta con el administrador.');
        }

        throw $e;
    }
}

/**
 * Ejecuta una consulta preparada de forma segura
 */
function db_query(string $sql, array $params = []): PDOStatement {
    $pdo = get_db();
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

/**
 * Obtiene una sola fila
 */
function db_fetch_one(string $sql, array $params = []): ?array {
    $stmt = db_query($sql, $params);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Obtiene todas las filas
 */
function db_fetch_all(string $sql, array $params = []): array {
    $stmt = db_query($sql, $params);
    return $stmt->fetchAll();
}

/**
 * Obtiene un único valor
 */
function db_fetch_value(string $sql, array $params = []) {
    $stmt = db_query($sql, $params);
    return $stmt->fetchColumn();
}

/**
 * Ejecuta una consulta INSERT y devuelve el ID insertado
 */
function db_insert(string $sql, array $params = []): int {
    db_query($sql, $params);
    return (int)get_db()->lastInsertId();
}

/**
 * Ejecuta una consulta UPDATE/DELETE y devuelve el número de filas afectadas
 */
function db_execute(string $sql, array $params = []): int {
    $stmt = db_query($sql, $params);
    return $stmt->rowCount();
}

/**
 * Inicia una transacción
 */
function db_begin(): void {
    get_db()->beginTransaction();
}

/**
 * Confirma una transacción
 */
function db_commit(): void {
    get_db()->commit();
}

/**
 * Revierte una transacción
 */
function db_rollback(): void {
    if (get_db()->inTransaction()) {
        get_db()->rollBack();
    }
}

/**
 * Ejecuta código dentro de una transacción
 *
 * @param callable $callback Función a ejecutar dentro de la transacción
 * @return mixed Resultado del callback
 * @throws Exception Si hay error, se hace rollback automático
 */
function db_transaction(callable $callback) {
    $pdo = get_db();

    try {
        $pdo->beginTransaction();
        $result = $callback($pdo);
        $pdo->commit();
        return $result;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        log_message('ERROR', 'Error en transacción: ' . $e->getMessage());
        throw $e;
    }
}

// ============================================================================
// FUNCIONES ESPECÍFICAS DEL DOMINIO
// ============================================================================

/**
 * Obtiene un alumno por ID
 */
function get_alumno_by_id(int $id): ?array {
    return db_fetch_one(
        "SELECT * FROM alumnos WHERE id = ? AND deleted_at IS NULL LIMIT 1",
        [$id]
    );
}

/**
 * Obtiene un alumno por email y edición
 */
function get_alumno_by_email(string $email, int $edicion_id): ?array {
    return db_fetch_one(
        "SELECT * FROM alumnos WHERE email = ? AND edicion_id = ? AND deleted_at IS NULL LIMIT 1",
        [$email, $edicion_id]
    );
}

/**
 * Actualiza la fase actual del alumno
 */
function update_alumno_fase(int $alumno_id, string $fase): bool {
    $allowed_fases = ['bienvenida', 'test', 'ctf', 'informe', 'finalizado'];

    if (!in_array($fase, $allowed_fases)) {
        return false;
    }

    return db_execute(
        "UPDATE alumnos SET fase_actual = ?, updated_at = NOW() WHERE id = ?",
        [$fase, $alumno_id]
    ) > 0;
}

/**
 * Marca inicio de test
 */
function marcar_test_iniciado(int $alumno_id): bool {
    return db_execute(
        "UPDATE alumnos
         SET test_iniciado_at = COALESCE(test_iniciado_at, NOW()),
             fase_actual = 'test',
             updated_at = NOW()
         WHERE id = ?",
        [$alumno_id]
    ) > 0;
}

/**
 * Marca fin de test
 */
function marcar_test_finalizado(int $alumno_id): bool {
    return db_execute(
        "UPDATE alumnos
         SET test_finalizado_at = NOW(),
             fase_actual = 'bienvenida',
             updated_at = NOW()
         WHERE id = ? AND test_finalizado_at IS NULL",
        [$alumno_id]
    ) > 0;
}

/**
 * Marca inicio de CTF
 */
function marcar_ctf_iniciado(int $alumno_id): bool {
    return db_execute(
        "UPDATE alumnos
         SET ctf_iniciado_at = COALESCE(ctf_iniciado_at, NOW()),
             fase_actual = 'ctf',
             updated_at = NOW()
         WHERE id = ?",
        [$alumno_id]
    ) > 0;
}

/**
 * Marca fin de CTF
 */
function marcar_ctf_finalizado(int $alumno_id): bool {
    return db_execute(
        "UPDATE alumnos
         SET ctf_finalizado_at = NOW(),
             fase_actual = 'bienvenida',
             updated_at = NOW()
         WHERE id = ? AND ctf_finalizado_at IS NULL",
        [$alumno_id]
    ) > 0;
}

/**
 * Marca inicio de informe
 */
function marcar_informe_iniciado(int $alumno_id): bool {
    return db_execute(
        "UPDATE alumnos
         SET informe_iniciado_at = COALESCE(informe_iniciado_at, NOW()),
             fase_actual = 'informe',
             updated_at = NOW()
         WHERE id = ?",
        [$alumno_id]
    ) > 0;
}

/**
 * Marca fin de informe
 */
function marcar_informe_finalizado(int $alumno_id): bool {
    return db_execute(
        "UPDATE alumnos
         SET informe_finalizado_at = NOW(),
             fase_actual = 'finalizado',
             updated_at = NOW()
         WHERE id = ? AND informe_finalizado_at IS NULL",
        [$alumno_id]
    ) > 0;
}

/**
 * Recalcula las notas del alumno
 */
function recalcular_notas_alumno(int $alumno_id): void {
    // Nota del test
    $nota_test = (float)db_fetch_value(
        "SELECT COALESCE(SUM(puntaje), 0) FROM respuestas_test WHERE alumno_id = ?",
        [$alumno_id]
    );

    // Nota del CTF
    $nota_ctf = (float)db_fetch_value(
        "SELECT COALESCE(SUM(puntaje_asignado), 0) FROM ctf_progreso WHERE alumno_id = ?",
        [$alumno_id]
    );

    // Actualizar
    db_execute(
        "UPDATE alumnos SET nota_test = ?, nota_ctf = ?, nota_final = ?, updated_at = NOW() WHERE id = ?",
        [$nota_test, $nota_ctf, $nota_test + $nota_ctf, $alumno_id]
    );

    log_message('INFO', "Notas recalculadas para alumno {$alumno_id}: Test={$nota_test}, CTF={$nota_ctf}");
}

/**
 * Obtiene estadísticas de un alumno
 */
function get_alumno_stats(int $alumno_id): array {
    $alumno = get_alumno_by_id($alumno_id);

    if (!$alumno) {
        return [];
    }

    // Estadísticas del test
    $test_stats = db_fetch_one(
        "SELECT
            COUNT(*) as total,
            SUM(CASE WHEN es_correcta = 1 THEN 1 ELSE 0 END) as correctas,
            SUM(puntaje) as puntos
         FROM respuestas_test
         WHERE alumno_id = ?",
        [$alumno_id]
    );

    // Estadísticas del CTF
    $ctf_stats = db_fetch_one(
        "SELECT
            COUNT(*) as total,
            SUM(CASE WHEN flag_correcto = 1 THEN 1 ELSE 0 END) as completadas,
            SUM(CASE WHEN estado = 'bloqueado' THEN 1 ELSE 0 END) as bloqueadas,
            SUM(puntaje_asignado) as puntos
         FROM ctf_progreso
         WHERE alumno_id = ?",
        [$alumno_id]
    );

    return [
        'alumno' => $alumno,
        'test' => $test_stats,
        'ctf' => $ctf_stats,
    ];
}
