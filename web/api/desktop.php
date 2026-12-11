<?php
declare(strict_types=1);
require_once __DIR__ . '/_common.php';

$ctx = api_require_auth();
$cur_user = $ctx['user'];
$act = (string)($_POST['action'] ?? ($_GET['action'] ?? ''));

if ($act === 'ajax_upload') {
    $sh = $_POST['share'] ?? 'home';
    $pt = $_POST['path'] ?? '';
    $rel_target = $_POST['rel_file_path'] ?? ($_FILES['file']['name'] ?? '');
    if (empty($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        $errCode = $_FILES['file']['error'] ?? -1;
        api_json(['ok' => false, 'error' => "Upload error (code $errCode)"]);
    }
    if (!is_dir(TMP_UPLOAD_DIR)) { @mkdir(TMP_UPLOAD_DIR, 0775, true); }
    @chmod(TMP_UPLOAD_DIR, 0775);
    $staged = TMP_UPLOAD_DIR . '/' . bin2hex(random_bytes(12));
    if (!move_uploaded_file($_FILES['file']['tmp_name'], $staged) && !@copy($_FILES['file']['tmp_name'], $staged)) {
        api_json(['ok' => false, 'error' => "Cannot write temp file in " . TMP_UPLOAD_DIR]);
    }
    @chmod($staged, 0644);
    [$rc, $msg] = call_mgr(['--api-files-upload', $cur_user, $sh, $pt, $rel_target, $staged]);
    api_json(['ok' => $rc === 0, 'error' => $rc === 0 ? '' : $msg]);
} elseif ($act === 'ajax_mkdir') {
    [$rc, $msg] = call_mgr(['--api-files-mkdir', $cur_user, $_POST['share'] ?? 'home', $_POST['path'] ?? '', $_POST['folder_name'] ?? '']);
    api_json(['ok' => $rc === 0, 'error' => $rc === 0 ? '' : $msg]);
} elseif ($act === 'ajax_rename') {
    [$rc, $msg] = call_mgr(['--api-files-rename', $cur_user, $_POST['share'] ?? 'home', $_POST['item_rel'] ?? '', $_POST['new_name'] ?? '']);
    api_json(['ok' => $rc === 0, 'error' => $rc === 0 ? '' : $msg]);
} elseif ($act === 'ajax_paste') {
    [$rc, $msg] = call_mgr(['--api-files-paste', $cur_user, $_POST['cb_mode'] ?? 'copy', $_POST['src_share'] ?? 'home', $_POST['src_rel'] ?? '', $_POST['dst_share'] ?? 'home', $_POST['dst_path'] ?? '']);
    api_json(['ok' => $rc === 0, 'error' => $rc === 0 ? '' : $msg]);
} elseif ($act === 'ajax_delete') {
    [$rc, $msg] = call_mgr(['--api-files-delete', $cur_user, $_POST['share'] ?? 'home', $_POST['item_rel'] ?? '']);
    api_json(['ok' => $rc === 0, 'error' => $rc === 0 ? '' : $msg]);
} elseif ($act === 'ajax_change_own_pass') {
    $oldP = $_POST['old_pass'] ?? '';
    $newP = $_POST['new_pass'] ?? '';
    $cnfP = $_POST['confirm_pass'] ?? '';
    if ($newP !== $cnfP) {
        api_json(['ok' => false, 'error' => 'Password confirmation does not match.']);
    }
    [$rc, $msg] = call_mgr(['--api-user-passwd', $cur_user, $oldP, $newP]);
    api_json(['ok' => $rc === 0, 'error' => $rc === 0 ? '' : $msg]);
} elseif ($act === 'ajax_read_file') {
    [$rc, $out] = call_mgr(['--api-files-read', $cur_user, $_POST['share'] ?? 'home', $_POST['item_rel'] ?? '']);
    if ($rc !== 0) {
        api_json(['ok' => false, 'error' => $out]);
    }
    $decoded = json_decode($out, true) ?: [];
    $decoded['ok'] = true;
    api_json($decoded);
} elseif ($act === 'ajax_write_file') {
    $b64 = base64_encode($_POST['content'] ?? '');
    [$rc, $out] = call_mgr(['--api-files-write', $cur_user, $_POST['share'] ?? 'home', $_POST['item_rel'] ?? '', $b64]);
    if ($rc !== 0) {
        api_json(['ok' => false, 'error' => $out]);
    }
    $decoded = json_decode($out, true) ?: [];
    $decoded['ok'] = true;
    api_json($decoded);
} elseif ($act === 'ajax_epub_read') {
    [$rc, $out] = call_mgr(['--api-epub-read', $cur_user, $_POST['share'] ?? 'home', $_POST['item_rel'] ?? '']);
    $decoded = $rc === 0 ? (json_decode($out, true) ?: []) : [];
    api_json($rc === 0 ? array_merge(['ok' => true], $decoded) : ['ok' => false, 'error' => $out]);
} elseif ($act === 'ajax_epub_save') {
    [$rc, $out] = call_mgr(['--api-epub-save', $cur_user, $_POST['share'] ?? 'home', $_POST['item_rel'] ?? '', $_POST['payload'] ?? '{}']);
    $decoded = $rc === 0 ? (json_decode($out, true) ?: []) : [];
    api_json($rc === 0 ? array_merge(['ok' => true], $decoded) : ['ok' => false, 'error' => $out]);
} elseif ($act === 'ajax_epub_convert') {
    [$rc, $out] = call_mgr([
        '--api-epub-convert', $cur_user,
        $_POST['share'] ?? 'home',
        $_POST['rel_dir'] ?? '',
        $_POST['base_name'] ?? 'book',
        $_POST['out_fmt'] ?? 'docx',
        $_POST['payload'] ?? '{}'
    ]);
    $decoded = $rc === 0 ? (json_decode($out, true) ?: []) : [];
    api_json($rc === 0 ? array_merge(['ok' => true], $decoded) : ['ok' => false, 'error' => $out]);
} elseif ($act === 'ajax_epub_import') {
    if (empty($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        api_json(['ok' => false, 'error' => 'Upload error']);
    }
    if (!is_dir(TMP_UPLOAD_DIR)) { @mkdir(TMP_UPLOAD_DIR, 0775, true); }
    $staged = TMP_UPLOAD_DIR . '/imp_' . bin2hex(random_bytes(10));
    if (!move_uploaded_file($_FILES['file']['tmp_name'], $staged) && !@copy($_FILES['file']['tmp_name'], $staged)) {
        api_json(['ok' => false, 'error' => 'Cannot write temp file']);
    }
    @chmod($staged, 0644);
    [$rc, $out] = call_mgr(['--api-epub-import', $cur_user, $staged, $_FILES['file']['name'] ?? 'import.bin']);
    $decoded = $rc === 0 ? (json_decode($out, true) ?: []) : [];
    api_json($rc === 0 ? array_merge(['ok' => true], $decoded) : ['ok' => false, 'error' => $out]);
} elseif ($act === 'ajax_wg_my_config') {
    [$rc, $out] = call_mgr(['--api-wg-user-config', $cur_user]);
    if ($rc !== 0) {
        api_json(['ok' => false, 'error' => $out]);
    }
    $decoded = json_decode($out, true) ?: [];
    $decoded['ok'] = true;
    api_json($decoded);
}

api_json(['ok' => false, 'error' => 'Unknown desktop action.'], 400);
