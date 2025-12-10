<?php
/**
 * admin/logout.php - Cerrar sesión del administrador
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

init_session();
logout_admin();

header('Location: login.php');
exit;
