<?php
declare(strict_types=1);
require_once __DIR__ . '/_common.php';

$ctx = api_require_admin();
$action = (string)($_POST['action'] ?? ($_GET['action'] ?? ''));

// Point d'entree dedie aux actions d'administration serveur
if ($action === '') {
    api_json(['ok' => false, 'error' => 'Missing admin action.'], 400);
}
