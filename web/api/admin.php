<?php
declare(strict_types=1);
require_once __DIR__ . '/_common.php';

$ctx = api_require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['ajax_admin_status'])) {
    [$stRc, $rawJson] = call_mgr(['--api-status']);
    if ($stRc !== 0) {
        api_json(['ok' => false, 'error' => $rawJson]);
    }
    api_json(['ok' => true, 'status' => json_decode($rawJson, true) ?: []]);
}

$sub = $_POST['sub_action'] ?? '';
$rc = 1; $msg = 'Unknown admin action.'; $okMsg = 'OK';

if ($sub === 'add_user') {
    [$rc, $msg] = call_mgr(['--api-add-user', $_POST['user'] ?? '', $_POST['pass'] ?? '', (string)(int)($_POST['quota'] ?? 0)]);
    $okMsg = 'User created / Utilisateur créé.';
} elseif ($sub === 'passwd') {
    [$rc, $msg] = call_mgr(['--api-passwd', $_POST['user'] ?? '', $_POST['pass'] ?? '']);
    $okMsg = 'Password updated / Mot de passe mis à jour.';
} elseif ($sub === 'user_quota') {
    [$rc, $msg] = call_mgr(['--api-user-quota', $_POST['user'] ?? '', (string)(int)($_POST['quota'] ?? 0)]);
    $okMsg = 'User quota updated / Quota utilisateur mis à jour.';
} elseif ($sub === 'del_user') {
    [$rc, $msg] = call_mgr(['--api-del-user', $_POST['user'] ?? '', !empty($_POST['del_dir']) ? '1' : '0']);
    $okMsg = 'User deleted / Utilisateur supprimé.';
} elseif ($sub === 'add_group') {
    [$rc, $msg] = call_mgr(['--api-add-group', $_POST['group'] ?? '', (string)(int)($_POST['quota'] ?? 0)]);
    $okMsg = 'Group created / Groupe créé.';
} elseif ($sub === 'group_member') {
    [$rc, $msg] = call_mgr(['--api-group-member', $_POST['mode'] ?? 'add', $_POST['group'] ?? '', $_POST['user'] ?? '']);
    $okMsg = 'Members updated / Membres mis à jour.';
} elseif ($sub === 'group_quota') {
    [$rc, $msg] = call_mgr(['--api-group-quota', $_POST['group'] ?? '', (string)(int)($_POST['quota'] ?? 0)]);
    $okMsg = 'Group quota updated / Quota groupe mis à jour.';
} elseif ($sub === 'del_group') {
    [$rc, $msg] = call_mgr(['--api-del-group', $_POST['group'] ?? '', !empty($_POST['del_dir']) ? '1' : '0']);
    $okMsg = 'Group deleted / Groupe supprimé.';
} elseif ($sub === 'backup_manual') {
    [$rc, $msg] = call_mgr(['--api-backup-manual']);
    $okMsg = 'Backup completed / Sauvegarde effectuée.';
} elseif ($sub === 'restore') {
    $scope = $_POST['restore_scope'] ?? 'all';
    [$rc, $msg] = call_mgr(['--api-restore', (string)(int)($_POST['backup_id'] ?? 0), $scope]);
    $okMsg = 'Restore completed / Restauration effectuée.';
} elseif ($sub === 'del_backup') {
    [$rc, $msg] = call_mgr(['--api-del-backup', (string)(int)($_POST['backup_id'] ?? 0)]);
    $okMsg = 'Backup deleted / Sauvegarde supprimée.';
} elseif ($sub === 'set_retention') {
    [$rc, $msg] = call_mgr(['--api-set-retention', (string)(int)($_POST['count'] ?? 10)]);
    $okMsg = 'Retention saved / Rétention enregistrée.';
} elseif ($sub === 'set_backup_dir') {
    $move = !empty($_POST['move_backups']) ? '1' : '0';
    [$rc, $msg] = call_mgr(['--api-set-backup-dir', $_POST['backup_dir'] ?? '', $move]);
    $okMsg = $move === '1' ? 'Backup path updated & data moved / Chemin mis à jour et sauvegardes déplacées.' : 'Backup path updated / Chemin de sauvegarde mis à jour.';
} elseif ($sub === 'set_data_dir') {
    $move = !empty($_POST['move_data']) ? '1' : '0';
    [$rc, $msg] = call_mgr(['--api-set-data-dir', $_POST['data_dir'] ?? '', $move]);
    $okMsg = $move === '1' ? 'Data path updated & files moved / Chemin des données mis à jour et fichiers déplacés.' : 'Data path updated / Chemin des données mis à jour.';
} elseif ($sub === 'wg_settings') {
    [$rc, $msg] = call_mgr(['--api-wg-settings', $_POST['wg_endpoint'] ?? '', $_POST['wg_port'] ?? '51820', $_POST['wg_allowed_ips'] ?? '10.66.66.0/24', $_POST['wg_dns'] ?? '1.1.1.1']);
    $okMsg = 'WireGuard settings saved / Configuration WireGuard enregistrée.';
} elseif ($sub === 'wg_regen') {
    [$rc, $msg] = call_mgr(['--api-wg-regen', $_POST['user'] ?? '']);
    $okMsg = 'WireGuard keys regenerated / Clés WireGuard régénérées.';
} elseif ($sub === 'fw_add') {
    [$rc, $msg] = call_mgr(['--api-fw-add', $_POST['fw_proto'] ?? 'tcp', $_POST['fw_port'] ?? '', $_POST['fw_source'] ?? '']);
    $okMsg = 'Firewall rule added / Règle pare-feu ajoutée.';
} elseif ($sub === 'fw_del') {
    [$rc, $msg] = call_mgr(['--api-fw-del', $_POST['fw_rule_num'] ?? '']);
    $okMsg = 'Firewall rule deleted / Règle pare-feu supprimée.';
} elseif ($sub === 'wg_toggle') {
    [$rc, $msg] = call_mgr(['--api-wg-toggle', $_POST['user'] ?? '', $_POST['enabled'] ?? '1']);
    $okMsg = 'WireGuard peer updated / Accès VPN mis à jour.';
} elseif ($sub === 'wg_internet') {
    [$rc, $msg] = call_mgr(['--api-wg-internet', $_POST['user'] ?? '', $_POST['internet'] ?? '0']);
    $okMsg = 'WireGuard internet option updated / Option Internet VPN mise à jour.';
} elseif ($sub === 'wg_peer_config') {
    [$rc, $out] = call_mgr(['--api-wg-user-config', $_POST['user'] ?? '']);
    if ($rc !== 0) {
        api_json(['ok' => false, 'error' => $out]);
    }
    $decoded = json_decode($out, true) ?: [];
    $decoded['ok'] = true;
    api_json($decoded);
} elseif ($sub === 'check_update') {
    [$rc, $out] = call_mgr(['--api-check-update']);
    if ($rc !== 0) {
        api_json(['ok' => false, 'error' => $out]);
    }
    $decoded = json_decode($out, true) ?: [];
    $decoded['ok'] = true;
    api_json($decoded);
} elseif ($sub === 'do_update') {
    [$rc, $out] = call_mgr(['--api-do-update']);
    $decoded = json_decode($out, true) ?: [];
    api_json([
        'ok' => $rc === 0,
        'new_version' => $decoded['new_version'] ?? '',
        'message' => $rc === 0 ? ('Mise à jour v' . ($decoded['new_version'] ?? '') . ' installée. Rechargement...') : $out,
        'error' => $rc === 0 ? '' : $out
    ]);
} elseif ($sub === 'set_admins') {
    [$rc, $msg] = call_mgr(['--api-set-admins', $_POST['admin_users'] ?? '']);
    $okMsg = 'Admins updated / Administrateurs mis à jour.';
} elseif ($sub === 'set_schedule') {
    $daysArr = !empty($_POST['sched_days']) ? (is_array($_POST['sched_days']) ? $_POST['sched_days'] : explode(',', $_POST['sched_days'])) : [];
    $days = count($daysArr) === 0 || count($daysArr) === 7 ? '*' : implode(',', $daysArr);
    [$rc, $msg] = call_mgr(['--api-set-schedule', $days, $_POST['sched_time'] ?? '02:30']);
    $okMsg = 'Schedule saved / Planification enregistrée.';
}

[$stRc, $stJson] = call_mgr(['--api-status']);
$statusObj = $stRc === 0 ? (json_decode($stJson, true) ?: []) : null;
api_json([
    'ok' => $rc === 0,
    'message' => $rc === 0 ? $okMsg : $msg,
    'error' => $rc === 0 ? '' : $msg,
    'status' => $statusObj
]);
