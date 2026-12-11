<?php
declare(strict_types=1);
require_once __DIR__ . '/_common.php';

$ctx = api_require_auth();
$action = (string)($_POST['action'] ?? ($_GET['action'] ?? ''));

// Point d'entree dedie aux actions bureau/explorateur de l'utilisateur connecte
if ($action === '') {
    api_json(['ok' => false, 'error' => 'Missing desktop action.'], 400);
}
