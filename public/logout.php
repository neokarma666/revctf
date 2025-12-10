<?php
/**
 * logout.php - Cierre de sesión
 * Sistema v2.0
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

// Iniciar sesión
init_session();

// Cerrar sesión
logout_alumno();

// Redirigir a index
header('Location: index.html');
exit;
