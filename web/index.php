<?php
session_start();
set_time_limit(300);
if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }

const APP_BASE = '/opt/samba-manager';
const CFG_FILE = APP_BASE . '/config/mariadb.cnf';
const TMP_UPLOAD_DIR = APP_BASE . '/tmp';
const DEFAULT_UI_LANG = 'en';
$app_version = is_file(APP_BASE . '/VERSION') ? trim(file_get_contents(APP_BASE . '/VERSION')) : '3.0.0';

function call_mgr(array $args): array {
    $sock = @stream_socket_client('unix:///run/samba-manager.sock', $errno, $errstr, 300);
    if (!$sock) return [1, "Socket API unavailable: $errstr ($errno)"];
    stream_set_timeout($sock, 300);
    fwrite($sock, json_encode(array_values($args)) . "\n");
    $raw = stream_get_contents($sock);
    fclose($sock);
    $res = json_decode($raw, true);
    if (!is_array($res)) return [1, "Invalid response from Samba Manager daemon."];
    return [(int)($res['rc'] ?? 1), (string)($res['out'] ?? '')];
}

$hostname = trim(gethostname() ?: 'srv1');
$ip_addr = trim(shell_exec("hostname -I | awk '{print \$1}'") ?: '');

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: /');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $login_err = 'Session expired / Session expirée.';
    } else {
        $u = trim($_POST['username'] ?? '');
        $p = $_POST['password'] ?? '';
        [$rc, $out] = call_mgr(['--api-auth', $u, $p]);
        $auth = json_decode($out, true);
        if ($rc === 0 && !empty($auth['ok'])) {
            session_regenerate_id(true);
            $_SESSION['smb_user'] = $auth['user'];
            $_SESSION['is_admin'] = !empty($auth['is_admin']);
            $_SESSION['csrf'] = bin2hex(random_bytes(16));
            header('Location: /');
            exit;
        }
        $login_err = $auth['error'] ?? ($out ?: 'Invalid credentials.');
    }
}

if (isset($_GET['s'])) {
    $shToken = trim($_GET['s']);
    $shErr = '';
    [$sRc, $sOut] = call_mgr(['--api-share-info', $shToken]);
    $shInfo = $sRc === 0 ? (json_decode($sOut, true) ?: null) : null;
    if (!$shInfo) {
        $shErr = $sOut ?: 'Lien introuvable ou expiré.';
    } else {
        $wantDl = ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'public_dl')
                  || (isset($_GET['dl']) && empty($shInfo['has_password']));
        if ($wantDl) {
            $pw = $_POST['share_pass'] ?? '';
            [$dRc, $dOut] = call_mgr(['--api-share-download', $shToken, $pw]);
            $meta = $dRc === 0 ? (json_decode($dOut, true) ?: null) : null;
            if ($meta && !empty($meta['path']) && is_file($meta['path'])) {
                ignore_user_abort(true);
                register_shutdown_function(function() use ($meta) {
                    if (is_file($meta['path'])) @unlink($meta['path']);
                });
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . str_replace(['"', "\r", "\n"], '', $meta['name']) . '"');
                header('Content-Length: ' . (int)$meta['size']);
                readfile($meta['path']);
                exit;
            }
            $shErr = $dOut ?: 'Mot de passe incorrect ou erreur de téléchargement.';
        }
    }
    $szBytes = (int)($shInfo['size'] ?? 0);
    $szStr = $szBytes >= 1073741824 ? round($szBytes/1073741824, 2) . ' Go'
           : ($szBytes >= 1048576 ? round($szBytes/1048576, 2) . ' Mo'
           : ($szBytes >= 1024 ? round($szBytes/1024, 1) . ' Ko' : $szBytes . ' o'));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Partage de fichier — <?= htmlspecialchars($hostname) ?></title>
<style>
* { box-sizing:border-box; font-family:'Segoe UI Variable','Segoe UI',system-ui,sans-serif; }
body { margin:0; min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px; background:radial-gradient(circle at 20% 20%, #1e3a8a 0%, #0f172a 48%, #090d16 100%); color:#f3f4f6; }
.card { width:100%; max-width:430px; padding:30px 26px; border-radius:14px; background:rgba(32,32,32,0.86); backdrop-filter:blur(20px); border:1px solid rgba(255,255,255,0.12); box-shadow:0 24px 60px rgba(0,0,0,0.65); text-align:center; }
.ico { font-size:2.8rem; margin-bottom:10px; }
h1 { margin:0 0 6px; font-size:1.2rem; word-break:break-word; }
.meta { font-size:.84rem; color:#a1a1aa; margin-bottom:18px; }
input { width:100%; background:rgba(255,255,255,0.06); border:1px solid rgba(255,255,255,0.16); border-bottom:2px solid #60cdff; color:#fff; padding:10px 12px; border-radius:6px; font-size:.94rem; margin-bottom:14px; }
button, a.btn { display:inline-block; width:100%; background:#60cdff; color:#000; border:none; padding:11px; border-radius:6px; font-weight:700; font-size:.94rem; cursor:pointer; text-decoration:none; }
button:hover, a.btn:hover { background:#4cc2ff; }
.err { background:rgba(239,68,68,.2); border:1px solid #ef4444; color:#fca5a5; padding:10px 12px; border-radius:6px; font-size:.84rem; margin-bottom:14px; }
</style>
</head>
<body>
  <div class="card">
    <div class="ico"><?= $shInfo ? '📦' : '⛔' ?></div>
    <?php if (!$shInfo): ?>
      <h1>Lien indisponible</h1>
      <div class="err"><?= htmlspecialchars($shErr) ?></div>
    <?php else: ?>
      <h1><?= htmlspecialchars($shInfo['file_name']) ?></h1>
      <div class="meta">
        Taille : <strong><?= htmlspecialchars($szStr) ?></strong>
        <?php if (!empty($shInfo['expires_at'])): ?><br>Expire le : <?= htmlspecialchars($shInfo['expires_at']) ?><?php endif; ?>
      </div>
      <?php if ($shErr): ?><div class="err"><?= htmlspecialchars($shErr) ?></div><?php endif; ?>
      <?php if (!empty($shInfo['has_password'])): ?>
        <form method="post">
          <input type="hidden" name="action" value="public_dl">
          <input type="password" name="share_pass" placeholder="Mot de passe du lien" required autofocus>
          <button type="submit">🔓 Déverrouiller &amp; Télécharger</button>
        </form>
      <?php else: ?>
        <a class="btn" href="?s=<?= urlencode($shToken) ?>&amp;dl=1">⬇️ Télécharger le fichier</a>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</body>
</html>
<?php
    exit;
}

if (empty($_SESSION['smb_user'])) {
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login / Connexion — <?= htmlspecialchars($hostname) ?></title>
<style>
* { box-sizing:border-box; font-family:'Segoe UI Variable','Segoe UI',system-ui,sans-serif; }
body {
  margin:0; min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px;
  background:radial-gradient(circle at 20% 20%, #1e3a8a 0%, #0f172a 48%, #090d16 100%);
  color:#f3f4f6;
}
.win-login {
  width:100%; max-width:395px; padding:32px 28px; border-radius:14px; position:relative;
  background:rgba(32, 32, 32, 0.82); backdrop-filter:blur(24px);
  border:1px solid rgba(255,255,255,0.12); box-shadow:0 24px 60px rgba(0,0,0,0.65);
  text-align:center;
}
.lang-switch-top {
  position:absolute; top:14px; right:14px; display:flex; gap:4px;
}
.lang-pill {
  background:rgba(255,255,255,0.08); border:1px solid rgba(255,255,255,0.16);
  color:#e2e8f0; border-radius:6px; padding:3px 8px; font-size:.76rem; cursor:pointer; font-weight:600;
}
.lang-pill.active { background:#60cdff; color:#000; border-color:#60cdff; }
.avatar {
  width:74px; height:74px; border-radius:50%; margin:8px auto 14px;
  background:linear-gradient(135deg, #60cdff, #0078d4);
  display:flex; align-items:center; justify-content:center; font-size:2rem; color:#0b1120; font-weight:700;
}
h1 { margin:0 0 4px; font-size:1.35rem; font-weight:600; color:#fff; }
p { margin:0 0 22px; font-size:.86rem; color:#a1a1aa; }
input {
  width:100%; background:rgba(255,255,255,0.06); border:1px solid rgba(255,255,255,0.14);
  border-bottom:2px solid #60cdff; color:#fff; padding:10px 12px; border-radius:6px;
  font-size:.94rem; margin-bottom:13px; text-align:left;
}
input:focus { outline:none; background:rgba(255,255,255,0.1); }
button.submit-btn {
  width:100%; background:#60cdff; color:#000; border:none; padding:10px;
  border-radius:6px; font-weight:600; font-size:.94rem; cursor:pointer; margin-top:4px;
}
button.submit-btn:hover { background:#4cc2ff; }
.err { background:rgba(239,68,68,.2); border:1px solid #ef4444; color:#fca5a5; padding:9px 12px; border-radius:6px; font-size:.84rem; margin-bottom:14px; }

.admin-tabs-bar {
  display:flex; align-items:center; gap:6px; padding:8px 14px;
  background:var(--win-mica); border-bottom:1px solid var(--win-border);
  flex-shrink:0; flex-wrap:wrap;
}
.admin-tab-btn {
  display:inline-flex; align-items:center; gap:6px; padding:7px 14px;
  background:transparent; color:var(--win-muted); border:1px solid transparent;
  border-radius:7px; font-size:.84rem; font-weight:600; cursor:pointer;
}
.admin-tab-btn:hover { background:var(--win-hover); color:var(--win-text); }
.admin-tab-btn.active {
  background:var(--win-sel); color:var(--win-accent); border-color:var(--win-accent);
}
.admin-busy-bar {
  display:none; padding:6px 14px; background:var(--win-sel);
  border-bottom:1px solid var(--win-accent); font-size:.82rem; color:var(--win-accent);
  font-weight:600; flex-shrink:0;
}

.np-wrap { display:flex; flex-direction:column; height:100%; background:var(--win-bg); }
.np-toolbar {
  display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:6px;
  padding:6px 10px; background:var(--win-layer); border-bottom:1px solid var(--win-border); flex-shrink:0;
}
.np-findbar {
  display:none; align-items:center; gap:6px; flex-wrap:wrap;
  padding:6px 10px; background:var(--win-mica); border-bottom:1px solid var(--win-border); flex-shrink:0;
}
.np-findbar.open { display:flex; }
.np-findbar input { width:170px; padding:4px 8px; font-size:.82rem; }
.np-editor {
  flex:1; width:100%; border:none; outline:none; resize:none; padding:12px 14px;
  background:var(--win-bg); color:var(--win-text);
  font-family:'Cascadia Code','Fira Code','Consolas',monospace; font-size:14px; line-height:1.5;
  white-space:pre-wrap; overflow:auto; tab-size:4; user-select:text;
}
.np-editor.nowrap { white-space:pre; }
.np-editor.sans { font-family:'Segoe UI Variable','Segoe UI',system-ui,sans-serif; }
.np-statusbar {
  display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;
  padding:4px 12px; background:var(--win-mica); border-top:1px solid var(--win-border);
  font-size:.76rem; color:var(--win-muted); flex-shrink:0;
}
</style>
</head>
<body>
  <div class="win-login">
    <div class="lang-switch-top">
      <button type="button" id="btn-lang-fr" class="lang-pill" onclick="setLoginLang('fr')">FR</button>
      <button type="button" id="btn-lang-en" class="lang-pill" onclick="setLoginLang('en')">EN</button>
    </div>
    <div class="avatar">📁</div>
    <h1><?= htmlspecialchars($hostname) ?></h1>
    <p id="lbl-sub">Bureau &amp; Explorateur réseau &bull; Compte Samba</p>
    <?php if (!empty($login_err)): ?><div class="err"><?= htmlspecialchars($login_err) ?></div><?php endif; ?>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
      <input type="hidden" name="action" value="login">
      <input id="inp-u" type="text" name="username" placeholder="Nom d'utilisateur Samba" required autofocus autocomplete="username">
      <input id="inp-p" type="password" name="password" placeholder="Mot de passe" required autocomplete="current-password">
      <button id="btn-sub" class="submit-btn" type="submit">Se connecter</button>
    </form>
  </div>
<script>
const DEF_LANG = <?= json_encode(DEFAULT_UI_LANG) ?>;
function setLoginLang(l) {
  localStorage.setItem('win_ui_lang', l);
  document.getElementById('btn-lang-fr').classList.toggle('active', l === 'fr');
  document.getElementById('btn-lang-en').classList.toggle('active', l === 'en');
  if (l === 'en') {
    document.getElementById('lbl-sub').textContent = 'Desktop & Network File Explorer • Samba Account';
    document.getElementById('inp-u').placeholder = 'Samba username';
    document.getElementById('inp-p').placeholder = 'Password';
    document.getElementById('btn-sub').textContent = 'Sign in';
  } else {
    document.getElementById('lbl-sub').textContent = 'Bureau & Explorateur réseau • Compte Samba';
    document.getElementById('inp-u').placeholder = "Nom d'utilisateur Samba";
    document.getElementById('inp-p').placeholder = 'Mot de passe';
    document.getElementById('btn-sub').textContent = 'Se connecter';
  }
}
setLoginLang(localStorage.getItem('win_ui_lang') || DEF_LANG || 'fr');
</script>
</body>
</html>
<?php
    exit;
}

$cur_user = $_SESSION['smb_user'];
$is_admin = !empty($_SESSION['is_admin']);

if (isset($_GET['ajax_admin_status'])) {
    header('Content-Type: application/json; charset=utf-8');
    if (!$is_admin) { echo json_encode(['ok' => false, 'error' => 'Admin required']); exit; }
    [$stRc, $rawJson] = call_mgr(['--api-status']);
    if ($stRc !== 0) {
        echo json_encode(['ok' => false, 'error' => $rawJson]);
    } else {
        echo json_encode(['ok' => true, 'status' => json_decode($rawJson, true) ?: []]);
    }
    exit;
}

if (isset($_GET['ajax_list'])) {
    header('Content-Type: application/json; charset=utf-8');
    $sh = $_GET['share'] ?? 'home';
    $pt = $_GET['path'] ?? '';
    [$rc, $out] = call_mgr(['--api-files-list', $cur_user, $sh, $pt]);
    if ($rc !== 0) {
        echo json_encode(['ok' => false, 'error' => $out]);
    } else {
        $decoded = json_decode($out, true) ?: [];
        $decoded['ok'] = true;
        echo json_encode($decoded);
    }
    exit;
}

if (isset($_GET['download_file'])) {
    ignore_user_abort(true);
    $f_share = $_GET['share'] ?? 'home';
    $f_rel = $_GET['download_file'];
    [$rc, $out] = call_mgr(['--api-files-download', $cur_user, $f_share, $f_rel]);
    $meta = json_decode($out, true);
    if ($rc === 0 && !empty($meta['path']) && is_file($meta['path'])) {
        register_shutdown_function(function() use ($meta) {
            if (is_file($meta['path'])) @unlink($meta['path']);
        });
        $inline = !empty($_GET['inline']);
        $mime = 'application/octet-stream';
        if ($inline) {
            $ext = strtolower(pathinfo($meta['name'], PATHINFO_EXTENSION));
            $mimeMap = [
                'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
                'gif' => 'image/gif', 'webp' => 'image/webp', 'svg' => 'image/svg+xml',
                'bmp' => 'image/bmp', 'pdf' => 'application/pdf'
            ];
            $mime = $mimeMap[$ext] ?? 'application/octet-stream';
        }
        $disp = $inline ? 'inline' : 'attachment';
        header('Content-Type: ' . $mime);
        header('Content-Disposition: ' . $disp . '; filename="' . str_replace(['"', "\r", "\n"], '', $meta['name']) . '"');
        header('Content-Length: ' . (int)$meta['size']);
        readfile($meta['path']);
        exit;
    }
    http_response_code(404);
    exit('File not found or access denied.');
}

if (isset($_GET['download_wg'])) {
    $reqUser = trim($_GET['download_wg']);
    $targetUser = ($is_admin && $reqUser !== '' && $reqUser !== '1') ? $reqUser : $cur_user;
    [$rc, $out] = call_mgr(['--api-wg-user-config', $targetUser]);
    $wg = json_decode($out, true);
    if ($rc === 0 && !empty($wg['config_text'])) {
        $fname = preg_replace('/[^a-zA-Z0-9._-]/', '_', $targetUser) . '-wg0.conf';
        header('Content-Type: text/plain; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $fname . '"');
        header('Content-Length: ' . strlen($wg['config_text']));
        echo $wg['config_text'];
        exit;
    }
    http_response_code(404);
    exit('WireGuard config unavailable.');
}

if (isset($_GET['download_id'])) {
    if (!$is_admin) { http_response_code(403); exit('Admin access required.'); }
    $id = (int)$_GET['download_id'];
    $cfg = parse_ini_file(CFG_FILE);
    $pdo = new PDO("mysql:host={$cfg['DB_HOST']};port={$cfg['DB_PORT']};dbname={$cfg['DB_NAME']};charset=utf8mb4", $cfg['DB_USER'], $cfg['DB_PASS']);
    $stmt = $pdo->prepare("SELECT name, archive_blob, conf_bytes FROM backups WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row && !empty($row['archive_blob'])) {
        $base = basename($row['name']);
        if (preg_match('/(\d{4})-(\d{2})-(\d{2})_(\d{2})(\d{2})/', $base, $m)) {
            $fname = "backup_{$m[3]}-{$m[2]}-{$m[1]}_{$m[4]}-{$m[5]}.tar.gz";
        } else {
            $fname = preg_replace('/\.tar\.gz$/', '', $base) . '.tar.gz';
        }
        header('Content-Type: application/gzip');
        header('Content-Disposition: attachment; filename="' . $fname . '"');
        header('Content-Length: ' . (int)$row['conf_bytes']);
        echo $row['archive_blob'];
        exit;
    }
    http_response_code(404);
    exit('Archive not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && str_starts_with($_POST['action'] ?? '', 'ajax_')) {
    header('Content-Type: application/json; charset=utf-8');
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token.']);
        exit;
    }
    $act = $_POST['action'];
    if ($act === 'ajax_upload') {
        $sh = $_POST['share'] ?? 'home';
        $pt = $_POST['path'] ?? '';
        $rel_target = $_POST['rel_file_path'] ?? ($_FILES['file']['name'] ?? '');
        if (empty($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            $errCode = $_FILES['file']['error'] ?? -1;
            echo json_encode(['ok' => false, 'error' => "Upload error (code $errCode)"]);
            exit;
        }
        if (!is_dir(TMP_UPLOAD_DIR)) { @mkdir(TMP_UPLOAD_DIR, 0775, true); }
        @chmod(TMP_UPLOAD_DIR, 0775);
        $staged = TMP_UPLOAD_DIR . '/' . bin2hex(random_bytes(12));
        if (!move_uploaded_file($_FILES['file']['tmp_name'], $staged) && !@copy($_FILES['file']['tmp_name'], $staged)) {
            echo json_encode(['ok' => false, 'error' => "Cannot write temp file in " . TMP_UPLOAD_DIR]);
            exit;
        }
        @chmod($staged, 0644);
        [$rc, $msg] = call_mgr(['--api-files-upload', $cur_user, $sh, $pt, $rel_target, $staged]);
        echo json_encode(['ok' => $rc === 0, 'error' => $rc === 0 ? '' : $msg]);
        exit;
    } elseif ($act === 'ajax_mkdir') {
        [$rc, $msg] = call_mgr(['--api-files-mkdir', $cur_user, $_POST['share'] ?? 'home', $_POST['path'] ?? '', $_POST['folder_name'] ?? '']);
        echo json_encode(['ok' => $rc === 0, 'error' => $rc === 0 ? '' : $msg]);
        exit;
    } elseif ($act === 'ajax_rename') {
        [$rc, $msg] = call_mgr(['--api-files-rename', $cur_user, $_POST['share'] ?? 'home', $_POST['item_rel'] ?? '', $_POST['new_name'] ?? '']);
        echo json_encode(['ok' => $rc === 0, 'error' => $rc === 0 ? '' : $msg]);
        exit;
    } elseif ($act === 'ajax_paste') {
        [$rc, $msg] = call_mgr(['--api-files-paste', $cur_user, $_POST['cb_mode'] ?? 'copy', $_POST['src_share'] ?? 'home', $_POST['src_rel'] ?? '', $_POST['dst_share'] ?? 'home', $_POST['dst_path'] ?? '']);
        echo json_encode(['ok' => $rc === 0, 'error' => $rc === 0 ? '' : $msg]);
        exit;
    } elseif ($act === 'ajax_delete') {
        [$rc, $msg] = call_mgr(['--api-files-delete', $cur_user, $_POST['share'] ?? 'home', $_POST['item_rel'] ?? '']);
        echo json_encode(['ok' => $rc === 0, 'error' => $rc === 0 ? '' : $msg]);
        exit;
    } elseif ($act === 'ajax_change_own_pass') {
        $oldP = $_POST['old_pass'] ?? '';
        $newP = $_POST['new_pass'] ?? '';
        $cnfP = $_POST['confirm_pass'] ?? '';
        if ($newP !== $cnfP) {
            echo json_encode(['ok' => false, 'error' => 'Password confirmation does not match.']);
            exit;
        }
        [$rc, $msg] = call_mgr(['--api-user-passwd', $cur_user, $oldP, $newP]);
        echo json_encode(['ok' => $rc === 0, 'error' => $rc === 0 ? '' : $msg]);
        exit;
    } elseif ($act === 'ajax_read_file') {
        [$rc, $out] = call_mgr(['--api-files-read', $cur_user, $_POST['share'] ?? 'home', $_POST['item_rel'] ?? '']);
        if ($rc !== 0) {
            echo json_encode(['ok' => false, 'error' => $out]);
        } else {
            $decoded = json_decode($out, true) ?: [];
            $decoded['ok'] = true;
            echo json_encode($decoded);
        }
        exit;
    } elseif ($act === 'ajax_write_file') {
        $b64 = base64_encode($_POST['content'] ?? '');
        [$rc, $out] = call_mgr(['--api-files-write', $cur_user, $_POST['share'] ?? 'home', $_POST['item_rel'] ?? '', $b64]);
        if ($rc !== 0) {
            echo json_encode(['ok' => false, 'error' => $out]);
        } else {
            $decoded = json_decode($out, true) ?: [];
            $decoded['ok'] = true;
            echo json_encode($decoded);
        }
        exit;
    } elseif ($act === 'ajax_share_create') {
        [$rc, $out] = call_mgr([
            '--api-share-create', $cur_user,
            $_POST['share'] ?? 'home',
            $_POST['item_rel'] ?? '',
            (string)(int)($_POST['hours'] ?? 24),
            $_POST['share_pass'] ?? ''
        ]);
        if ($rc !== 0) {
            echo json_encode(['ok' => false, 'error' => $out]);
        } else {
            $decoded = json_decode($out, true) ?: [];
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? ($ip_addr . ':8088');
            $decoded['url'] = $scheme . '://' . $host . '/?s=' . ($decoded['token'] ?? '');
            $decoded['ok'] = true;
            echo json_encode($decoded);
        }
        exit;
    } elseif ($act === 'ajax_epub_read') {
        [$rc, $out] = call_mgr(['--api-epub-read', $cur_user, $_POST['share'] ?? 'home', $_POST['item_rel'] ?? '']);
        if ($rc !== 0) {
            echo json_encode(['ok' => false, 'error' => $out]);
        } else {
            $decoded = json_decode($out, true) ?: [];
            $decoded['ok'] = true;
            echo json_encode($decoded);
        }
        exit;
    } elseif ($act === 'ajax_epub_save') {
        [$rc, $out] = call_mgr(['--api-epub-save', $cur_user, $_POST['share'] ?? 'home', $_POST['item_rel'] ?? '', $_POST['payload'] ?? '{}']);
        if ($rc !== 0) {
            echo json_encode(['ok' => false, 'error' => $out]);
        } else {
            $decoded = json_decode($out, true) ?: [];
            $decoded['ok'] = true;
            echo json_encode($decoded);
        }
        exit;
    } elseif ($act === 'ajax_wg_my_config') {
        [$rc, $out] = call_mgr(['--api-wg-user-config', $cur_user]);
        if ($rc !== 0) {
            echo json_encode(['ok' => false, 'error' => $out]);
        } else {
            $decoded = json_decode($out, true) ?: [];
            $decoded['ok'] = true;
            echo json_encode($decoded);
        }
        exit;
    } elseif ($act === 'ajax_admin') {
        if (!$is_admin) {
            echo json_encode(['ok' => false, 'error' => 'Admin access required.']);
            exit;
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
        } elseif ($sub === 'wg_toggle') {
            [$rc, $msg] = call_mgr(['--api-wg-toggle', $_POST['user'] ?? '', $_POST['enabled'] ?? '1']);
            $okMsg = 'WireGuard peer updated / Accès VPN mis à jour.';
        } elseif ($sub === 'wg_peer_config') {
            [$rc, $out] = call_mgr(['--api-wg-user-config', $_POST['user'] ?? '']);
            if ($rc !== 0) {
                echo json_encode(['ok' => false, 'error' => $out]);
            } else {
                $decoded = json_decode($out, true) ?: [];
                $decoded['ok'] = true;
                echo json_encode($decoded);
            }
            exit;
        } elseif ($sub === 'check_update') {
            [$rc, $out] = call_mgr(['--api-check-update']);
            if ($rc !== 0) {
                echo json_encode(['ok' => false, 'error' => $out]);
            } else {
                $decoded = json_decode($out, true) ?: [];
                $decoded['ok'] = true;
                echo json_encode($decoded);
            }
            exit;
        } elseif ($sub === 'do_update') {
            [$rc, $out] = call_mgr(['--api-do-update']);
            $decoded = json_decode($out, true) ?: [];
            echo json_encode([
                'ok' => $rc === 0,
                'new_version' => $decoded['new_version'] ?? '',
                'message' => $rc === 0 ? ('Mise à jour v' . ($decoded['new_version'] ?? '') . ' installée. Rechargement...') : $out,
                'error' => $rc === 0 ? '' : $out
            ]);
            exit;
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
        echo json_encode([
            'ok' => $rc === 0,
            'message' => $rc === 0 ? $okMsg : $msg,
            'error' => $rc === 0 ? '' : $msg,
            'status' => $statusObj
        ]);
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $is_admin) {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $_SESSION['flash'] = ['err', 'Session expired.'];
        header('Location: /');
        exit;
    }
    $act = $_POST['action'] ?? '';
    if ($act === 'add_user') { [$rc, $msg] = call_mgr(['--api-add-user', $_POST['user'] ?? '', $_POST['pass'] ?? '', (string)(int)($_POST['quota'] ?? 0)]); $_SESSION['flash'] = $rc === 0 ? ['ok', "User created / Utilisateur créé."] : ['err', $msg]; }
    elseif ($act === 'passwd') { [$rc, $msg] = call_mgr(['--api-passwd', $_POST['user'] ?? '', $_POST['pass'] ?? '']); $_SESSION['flash'] = $rc === 0 ? ['ok', "Password updated / Mot de passe mis à jour."] : ['err', $msg]; }
    elseif ($act === 'user_quota') { [$rc, $msg] = call_mgr(['--api-user-quota', $_POST['user'] ?? '', (string)(int)($_POST['quota'] ?? 0)]); $_SESSION['flash'] = $rc === 0 ? ['ok', "User quota updated / Quota utilisateur mis à jour."] : ['err', $msg]; }
    elseif ($act === 'del_user') { [$rc, $msg] = call_mgr(['--api-del-user', $_POST['user'] ?? '', isset($_POST['del_dir']) ? '1' : '0']); $_SESSION['flash'] = $rc === 0 ? ['ok', "User deleted / Utilisateur supprimé."] : ['err', $msg]; }
    elseif ($act === 'add_group') { [$rc, $msg] = call_mgr(['--api-add-group', $_POST['group'] ?? '', (string)(int)($_POST['quota'] ?? 0)]); $_SESSION['flash'] = $rc === 0 ? ['ok', "Group created / Groupe créé."] : ['err', $msg]; }
    elseif ($act === 'group_member') { [$rc, $msg] = call_mgr(['--api-group-member', $_POST['mode'] ?? 'add', $_POST['group'] ?? '', $_POST['user'] ?? '']); $_SESSION['flash'] = $rc === 0 ? ['ok', "Members updated / Membres mis à jour."] : ['err', $msg]; }
    elseif ($act === 'group_quota') { [$rc, $msg] = call_mgr(['--api-group-quota', $_POST['group'] ?? '', (string)(int)($_POST['quota'] ?? 0)]); $_SESSION['flash'] = $rc === 0 ? ['ok', "Group quota updated / Quota groupe mis à jour."] : ['err', $msg]; }
    elseif ($act === 'del_group') { [$rc, $msg] = call_mgr(['--api-del-group', $_POST['group'] ?? '', isset($_POST['del_dir']) ? '1' : '0']); $_SESSION['flash'] = $rc === 0 ? ['ok', "Group deleted / Groupe supprimé."] : ['err', $msg]; }
    elseif ($act === 'backup_manual') { [$rc, $msg] = call_mgr(['--api-backup-manual']); $_SESSION['flash'] = $rc === 0 ? ['ok', "Backup completed / Sauvegarde effectuée."] : ['err', $msg]; }
    elseif ($act === 'restore') {
        $scope = $_POST['restore_scope'] ?? 'all';
        [$rc, $msg] = call_mgr(['--api-restore', (string)(int)($_POST['backup_id'] ?? 0), $scope]);
        $_SESSION['flash'] = $rc === 0 ? ['ok', "Restore completed / Restauration effectuée."] : ['err', $msg];
    }
    elseif ($act === 'del_backup') { [$rc, $msg] = call_mgr(['--api-del-backup', (string)(int)($_POST['backup_id'] ?? 0)]); $_SESSION['flash'] = $rc === 0 ? ['ok', "Backup deleted / Sauvegarde supprimée."] : ['err', $msg]; }
    elseif ($act === 'set_retention') { [$rc, $msg] = call_mgr(['--api-set-retention', (string)(int)($_POST['count'] ?? 10)]); $_SESSION['flash'] = $rc === 0 ? ['ok', "Retention saved / Rétention enregistrée."] : ['err', $msg]; }
    elseif ($act === 'set_backup_dir') { [$rc, $msg] = call_mgr(['--api-set-backup-dir', $_POST['backup_dir'] ?? '']); $_SESSION['flash'] = $rc === 0 ? ['ok', "Backup path updated / Chemin de sauvegarde mis à jour."] : ['err', $msg]; }
    elseif ($act === 'set_admins') { [$rc, $msg] = call_mgr(['--api-set-admins', $_POST['admin_users'] ?? '']); $_SESSION['flash'] = $rc === 0 ? ['ok', "Admins updated / Administrateurs mis à jour."] : ['err', $msg]; }
    elseif ($act === 'set_schedule') {
        $days = !empty($_POST['sched_days']) && is_array($_POST['sched_days']) ? implode(',', $_POST['sched_days']) : '*';
        if (count($_POST['sched_days'] ?? []) === 7) $days = '*';
        [$rc, $msg] = call_mgr(['--api-set-schedule', $days, $_POST['sched_time'] ?? '02:30']);
        $_SESSION['flash'] = $rc === 0 ? ['ok', "Schedule saved / Planification enregistrée."] : ['err', $msg];
    }
    header('Location: /');
    exit;
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$init_share = $_GET['share'] ?? 'home';
$init_path = $_GET['path'] ?? '';
[$fRc, $fJson] = call_mgr(['--api-files-list', $cur_user, $init_share, $init_path]);
$fdata = json_decode($fJson, true) ?: [];
if ($fRc !== 0 && !$flash) $flash = ['err', $fJson];

$data = [];
if ($is_admin) {
    [$stRc, $rawJson] = call_mgr(['--api-status']);
    if ($stRc !== 0 && !$flash) $flash = ['err', $rawJson];
    $data = json_decode($rawJson, true) ?: [];
}

$week_days = ['Mon'=>'Lun / Mon', 'Tue'=>'Mar / Tue', 'Wed'=>'Mer / Wed', 'Thu'=>'Jeu / Thu', 'Fri'=>'Ven / Fri', 'Sat'=>'Sam / Sat', 'Sun'=>'Dim / Sun'];
$cur_days = ($data['schedule']['days'] ?? '*') === '*' ? array_keys($week_days) : explode(',', $data['schedule']['days']);
$disk_pct = (int)($data['disk']['used_pct'] ?? 0);
$bdisk_pct = (int)($data['backup_disk']['used_pct'] ?? 0);
$quota_presets = [0 => '∞', 5 => '5 GB', 10 => '10 GB', 25 => '25 GB', 50 => '50 GB', 100 => '100 GB', 250 => '250 GB', 500 => '500 GB'];
?>
<!DOCTYPE html>
<html lang="fr" data-theme="dark">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Samba Desktop — <?= htmlspecialchars($hostname) ?></title>
<script>
(function() {
  const savedTheme = localStorage.getItem('win_explorer_theme') || 'dark';
  document.documentElement.setAttribute('data-theme', savedTheme);
})();
</script>
<style>
:root, [data-theme="dark"] {
  --desktop-bg:radial-gradient(circle at 22% 25%, #1d4ed8 0%, #0f172a 46%, #050811 100%);
  --win-bg:#191919; --win-mica:#202020; --win-layer:#272727; --win-menu:#2b2b2b;
  --win-hover:rgba(255,255,255,0.06); --win-sel:rgba(96,205,255,0.18);
  --win-border:rgba(255,255,255,0.12); --win-text:#f3f3f3; --win-muted:#a0a0a0;
  --win-accent:#60cdff; --win-accent-hover:#4cc2ff; --win-accent-fg:#000000;
  --input-bg:rgba(255,255,255,0.04); --sec-btn:#383838; --sec-btn-hover:#484848;
  --ok:#6ccb5f; --warn:#fce100; --danger:#ff99a4; --danger-btn:#c42b1c;
  --shadow:0 22px 55px rgba(0,0,0,0.72);
}
[data-theme="mid"] {
  --desktop-bg:linear-gradient(135deg, #1e293b 0%, #334155 50%, #0f172a 100%);
  --win-bg:#2c323d; --win-mica:#242933; --win-layer:#343b48; --win-menu:#373f4d;
  --win-hover:rgba(255,255,255,0.08); --win-sel:rgba(125,211,252,0.22);
  --win-border:rgba(255,255,255,0.14); --win-text:#f1f5f9; --win-muted:#cbd5e1;
  --win-accent:#7dd3fc; --win-accent-hover:#38bdf8; --win-accent-fg:#082f49;
  --input-bg:rgba(15,23,42,0.28); --sec-btn:#424b5b; --sec-btn-hover:#525d70;
  --ok:#4ade80; --warn:#facc15; --danger:#fda4af; --danger-btn:#dc2626;
  --shadow:0 20px 50px rgba(0,0,0,0.5);
}
[data-theme="light"] {
  --desktop-bg:linear-gradient(135deg, #60a5fa 0%, #93c5fd 45%, #dbeafe 100%);
  --win-bg:#ffffff; --win-mica:#f3f4f6; --win-layer:#f9fafb; --win-menu:#ffffff;
  --win-hover:rgba(0,0,0,0.05); --win-sel:rgba(0,120,212,0.13);
  --win-border:rgba(0,0,0,0.12); --win-text:#111827; --win-muted:#4b5563;
  --win-accent:#0067c0; --win-accent-hover:#005a9e; --win-accent-fg:#ffffff;
  --input-bg:#ffffff; --sec-btn:#e5e7eb; --sec-btn-hover:#d1d5db;
  --ok:#16a34a; --warn:#ca8a04; --danger:#dc2626; --danger-btn:#dc2626;
  --shadow:0 18px 45px rgba(15,23,42,0.24);
}

* { box-sizing:border-box; font-family:'Segoe UI Variable','Segoe UI',system-ui,-apple-system,sans-serif; }
body {
  margin:0; width:100vw; height:100vh; overflow:hidden; position:relative;
  background:var(--desktop-bg); color:var(--win-text); line-height:1.4; user-select:none;
}

.desktop-area {
  position:absolute; inset:0 0 46px 0; padding:18px;
  display:flex; flex-direction:column; flex-wrap:wrap; align-content:flex-start; gap:14px;
  transition:outline .15s, background .15s;
}
.desktop-area.desktop-drop-active {
  outline:2px dashed #60cdff;
  outline-offset:-8px;
  background:rgba(96, 205, 255, 0.08);
}
.desktop-drop-banner {
  display:none; position:fixed; top:16px; left:50%; transform:translateX(-50%); z-index:96000;
  background:rgba(15, 23, 42, 0.92); border:1px solid #60cdff; color:#fff;
  padding:8px 18px; border-radius:20px; font-size:.86rem; font-weight:600;
  box-shadow:0 10px 25px rgba(0,0,0,0.5); pointer-events:none;
}
.desktop-area.desktop-drop-active .desktop-drop-banner { display:block; }

.desktop-icon {
  width:98px; padding:10px 6px; border-radius:8px; position:relative;
  display:flex; flex-direction:column; align-items:center; gap:6px;
  text-align:center; cursor:pointer; color:#ffffff;
  text-shadow:0 1px 4px rgba(0,0,0,0.85); transition:background .15s;
}
.desktop-icon:hover { background:rgba(255,255,255,0.16); }
.desktop-icon .d-ico { font-size:2.35rem; line-height:1; position:relative; }
.desktop-icon .d-shortcut-badge {
  position:absolute; bottom:-2px; left:-4px; font-size:.75rem;
  background:#0f172a; color:#60cdff; border:1px solid rgba(255,255,255,0.35);
  border-radius:4px; padding:0 3px; line-height:1.1; text-shadow:none;
}
.desktop-icon .d-lbl { font-size:.8rem; font-weight:500; line-height:1.2; word-break:break-word; }
.desktop-icon .d-del-btn {
  display:none; position:absolute; top:3px; right:3px; width:20px; height:20px;
  border-radius:50%; border:none; background:rgba(220,38,38,0.9); color:#fff;
  font-size:.75rem; font-weight:700; cursor:pointer; align-items:center; justify-content:center;
}
.desktop-icon:hover .d-del-btn { display:flex; }

.desktop-toast {
  position:fixed; top:14px; right:14px; z-index:95000; max-width:440px;
  padding:11px 16px; border-radius:8px; font-size:.86rem; font-weight:500;
  box-shadow:0 12px 32px rgba(0,0,0,0.45); backdrop-filter:blur(16px);
}
.desktop-toast.ok { background:rgba(20, 83, 45, 0.92); border:1px solid var(--ok); color:#fff; }
.desktop-toast.err { background:rgba(127, 29, 29, 0.92); border:1px solid #ef4444; color:#fff; }

.os-window {
  position:absolute; min-width:300px; min-height:260px;
  max-width:100vw; max-height:calc(100vh - 46px);
  background:var(--win-bg); border:1px solid var(--win-border);
  border-radius:10px; box-shadow:var(--shadow);
  display:flex; flex-direction:column; overflow:hidden; resize:both;
}
.os-window.no-resize { resize:none; }
.os-window.maximized {
  top:0 !important; left:0 !important;
  width:100vw !important; height:calc(100vh - 46px) !important;
  border-radius:0; resize:none;
}
.os-window.minimized { display:none !important; }
.os-window.focused { border-color:var(--win-accent); }

.os-win-header {
  height:40px; background:var(--win-mica); border-bottom:1px solid var(--win-border);
  display:flex; align-items:center; justify-content:space-between;
  padding-left:12px; cursor:grab; flex-shrink:0;
}
.os-win-header:active { cursor:grabbing; }
.os-win-title {
  display:flex; align-items:center; gap:8px; font-size:.86rem; font-weight:600;
  color:var(--win-text); pointer-events:none; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;
}
.os-win-controls { display:flex; height:100%; flex-shrink:0; }
.os-ctrl-btn {
  width:46px; height:100%; border:none; background:transparent; color:var(--win-muted);
  font-size:.9rem; cursor:pointer; display:flex; align-items:center; justify-content:center;
}
.os-ctrl-btn:hover { background:var(--win-hover); color:var(--win-text); }
.os-ctrl-btn.close:hover { background:#e81123; color:#ffffff; }

.os-win-body {
  flex:1; min-height:0; display:flex; flex-direction:column; overflow:hidden;
  background:var(--win-bg); color:var(--win-text);
}

.taskbar {
  position:fixed; bottom:0; left:0; width:100%; height:46px; z-index:99990;
  background:rgba(20, 24, 34, 0.88); backdrop-filter:blur(22px);
  border-top:1px solid rgba(255,255,255,0.14);
  display:flex; align-items:center; padding:0 12px; gap:8px;
}
.start-btn {
  display:inline-flex; align-items:center; gap:7px; padding:6px 13px;
  background:linear-gradient(135deg, #38bdf8, #0284c7); color:#ffffff;
  border:none; border-radius:6px; font-weight:600; font-size:.84rem; cursor:pointer;
}
.start-btn:hover { filter:brightness(1.08); }
.taskbar-apps { display:flex; align-items:center; gap:6px; flex:1; min-width:0; overflow-x:auto; }
.taskbar-app-btn {
  display:inline-flex; align-items:center; gap:7px; padding:5px 12px; max-width:210px;
  background:rgba(255,255,255,0.08); color:#f1f5f9;
  border:1px solid rgba(255,255,255,0.10); border-bottom:2px solid #60cdff;
  border-radius:6px; font-size:.81rem; cursor:pointer; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;
}
.taskbar-app-btn:hover { background:rgba(255,255,255,0.16); }
.taskbar-app-btn.is-focused { background:rgba(96,205,255,0.22); font-weight:600; }
.taskbar-app-btn.is-minimized { border-bottom-color:transparent; opacity:0.65; }

.taskbar-tray { display:flex; align-items:center; gap:6px; flex-shrink:0; }
.tray-pill {
  padding:4px 9px; border-radius:6px; background:rgba(255,255,255,0.08);
  border:1px solid rgba(255,255,255,0.12); color:#f1f5f9; font-size:.79rem;
}
.tray-pill.on { color:#6ccb5f; }
.tray-pill.off { color:#ff99a4; }
.tray-lang-btn {
  padding:4px 8px; border-radius:6px; background:rgba(255,255,255,0.1);
  border:1px solid rgba(255,255,255,0.18); color:#60cdff; font-size:.78rem; font-weight:700; cursor:pointer;
}
.tray-lang-btn:hover { background:rgba(255,255,255,0.2); }
.taskbar-clock { color:#f1f5f9; font-size:.77rem; text-align:right; line-height:1.2; padding:0 6px; }

.start-menu {
  display:none; position:fixed; bottom:54px; left:12px; width:345px; z-index:99995;
  background:var(--win-menu); border:1px solid var(--win-border);
  border-radius:12px; padding:14px; box-shadow:0 20px 50px rgba(0,0,0,0.65);
}
.start-menu.open { display:block; }
.start-menu-header {
  display:flex; align-items:center; justify-content:space-between;
  padding-bottom:10px; margin-bottom:10px; border-bottom:1px solid var(--win-border);
}
.start-app-item {
  display:flex; align-items:center; gap:10px; width:100%; padding:9px 10px;
  background:transparent; border:none; border-radius:7px; color:var(--win-text);
  font-size:.86rem; font-weight:500; text-align:left; cursor:pointer;
}
.start-app-item:hover { background:var(--win-hover); }

.exp-tabs-bar {
  display:flex; align-items:flex-end; gap:4px; background:var(--win-mica);
  padding:6px 10px 0; border-bottom:1px solid var(--win-border); flex-shrink:0; flex-wrap:wrap;
}
.exp-tabs-strip { display:flex; align-items:flex-end; gap:4px; flex-wrap:wrap; }
.win-tab {
  display:inline-flex; align-items:center; gap:8px; padding:6px 12px; max-width:210px;
  background:transparent; color:var(--win-muted); border:1px solid transparent; border-bottom:none;
  border-radius:7px 7px 0 0; font-size:.82rem; font-weight:600; cursor:pointer;
}
.win-tab:hover { background:var(--win-hover); color:var(--win-text); }
.win-tab.active { background:var(--win-layer); color:var(--win-text); border-color:var(--win-border); }
.win-tab-title { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.tab-close-btn {
  display:inline-flex; align-items:center; justify-content:center;
  width:17px; height:17px; border-radius:4px; font-size:.8rem; color:var(--win-muted);
  background:transparent; border:none; padding:0; cursor:pointer;
}
.tab-close-btn:hover { background:var(--win-hover); color:var(--win-text); }
.new-tab-btn {
  display:inline-flex; align-items:center; justify-content:center;
  width:28px; height:28px; margin-bottom:3px; border-radius:6px;
  background:transparent; border:1px solid transparent; color:var(--win-text);
  font-size:1.05rem; font-weight:600; cursor:pointer;
}
.new-tab-btn:hover { background:var(--win-hover); border-color:var(--win-border); }

.win-commandbar {
  display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:6px;
  background:var(--win-layer); padding:7px 12px; border-bottom:1px solid var(--win-border);
  flex-shrink:0;
}
.win-cmd-group { display:flex; align-items:center; gap:4px; flex-wrap:wrap; }
.cmd-btn {
  display:inline-flex; align-items:center; gap:5px; padding:5px 9px;
  background:transparent; color:var(--win-text); border:1px solid transparent;
  border-radius:6px; font-size:.81rem; font-weight:500; cursor:pointer; text-decoration:none;
}
.cmd-btn:hover:not(:disabled) { background:var(--win-hover); border-color:var(--win-border); }
.cmd-btn:disabled { opacity:0.35; cursor:not-allowed; }
.cmd-btn.primary { background:var(--win-accent); color:var(--win-accent-fg); font-weight:600; }
.cmd-btn.primary:hover { background:var(--win-accent-hover); }
.cmd-btn.paste-ready:not(:disabled) { border-color:var(--win-accent); background:var(--win-sel); color:var(--win-accent); }
.cmd-btn.danger-txt:hover:not(:disabled) { background:rgba(220,38,38,0.16); color:var(--danger); }
.cmd-sep { width:1px; height:18px; background:var(--win-border); margin:0 2px; }

.win-navbar {
  display:grid; grid-template-columns:auto 1fr 220px; align-items:center; gap:8px;
  background:var(--win-bg); padding:7px 12px; border-bottom:1px solid var(--win-border);
  flex-shrink:0;
}
.nav-arrows { display:flex; align-items:center; gap:4px; }
.address-box {
  display:flex; align-items:center; gap:5px; flex-wrap:wrap; min-height:32px;
  background:var(--input-bg); border:1px solid var(--win-border);
  border-radius:6px; padding:3px 9px; font-size:.83rem;
}
.address-box a {
  color:var(--win-text); text-decoration:none; padding:2px 5px; border-radius:4px; cursor:pointer;
}
.address-box a:hover { background:var(--win-hover); color:var(--win-accent); }
.search-box input {
  width:100%; background:var(--input-bg); border:1px solid var(--win-border);
  color:var(--win-text); padding:5px 9px; border-radius:6px; font-size:.82rem;
}
.search-box input:focus { outline:none; border-color:var(--win-accent); }

.win-body { display:grid; grid-template-columns:220px 1fr; flex:1; min-height:0; overflow:hidden; }
.win-sidebar {
  background:var(--win-mica); border-right:1px solid var(--win-border);
  padding:8px 6px; display:flex; flex-direction:column; justify-content:space-between;
  overflow-y:auto;
}
.side-title { font-size:.72rem; font-weight:600; color:var(--win-muted); padding:6px 10px 4px; text-transform:uppercase; letter-spacing:.04em; }
.side-item {
  display:flex; align-items:center; justify-content:space-between; gap:8px;
  padding:6px 10px; border-radius:6px; color:var(--win-text); text-decoration:none;
  font-size:.83rem; margin-bottom:2px; position:relative; cursor:pointer;
}
.side-item-left { display:flex; align-items:center; gap:8px; min-width:0; }
.side-item-left span:last-child { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.side-item:hover { background:var(--win-hover); }
.side-item.active { background:var(--win-sel); font-weight:600; }
.side-item.active::before {
  content:''; position:absolute; left:0; top:6px; bottom:6px; width:3px;
  background:var(--win-accent); border-radius:3px;
}
.unpin-btn {
  opacity:0; background:transparent; border:none; color:var(--win-muted);
  font-size:.9rem; cursor:pointer; padding:0 4px; border-radius:4px;
}
.side-item:hover .unpin-btn { opacity:1; }
.unpin-btn:hover { color:var(--danger); background:var(--win-hover); }

.side-quota {
  margin-top:12px; padding:10px; background:var(--input-bg);
  border:1px solid var(--win-border); border-radius:8px; font-size:.78rem; cursor:pointer;
}
.side-quota:hover { border-color:var(--win-accent); }

.internal-drop-target {
  outline:2px dashed var(--win-accent) !important;
  background:var(--win-sel) !important;
}

.win-main {
  position:relative; display:flex; flex-direction:column; background:var(--win-bg);
  overflow:hidden; user-select:none;
}
.files-scroll-area { flex:1; overflow-y:auto; position:relative; }
.lasso-box {
  display:none; position:fixed; z-index:99980; pointer-events:none;
  border:1px solid var(--win-accent); background:rgba(96, 205, 255, 0.22);
}
.drop-overlay {
  display:none; position:absolute; inset:10px; z-index:40;
  background:rgba(25, 45, 70, 0.90); border:2px dashed var(--win-accent);
  border-radius:10px; align-items:center; justify-content:center; flex-direction:column;
  text-align:center; pointer-events:none; color:#fff;
}
.win-main.drag-over .drop-overlay { display:flex; }

.win-table { width:100%; border-collapse:collapse; font-size:.84rem; table-layout:fixed; }
.win-table th {
  padding:7px 10px; text-align:left; font-weight:500; color:var(--win-muted);
  border-bottom:1px solid var(--win-border); border-right:1px solid var(--win-border);
  background:var(--win-bg); user-select:none; position:sticky; top:0; z-index:5;
}
.win-table th.sortable { cursor:pointer; }
.win-table th.sortable:hover { background:var(--win-hover); color:var(--win-text); }
.win-table th.sort-active { color:var(--win-accent); font-weight:600; }
.sort-arrow { font-size:.72rem; margin-left:4px; opacity:.85; }
.win-table td { padding:6px 10px; border-bottom:1px solid var(--win-border); vertical-align:middle; word-wrap:break-word; }
.file-row { cursor:pointer; user-select:none; }
.file-row:hover td { background:var(--win-hover); }
.file-row.selected td { background:var(--win-sel); }
.file-row.cut-ghost { opacity:0.48; }
.item-name-cell { display:flex; align-items:center; gap:8px; }
.item-name-cell a { color:var(--win-text); text-decoration:none; font-weight:500; cursor:pointer; }
.item-name-cell a:hover { color:var(--win-accent); text-decoration:underline; }

.win-grid { display:none; grid-template-columns:repeat(auto-fill, minmax(130px, 1fr)); gap:10px; padding:14px; }
.win-grid.active { display:grid; }
.grid-card {
  display:flex; flex-direction:column; align-items:center; text-align:center;
  padding:10px 6px; border-radius:8px; border:1px solid transparent; cursor:pointer; user-select:none;
}
.grid-card:hover { background:var(--win-hover); }
.grid-card.selected { background:var(--win-sel); border-color:var(--win-accent); }
.grid-card.cut-ghost { opacity:0.48; }
.grid-card .big-ico { font-size:2.2rem; margin-bottom:5px; }
.grid-card .grid-lbl { font-size:.8rem; word-break:break-word; line-height:1.25; }

.win-statusbar {
  display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;
  padding:5px 14px; background:var(--win-mica); border-top:1px solid var(--win-border);
  font-size:.76rem; color:var(--win-muted); flex-shrink:0;
}
.upload-progress {
  display:none; padding:8px 12px; background:var(--win-sel);
  border-bottom:1px solid var(--win-accent); font-size:.82rem; flex-shrink:0;
}

.calc-wrap {
  display:flex; flex-direction:column; height:100%; padding:12px; gap:10px; background:var(--win-mica);
}
.calc-display {
  background:var(--win-bg); border:1px solid var(--win-border); border-radius:8px;
  padding:10px 14px; text-align:right; display:flex; flex-direction:column; justify-content:space-between;
  min-height:84px;
}
.calc-expr {
  font-size:.82rem; color:var(--win-muted); min-height:18px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;
}
.calc-val {
  font-size:1.95rem; font-weight:700; color:var(--win-text); overflow:hidden; text-overflow:ellipsis; white-space:nowrap;
}
.calc-keys {
  display:grid; grid-template-columns:repeat(4, 1fr); gap:6px; flex:1;
}
.calc-btn {
  border:1px solid var(--win-border); border-radius:7px; font-size:1.05rem; font-weight:600;
  background:var(--win-layer); color:var(--win-text); cursor:pointer;
  display:flex; align-items:center; justify-content:center; transition:background .1s;
}
.calc-btn:hover { background:var(--win-hover); }
.calc-btn.op { background:var(--sec-btn); color:var(--win-accent); }
.calc-btn.op:hover { background:var(--sec-btn-hover); }
.calc-btn.eq { background:var(--win-accent); color:var(--win-accent-fg); border-color:var(--win-accent); }
.calc-btn.eq:hover { background:var(--win-accent-hover); }
.calc-btn.clr { color:var(--danger); }

.ctx-menu {
  display:none; position:fixed; z-index:99998; min-width:245px;
  background:var(--win-menu); border:1px solid var(--win-border);
  border-radius:8px; padding:5px; box-shadow:0 12px 32px rgba(0,0,0,0.5);
}
.ctx-item {
  display:flex; align-items:center; justify-content:space-between; gap:12px; width:100%;
  background:transparent; border:none; color:var(--win-text); padding:7px 12px;
  border-radius:5px; font-size:.83rem; text-align:left; cursor:pointer;
}
.ctx-item:hover { background:var(--win-hover); }
.ctx-item.danger { color:var(--danger); }
.ctx-sep { height:1px; background:var(--win-border); margin:4px 0; }

.win-modal-bg {
  display:none; position:fixed; inset:0; z-index:99996;
  background:rgba(0,0,0,0.55); align-items:center; justify-content:center; padding:16px;
}
.win-modal-bg.open { display:flex; }
.win-modal {
  width:100%; max-width:410px; background:var(--win-menu); border:1px solid var(--win-border);
  border-radius:10px; padding:20px; box-shadow:0 20px 50px rgba(0,0,0,0.55);
}
.win-modal h3 { margin:0 0 12px; font-size:1.05rem; color:var(--win-text); }

.admin-pad { padding:18px; overflow-y:auto; flex:1; user-select:text; }
.settings-grid { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
@media (max-width:720px) { .settings-grid { grid-template-columns:1fr; } }
.settings-section {
  background:var(--win-layer); border:1px solid var(--win-border);
  border-radius:10px; padding:15px;
}
.settings-section h4 { margin:0 0 10px; font-size:.94rem; color:var(--win-text); display:flex; align-items:center; gap:6px; }
.theme-cards { display:grid; grid-template-columns:repeat(3, 1fr); gap:8px; }
.theme-card-btn {
  display:flex; flex-direction:column; align-items:center; gap:6px; padding:10px 6px;
  border-radius:8px; border:2px solid var(--win-border); background:var(--win-bg);
  color:var(--win-text); font-size:.82rem; font-weight:600; cursor:pointer;
}
.theme-card-btn:hover { border-color:var(--win-accent); }
.theme-card-btn.active { border-color:var(--win-accent); background:var(--win-sel); color:var(--win-accent); }
.theme-swatch { width:34px; height:20px; border-radius:4px; border:1px solid rgba(128,128,128,0.4); }
.quota-detail-row {
  padding:10px; border-radius:8px; background:var(--win-bg);
  border:1px solid var(--win-border); margin-bottom:8px; font-size:.82rem;
}

.kpi-grid { display:grid; grid-template-columns:repeat(4, 1fr); gap:12px; margin-bottom:16px; }
.kpi { background:var(--win-layer); border:1px solid var(--win-border); border-radius:8px; padding:12px 14px; }
.kpi span { font-size:.74rem; color:var(--win-muted); text-transform:uppercase; }
.kpi strong { display:block; font-size:1.18rem; margin-top:4px; }
.two-col { display:grid; grid-template-columns:1fr 1fr; gap:16px; align-items:start; }
@media (max-width:1050px) { .two-col, .kpi-grid { grid-template-columns:1fr; } }

.card { background:var(--win-layer); border:1px solid var(--win-border); border-radius:10px; padding:16px; margin-bottom:16px; }
.card-header { display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid var(--win-border); padding-bottom:9px; margin-bottom:12px; }
.card-header h2 { margin:0; font-size:1.02rem; color:var(--win-accent); }

.add-bar { display:grid; grid-template-columns:1fr 1fr 95px auto; gap:8px; background:var(--win-mica); padding:9px; border-radius:8px; border:1px solid var(--win-border); margin-bottom:12px; }
.add-bar.group-bar { grid-template-columns:1fr 105px auto; }

.bar { width:100%; height:6px; background:rgba(128,128,128,0.25); border-radius:4px; overflow:hidden; margin-top:5px; }
.bar > div { height:100%; background:var(--ok); }
.bar.warn > div { background:var(--warn); }
.bar.crit > div { background:#ef4444; }

.act-stack { display:flex; flex-direction:column; gap:6px; }
.act-row { display:flex; gap:6px; align-items:center; flex-wrap:wrap; }
.drawer { display:none; margin-top:8px; padding:10px; background:var(--win-mica); border:1px solid var(--win-border); border-radius:8px; }
.drawer.open { display:block; }
.drawer.danger-box { border-color:rgba(239,68,68,.55); background:rgba(220,38,38,.12); }
.preset-grid { display:flex; flex-wrap:wrap; gap:4px; margin-bottom:8px; }
.preset-btn { background:var(--win-bg); color:var(--win-text); border:1px solid var(--win-border); padding:3px 7px; border-radius:5px; font-size:.76rem; cursor:pointer; }
.preset-btn:hover { border-color:var(--win-accent); color:var(--win-accent); }

.member-chip-list, .restore-list { display:flex; flex-wrap:wrap; gap:6px; }
.member-chip { display:inline-flex; align-items:center; gap:6px; padding:4px 9px; border-radius:6px; font-size:.82rem; font-weight:600; border:1px solid var(--win-border); background:var(--win-bg); color:var(--win-muted); cursor:pointer; }
.member-chip.in-group { border-color:var(--ok); color:var(--win-text); background:rgba(108,203,95,.14); }
.restore-item-btn { background:var(--win-bg); color:var(--win-text); border:1px solid var(--win-border); padding:5px 10px; border-radius:6px; font-size:.82rem; font-weight:600; cursor:pointer; }
.restore-item-btn:hover { border-color:var(--win-accent); color:var(--win-accent); }

input[type="text"], input[type="password"], input[type="number"], input[type="time"], select {
  background:var(--input-bg); border:1px solid var(--win-border); color:var(--win-text);
  padding:7px 10px; border-radius:6px; font-size:.84rem; width:100%;
}
input[type="checkbox"] { width:auto; }
.w-num { width:84px; }
.w-pass { width:145px; }

button.btn-win, a.btn-win {
  background:var(--win-accent); color:var(--win-accent-fg); border:none; padding:6px 12px;
  border-radius:6px; font-weight:600; cursor:pointer; font-size:.82rem;
  text-decoration:none; display:inline-flex; align-items:center; justify-content:center; white-space:nowrap;
}
button.btn-win:hover, a.btn-win:hover { background:var(--win-accent-hover); }
button.btn-win.danger { background:var(--danger-btn); color:#fff; }
button.btn-win.sec, a.btn-win.sec { background:var(--sec-btn); color:var(--win-text); }
button.btn-win.sec:hover, a.btn-win.sec:hover { background:var(--sec-btn-hover); }
button.active-toggle { outline:2px solid var(--win-accent); }

.tag { display:inline-flex; align-items:center; gap:4px; background:var(--win-bg); border:1px solid var(--win-border); padding:3px 8px; border-radius:6px; font-size:.8rem; margin:2px; }
.tag.plan { border-color:var(--win-accent); color:var(--win-accent); }
.tip-badge { position:relative; display:inline-flex; align-items:center; gap:5px; background:var(--win-bg); border:1px solid var(--win-border); padding:4px 10px; border-radius:6px; font-size:.82rem; font-weight:600; cursor:help; margin:2px; }
.tip-badge .tip-box { visibility:hidden; opacity:0; position:absolute; bottom:125%; left:50%; transform:translateX(-50%); background:#111; color:#fff; border:1px solid var(--win-accent); padding:8px 12px; border-radius:8px; font-size:.8rem; font-weight:400; white-space:nowrap; z-index:50; transition:opacity .15s; pointer-events:none; }
.tip-badge:hover .tip-box { visibility:visible; opacity:1; }

.day-grid { display:grid; grid-template-columns:repeat(7, 1fr); gap:6px; margin:10px 0; }
.day-chk { display:flex; align-items:center; justify-content:center; gap:4px; background:var(--win-bg); border:1px solid var(--win-border); padding:6px; border-radius:6px; font-size:.8rem; cursor:pointer; }

.admin-tabs-bar {
  display:flex; align-items:center; gap:6px; padding:8px 14px;
  background:var(--win-mica); border-bottom:1px solid var(--win-border);
  flex-shrink:0; flex-wrap:wrap;
}
.admin-tab-btn {
  display:inline-flex; align-items:center; gap:6px; padding:7px 14px;
  background:transparent; color:var(--win-muted); border:1px solid transparent;
  border-radius:7px; font-size:.84rem; font-weight:600; cursor:pointer;
}
.admin-tab-btn:hover { background:var(--win-hover); color:var(--win-text); }
.admin-tab-btn.active {
  background:var(--win-sel); color:var(--win-accent); border-color:var(--win-accent);
}
.admin-busy-bar {
  display:none; padding:6px 14px; background:var(--win-sel);
  border-bottom:1px solid var(--win-accent); font-size:.82rem; color:var(--win-accent);
  font-weight:600; flex-shrink:0;
}

.np-wrap { display:flex; flex-direction:column; height:100%; background:var(--win-bg); }
.np-toolbar {
  display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:4px;
  padding:5px 8px; background:var(--win-layer); border-bottom:1px solid var(--win-border); flex-shrink:0;
}
.np-subbar {
  display:flex; align-items:center; gap:5px; flex-wrap:wrap;
  padding:4px 8px; background:var(--win-mica); border-bottom:1px solid var(--win-border); flex-shrink:0;
  font-size:.78rem;
}
.np-findbar {
  display:none; align-items:center; gap:6px; flex-wrap:wrap;
  padding:6px 10px; background:var(--win-mica); border-bottom:1px solid var(--win-border); flex-shrink:0;
}
.np-findbar.open { display:flex; }
.np-findbar input[type="text"] { width:165px; padding:4px 8px; font-size:.82rem; }
.np-match-cnt { font-size:.78rem; color:var(--win-muted); min-width:56px; text-align:center; }
.np-body-split { flex:1; min-height:0; display:flex; overflow:hidden; position:relative; }
.np-gutter {
  width:46px; padding:12px 6px 12px 4px; text-align:right; overflow:hidden; flex-shrink:0;
  background:var(--win-mica); color:var(--win-muted); border-right:1px solid var(--win-border);
  font-family:'Cascadia Code','Fira Code','Consolas',monospace; font-size:14px; line-height:1.5;
  user-select:none; white-space:pre;
}
.np-gutter.hidden { display:none; }
.np-editor {
  flex:1; width:100%; border:none; outline:none; resize:none; padding:12px 14px;
  background:var(--win-bg); color:var(--win-text);
  font-family:'Cascadia Code','Fira Code','Consolas',monospace; font-size:14px; line-height:1.5;
  white-space:pre-wrap; overflow:auto; tab-size:4; user-select:text;
}
.np-editor.nowrap { white-space:pre; }
.np-editor.sans { font-family:'Segoe UI Variable','Segoe UI',system-ui,sans-serif; }
.np-editor.serif { font-family:Georgia,'Times New Roman',serif; }
.np-statusbar {
  display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;
  padding:4px 12px; background:var(--win-mica); border-top:1px solid var(--win-border);
  font-size:.76rem; color:var(--win-muted); flex-shrink:0;
}
.np-open-list { max-height:280px; overflow-y:auto; border:1px solid var(--win-border); border-radius:6px; background:var(--win-bg); margin:8px 0; }
.np-open-row { display:flex; align-items:center; justify-content:space-between; padding:6px 10px; border-bottom:1px solid var(--win-border); cursor:pointer; font-size:.83rem; }
.np-open-row:hover { background:var(--win-hover); }
.wg-qr-box {
  background:#ffffff; padding:12px; border-radius:10px; display:inline-flex;
  align-items:center; justify-content:center; margin:8px auto;
}
.wg-qr-box svg { width:210px; height:210px; display:block; }
.wg-conf-pre {
  background:var(--win-bg); border:1px solid var(--win-border); border-radius:6px;
  padding:10px; font-family:Consolas,monospace; font-size:.78rem; color:var(--win-text);
  white-space:pre-wrap; word-break:break-all; max-height:190px; overflow-y:auto; user-select:text; text-align:left;
}
</style>
</head>
<body>

<?php if ($flash): ?>
  <div id="desktop-flash" class="desktop-toast <?= $flash[0] ?>"><?= htmlspecialchars($flash[1]) ?></div>
<?php endif; ?>
<div id="ajax-flash" class="desktop-toast err" style="display:none"></div>

<div id="desktop-area" class="desktop-area">
  <div class="desktop-drop-banner" data-i18n="desk_drop_hint">🔗 Relâcher sur le Bureau pour créer un raccourci</div>

  <div class="desktop-icon" onclick="openExplorerWindow('home', '', null)">
    <span class="d-ico">📁</span>
    <span class="d-lbl" data-i18n="desk_explorer">Explorateur</span>
  </div>

  <div class="desktop-icon" onclick="openExplorerWindow('public', '', 'Public')">
    <span class="d-ico">🌐</span>
    <span class="d-lbl">Public</span>
  </div>

  <div class="desktop-icon" onclick="openNotepadWindow()">
    <span class="d-ico">📝</span>
    <span class="d-lbl" data-i18n="desk_notepad">Bloc-notes</span>
  </div>

  <div class="desktop-icon" onclick="openCalculatorWindow()">
    <span class="d-ico">🧮</span>
    <span class="d-lbl" data-i18n="desk_calc">Calculatrice</span>
  </div>

  <div class="desktop-icon" onclick="openSettingsWindow()">
    <span class="d-ico">⚙️</span>
    <span class="d-lbl" data-i18n="desk_settings">Paramètres</span>
  </div>

  <?php if ($is_admin): ?>
  <div class="desktop-icon" onclick="openAdminWindow('users')">
    <span class="d-ico">🛡️</span>
    <span class="d-lbl" data-i18n="desk_admin">Administration</span>
  </div>
  <?php endif; ?>

  <div id="desktop-shortcuts-container" style="display:contents"></div>
</div>

<input id="picker-files" type="file" multiple style="display:none" onchange="handlePickerFiles(this.files)">
<input id="picker-folder" type="file" webkitdirectory directory multiple style="display:none" onchange="handlePickerFiles(this.files)">
<div id="lasso-box" class="lasso-box"></div>

<div id="start-menu" class="start-menu">
  <div class="start-menu-header">
    <div>
      <strong>👤 <?= htmlspecialchars($cur_user) ?></strong><br>
      <small style="color:var(--win-muted)">\\<?= htmlspecialchars($hostname) ?> (<?= htmlspecialchars($ip_addr) ?>)</small><br><small style="color:var(--win-accent)">Samba Manager v<?= htmlspecialchars($app_version) ?></small>
    </div>
    <a class="btn-win danger" href="?logout=1" data-i18n="logout">Déconnexion</a>
  </div>
  <button type="button" class="start-app-item" onclick="toggleStartMenu(false); openExplorerWindow('home', '', null)">📁 <span data-i18n="sm_new_exp">Nouvelle fenêtre Explorateur</span></button>
  <button type="button" class="start-app-item" onclick="toggleStartMenu(false); openExplorerWindow('public', '', 'Public')">🌐 <span data-i18n="sm_public">Partage Public</span></button>
  <button type="button" class="start-app-item" onclick="toggleStartMenu(false); openNotepadWindow()">📝 <span data-i18n="desk_notepad">Bloc-notes</span></button>
  <button type="button" class="start-app-item" onclick="toggleStartMenu(false); openCalculatorWindow()">🧮 <span data-i18n="desk_calc">Calculatrice</span></button>
  <button type="button" class="start-app-item" onclick="toggleStartMenu(false); openSettingsWindow()">⚙️ <span data-i18n="sm_settings">Paramètres, Langue &amp; Quotas</span></button>
  <?php if ($is_admin): ?>
    <div class="ctx-sep"></div>
    <button type="button" class="start-app-item" onclick="toggleStartMenu(false); openAdminWindow('users')">🛡️ <span data-i18n="desk_admin">Administration</span></button>
  <?php endif; ?>
</div>

<div class="taskbar">
  <button type="button" class="start-btn" onclick="toggleStartMenu()">⊞ <span data-i18n="start">Démarrer</span></button>
  <button type="button" class="taskbar-app-btn" style="border-bottom-color:transparent" onclick="openExplorerWindow('home', '', null)">+ 📁 <span data-i18n="tb_win">Fenêtre</span></button>
  <div id="taskbar-apps" class="taskbar-apps"></div>
  <div class="taskbar-tray">
    <?php if ($is_admin): ?>
      <span class="tray-pill <?= !empty($data['services']['smbd']) ? 'on' : 'off' ?>">SMB : <?= !empty($data['services']['smbd']) ? 'OK' : 'OFF' ?></span>
      <span class="tray-pill <?= !empty($data['services']['wg']) ? 'on' : 'off' ?>" style="cursor:pointer" onclick="openAdminWindow('vpn')">VPN : <?= !empty($data['services']['wg']) ? 'OK' : 'OFF' ?></span>
    <?php endif; ?>
    <button type="button" id="tray-lang-toggle" class="tray-lang-btn" onclick="toggleLanguage()" title="Switch language / Changer de langue">FR</button>
    <span class="tray-pill" style="cursor:pointer" onclick="openSettingsWindow()">👤 <?= htmlspecialchars($cur_user) ?></span>
    <a class="btn-win danger" style="padding:4px 9px;font-size:.78rem" href="?logout=1" data-i18n="quit">Quitter</a>
    <div id="taskbar-clock" class="taskbar-clock"></div>
  </div>
</div>

<template id="tpl-explorer-body">
  <div class="exp-tabs-bar">
    <div class="exp-tabs-strip"></div>
    <button type="button" class="new-tab-btn" title="+">+</button>
  </div>

  <div class="win-commandbar">
    <div class="win-cmd-group">
      <button type="button" class="cmd-btn primary act-mkdir">➕ <span data-i18n="cmd_new_folder">Nouveau dossier</span></button>
      <div class="cmd-sep"></div>
      <button type="button" class="cmd-btn act-up-files">📄 <span data-i18n="cmd_up_files">Importer fichiers</span></button>
      <button type="button" class="cmd-btn act-up-folder">📂 <span data-i18n="cmd_up_folder">Importer dossier</span></button>
      <div class="cmd-sep"></div>
      <button type="button" class="cmd-btn act-cut" disabled>✂️ <span data-i18n="cmd_cut">Couper</span></button>
      <button type="button" class="cmd-btn act-copy" disabled>📋 <span data-i18n="cmd_copy">Copier</span></button>
      <button type="button" class="cmd-btn act-paste" disabled>📥 <span data-i18n="cmd_paste">Coller</span></button>
      <div class="cmd-sep"></div>
      <button type="button" class="cmd-btn act-rename" disabled>✏️ <span data-i18n="cmd_rename">Renommer</span></button>
      <button type="button" class="cmd-btn act-pin" disabled>📌 Quick Access</button>
      <button type="button" class="cmd-btn act-download" disabled>⬇️ <span data-i18n="cmd_dl">Télécharger</span></button>
      <button type="button" class="cmd-btn danger-txt act-delete" disabled>🗑️ <span data-i18n="cmd_del">Supprimer</span></button>
    </div>
    <div class="win-cmd-group">
      <button type="button" class="cmd-btn act-sel-all">☑️ <span data-i18n="cmd_all">Tout</span></button>
      <button type="button" class="cmd-btn act-view-list">☰ <span data-i18n="cmd_details">Détails</span></button>
      <button type="button" class="cmd-btn act-view-grid">⊞ <span data-i18n="cmd_icons">Icônes</span></button>
      <button type="button" class="cmd-btn act-reload">🔄</button>
    </div>
  </div>

  <div class="upload-progress">
    <strong class="upload-status-text">...</strong>
    <div class="bar"><div class="upload-bar-fill" style="width:0%"></div></div>
  </div>

  <div class="win-navbar">
    <div class="nav-arrows">
      <button type="button" class="cmd-btn act-nav-up" disabled>⬆️</button>
    </div>
    <div class="address-box"></div>
    <div class="search-box">
      <input type="text" class="filter-input" data-i18n-ph="filter_ph" placeholder="🔍 Filtrer dans ce dossier...">
    </div>
  </div>

  <div class="win-body">
    <aside class="win-sidebar">
      <div>
        <div class="side-title" data-i18n="side_shares">Partages réseau</div>
        <div class="shares-sidebar-list"></div>

        <div class="quick-access-section" style="display:none;margin-top:10px">
          <div class="side-title">📌 <span data-i18n="side_qa">Accès rapide</span></div>
          <div class="quick-access-list"></div>
        </div>
      </div>

      <div class="side-quota" onclick="openSettingsWindow()">
        <div style="display:flex;justify-content:space-between;align-items:center;color:var(--win-muted);margin-bottom:4px">
          <span data-i18n="side_quota">Mon espace personnel</span>
          <span>⚙️</span>
        </div>
        <strong class="sidebar-quota-text">...</strong>
        <div class="bar sidebar-quota-bar" style="display:none"><div class="sidebar-quota-fill" style="width:0%"></div></div>
      </div>
    </aside>

    <main class="win-main explorer-dropzone">
      <div class="drop-overlay">
        <div style="font-size:2.4rem;margin-bottom:8px">📥</div>
        <strong style="font-size:1.05rem;color:#60cdff" data-i18n="drop_title">Déposez vos fichiers ou dossiers ici</strong>
        <span class="drop-target-label" style="font-size:.84rem;color:#e2e8f0;margin-top:4px"></span>
      </div>

      <div class="files-scroll-area">
        <div class="view-list">
          <table class="win-table">
            <colgroup>
              <col style="width:4%">
              <col style="width:36%">
              <col style="width:14%">
              <col style="width:18%">
              <col style="width:15%">
              <col style="width:13%">
            </colgroup>
            <thead>
              <tr>
                <th style="text-align:center"><input type="checkbox" class="chk-select-all"></th>
                <th class="sortable" data-sort="name"><span data-i18n="col_name">Nom</span> <span class="sort-arrow sort-ind-name"></span></th>
                <th class="sortable" data-sort="owner"><span data-i18n="col_owner">Propriétaire</span> <span class="sort-arrow sort-ind-owner"></span></th>
                <th class="sortable" data-sort="mtime"><span data-i18n="col_mtime">Modifié le</span> <span class="sort-arrow sort-ind-mtime"></span></th>
                <th class="sortable" data-sort="type"><span data-i18n="col_type">Type</span> <span class="sort-arrow sort-ind-type"></span></th>
                <th class="sortable" data-sort="size"><span data-i18n="col_size">Taille</span> <span class="sort-arrow sort-ind-size"></span></th>
              </tr>
            </thead>
            <tbody class="explorer-tbody"></tbody>
          </table>
        </div>

        <div class="view-grid win-grid"></div>
      </div>

      <div class="win-statusbar">
        <span class="status-count">0</span>
        <span class="clipboard-status"></span>
      </div>
    </main>
  </div>
</template>

<template id="tpl-calculator-body">
  <div class="calc-wrap">
    <div class="calc-display">
      <div class="calc-expr"></div>
      <div class="calc-val">0</div>
    </div>
    <div class="calc-keys">
      <button type="button" class="calc-btn op" data-k="pct">%</button>
      <button type="button" class="calc-btn clr" data-k="ce">CE</button>
      <button type="button" class="calc-btn clr" data-k="c">C</button>
      <button type="button" class="calc-btn op" data-k="bs">⌫</button>

      <button type="button" class="calc-btn op" data-k="inv">1/x</button>
      <button type="button" class="calc-btn op" data-k="sqr">x²</button>
      <button type="button" class="calc-btn op" data-k="sqrt">√x</button>
      <button type="button" class="calc-btn op" data-k="/">÷</button>

      <button type="button" class="calc-btn" data-k="7">7</button>
      <button type="button" class="calc-btn" data-k="8">8</button>
      <button type="button" class="calc-btn" data-k="9">9</button>
      <button type="button" class="calc-btn op" data-k="*">×</button>

      <button type="button" class="calc-btn" data-k="4">4</button>
      <button type="button" class="calc-btn" data-k="5">5</button>
      <button type="button" class="calc-btn" data-k="6">6</button>
      <button type="button" class="calc-btn op" data-k="-">−</button>

      <button type="button" class="calc-btn" data-k="1">1</button>
      <button type="button" class="calc-btn" data-k="2">2</button>
      <button type="button" class="calc-btn" data-k="3">3</button>
      <button type="button" class="calc-btn op" data-k="+">+</button>

      <button type="button" class="calc-btn op" data-k="neg">±</button>
      <button type="button" class="calc-btn" data-k="0">0</button>
      <button type="button" class="calc-btn" data-k=".">,</button>
      <button type="button" class="calc-btn eq" data-k="=">=</button>
    </div>
  </div>
</template>

<template id="tpl-settings-body">
  <div class="admin-pad">
    <div class="settings-grid">
      <div class="settings-section">
        <h4>🌐 <span data-i18n="set_lang_title">Langue de l'interface / Language</span></h4>
        <div class="theme-cards" style="grid-template-columns:1fr 1fr; margin-bottom:14px">
          <button type="button" class="theme-card-btn" data-set-lang="fr" onclick="setUILanguage('fr')">
            <span>🇫🇷 Français</span>
          </button>
          <button type="button" class="theme-card-btn" data-set-lang="en" onclick="setUILanguage('en')">
            <span>🇬🇧 English</span>
          </button>
        </div>

        <h4>🎨 <span data-i18n="set_theme_title">Thème d'affichage</span></h4>
        <div class="theme-cards">
          <button type="button" class="theme-card-btn" data-set-theme="light" onclick="setExplorerTheme('light')">
            <div class="theme-swatch" style="background:#ffffff"></div>
            <span data-i18n="theme_light">☀️ Clair</span>
          </button>
          <button type="button" class="theme-card-btn" data-set-theme="mid" onclick="setExplorerTheme('mid')">
            <div class="theme-swatch" style="background:#2c323d"></div>
            <span data-i18n="theme_mid">🌗 Gris</span>
          </button>
          <button type="button" class="theme-card-btn" data-set-theme="dark" onclick="setExplorerTheme('dark')">
            <div class="theme-swatch" style="background:#191919"></div>
            <span data-i18n="theme_dark">🌙 Sombre</span>
          </button>
        </div>

        <h4 style="margin-top:14px">🪟 <span data-i18n="set_win_title">Fenêtres</span></h4>
        <div class="preset-grid">
          <button type="button" class="preset-btn" onclick="tileOpenWindows()" data-i18n="btn_tile">Mosaïque automatique</button>
          <button type="button" class="preset-btn" onclick="openExplorerWindow('home', '', null)" data-i18n="btn_new_exp">+ Nouvelle fenêtre Explorateur</button>
        </div>
      </div>

      <div class="settings-section">
        <h4>🔑 <span data-i18n="set_pass_title">Changer mon mot de passe Samba</span></h4>
        <form onsubmit="submitOwnPasswordChange(event, this)" class="act-stack">
          <div>
            <small style="color:var(--win-muted)" data-i18n="lbl_old_pass">Mot de passe actuel</small>
            <input type="password" class="inp-own-old-pass" required autocomplete="current-password">
          </div>
          <div>
            <small style="color:var(--win-muted)" data-i18n="lbl_new_pass">Nouveau mot de passe</small>
            <input type="password" class="inp-own-new-pass" required minlength="4" autocomplete="new-password">
          </div>
          <div>
            <small style="color:var(--win-muted)" data-i18n="lbl_cnf_pass">Confirmer le nouveau mot de passe</small>
            <input type="password" class="inp-own-cnf-pass" required minlength="4" autocomplete="new-password">
          </div>
          <div class="own-pass-msg" style="font-size:.82rem;display:none"></div>
          <div style="margin-top:4px">
            <button type="submit" class="btn-win" data-i18n="btn_upd_pass">Mettre à jour le mot de passe</button>
          </div>
        </form>
      </div>
    </div>

    <div class="settings-section" style="margin-top:14px">
      <h4>🔒 <span data-i18n="set_wg_title">Mon VPN WireGuard (Accès distant sécurisé)</span></h4>
      <div class="settings-wg-box"><small style="color:var(--win-muted)">...</small></div>
    </div>

    <div class="settings-section" style="margin-top:14px">
      <h4>📊 <span data-i18n="set_quota_title">Détail de mes quotas &amp; espaces réseau</span></h4>
      <div class="settings-quota-details"></div>
    </div>
  </div>
</template>

<template id="tpl-notepad-body">
  <div class="np-wrap">
    <div class="np-toolbar">
      <div class="win-cmd-group">
        <button type="button" class="cmd-btn np-new" title="New (Ctrl+Alt+N)">📄 <span data-i18n="np_new">Nouveau</span></button>
        <button type="button" class="cmd-btn np-open" title="Open from Server">📂 <span data-i18n="np_open">Ouvrir</span></button>
        <button type="button" class="cmd-btn primary np-save" title="Save (Ctrl+S)">💾 <span data-i18n="np_save">Enregistrer</span></button>
        <button type="button" class="cmd-btn np-saveas" title="Save As">📁 <span data-i18n="np_saveas">Sous...</span></button>
        <div class="cmd-sep"></div>
        <button type="button" class="cmd-btn np-undo" title="Undo">↩️</button>
        <button type="button" class="cmd-btn np-redo" title="Redo">↪️</button>
        <div class="cmd-sep"></div>
        <button type="button" class="cmd-btn np-find-toggle" title="Find & Replace (Ctrl+F)">🔍 <span data-i18n="np_find">Rechercher</span></button>
        <button type="button" class="cmd-btn np-goto" title="Go to line (Ctrl+G)">⤵️ <span data-i18n="np_goto">Ligne</span></button>
      </div>
      <div class="win-cmd-group">
        <button type="button" class="cmd-btn np-print" title="Print">🖨️</button>
        <button type="button" class="cmd-btn np-dl-local" title="Download">⬇️</button>
      </div>
    </div>
    <div class="np-subbar">
      <button type="button" class="preset-btn np-nums-toggle active-toggle" title="Line numbers">#</button>
      <button type="button" class="preset-btn np-wrap-toggle active-toggle" title="Word Wrap">↩ Wrap</button>
      <select class="np-font-sel" style="width:auto;padding:2px 6px;font-size:.78rem">
        <option value="mono">Monospace</option>
        <option value="sans">Sans-serif</option>
        <option value="serif">Serif</option>
      </select>
      <button type="button" class="preset-btn np-font-dec">A-</button>
      <button type="button" class="preset-btn np-font-inc">A+</button>
      <div class="cmd-sep"></div>
      <button type="button" class="preset-btn np-date" title="F5">🕒 Date</button>
      <button type="button" class="preset-btn np-upper" title="UPPERCASE">AA</button>
      <button type="button" class="preset-btn np-lower" title="lowercase">aa</button>
      <button type="button" class="preset-btn np-sort" title="Sort lines">↕ A-Z</button>
      <button type="button" class="preset-btn np-trim" title="Trim spaces">✂ Trim</button>
      <button type="button" class="preset-btn np-dup" title="Duplicate line (Ctrl+D)">⧉ Dup</button>
    </div>
    <div class="np-findbar">
      <input type="text" class="np-find-inp" data-i18n-ph="np_find_ph" placeholder="Rechercher...">
      <input type="text" class="np-repl-inp" data-i18n-ph="np_repl_ph" placeholder="Remplacer par...">
      <label style="font-size:.78rem;display:flex;align-items:center;gap:3px;cursor:pointer"><input type="checkbox" class="np-find-case"> Aa</label>
      <label style="font-size:.78rem;display:flex;align-items:center;gap:3px;cursor:pointer"><input type="checkbox" class="np-find-regex"> .*</label>
      <span class="np-match-cnt"></span>
      <button type="button" class="btn-win sec np-find-prev" title="Previous">◀</button>
      <button type="button" class="btn-win sec np-find-next" title="Next">▶</button>
      <button type="button" class="btn-win sec np-repl-one" data-i18n="np_replace">Remplacer</button>
      <button type="button" class="btn-win sec np-repl-all" data-i18n="np_replace_all">Tout</button>
      <button type="button" class="cmd-btn np-find-close">✕</button>
    </div>
    <div class="np-body-split">
      <div class="np-gutter">1</div>
      <textarea class="np-editor" spellcheck="false"></textarea>
    </div>
    <div class="np-statusbar">
      <span class="np-path-lbl">Sans titre</span>
      <span class="np-stats-lbl">Ln 1, Col 1 | 0 mots | 0 car. | UTF-8</span>
    </div>
  </div>
</template>

<?php if ($is_admin): ?>
<template id="tpl-admin-hub">
  <div class="admin-tabs-bar">
    <button type="button" class="admin-tab-btn" data-atab="users">👤 <span data-i18n="tab_users">Users</span></button>
    <button type="button" class="admin-tab-btn" data-atab="groups">👥 <span data-i18n="tab_groups">Groups</span></button>
    <button type="button" class="admin-tab-btn" data-atab="backups">💾 <span data-i18n="tab_backups">Backups</span></button>
    <button type="button" class="admin-tab-btn" data-atab="schedule">🗓️ <span data-i18n="tab_schedule">Schedule</span></button>
    <button type="button" class="admin-tab-btn" data-atab="disk">💿 <span data-i18n="tab_disk">Disk</span></button>
    <button type="button" class="admin-tab-btn" data-atab="vpn">🔒 <span data-i18n="tab_vpn">VPN</span></button>
    <button type="button" class="admin-tab-btn" data-atab="monitoring">📊 <span data-i18n="tab_monitoring">Monitoring</span></button>
    <div style="margin-left:auto;display:flex;align-items:center;gap:6px">
      <span class="tag admin-ver-badge" style="margin:0">v<?= htmlspecialchars($app_version) ?></span>
      <button type="button" class="cmd-btn admin-chk-upd-btn" title="Vérifier les mises à jour">☁️ MAJ</button>
      <button type="button" class="cmd-btn admin-refresh-btn" title="Refresh">🔄</button>
    </div>
  </div>
  <div class="admin-update-bar" style="display:none;padding:8px 14px;background:rgba(22,163,74,0.18);border-bottom:1px solid var(--ok);align-items:center;justify-content:space-between;gap:10px;flex-shrink:0;font-size:.84rem">
    <span class="admin-update-msg"></span>
    <button type="button" class="btn-win admin-do-upd-btn">⬆️ Installer la mise à jour</button>
  </div>
  <div class="admin-busy-bar">⏳ <span data-i18n="adm_busy">Traitement en cours...</span></div>
  <div class="admin-pad admin-tab-content"></div>
</template>
<?php endif; ?>

<div id="win-ctx-menu" class="ctx-menu">
  <button type="button" id="ctx-open" class="ctx-item" onclick="triggerOpenSelected()">📂 <span data-i18n="ctx_open">Ouvrir / Télécharger</span></button>
  <button type="button" id="ctx-notepad" class="ctx-item" onclick="triggerOpenNotepadSelected()" style="display:none">📝 <span data-i18n="ctx_notepad">Ouvrir dans le Bloc-notes</span></button>
  <button type="button" id="ctx-newtab" class="ctx-item" onclick="triggerOpenNewTabSelected()">🗂️ <span data-i18n="ctx_newtab">Ouvrir dans un nouvel onglet</span></button>
  <button type="button" id="ctx-newwin" class="ctx-item" onclick="triggerOpenNewWindowSelected()">🪟 <span data-i18n="ctx_newwin">Ouvrir dans une nouvelle fenêtre</span></button>
  <button type="button" id="ctx-share-link" class="ctx-item" onclick="triggerShareLinkSelected()" style="display:none">🔗 <span data-i18n="ctx_share_link">Partager (lien temporaire)</span></button>
  <button type="button" id="ctx-desktop-sc" class="ctx-item" onclick="triggerCreateDesktopShortcutSelected()">🔗 <span data-i18n="ctx_shortcut">Envoyer sur le Bureau (raccourci)</span></button>
  <button type="button" id="ctx-pin" class="ctx-item" onclick="triggerPinSelected()">📌 Quick Access</button>
  <div class="ctx-sep"></div>
  <button type="button" class="ctx-item" onclick="triggerClipboard('cut')">✂️ <span data-i18n="cmd_cut">Couper</span></button>
  <button type="button" class="ctx-item" onclick="triggerClipboard('copy')">📋 <span data-i18n="cmd_copy">Copier</span></button>
  <button type="button" id="ctx-paste" class="ctx-item" onclick="triggerPaste()" style="display:none">📥 <span data-i18n="cmd_paste">Coller</span></button>
  <div class="ctx-sep"></div>
  <button type="button" id="ctx-rename" class="ctx-item" onclick="triggerRenameSelected()">✏️ <span data-i18n="cmd_rename">Renommer</span></button>
  <button type="button" class="ctx-item danger" onclick="triggerDeleteSelected()">🗑️ <span data-i18n="cmd_del">Supprimer</span></button>
</div>

<div id="win-bg-ctx-menu" class="ctx-menu">
  <button type="button" class="ctx-item" onclick="openModal('modal-mkdir')">➕ <span data-i18n="cmd_new_folder">Nouveau dossier</span></button>
  <button type="button" id="bg-ctx-paste" class="ctx-item" onclick="triggerPaste()">📥 <span data-i18n="cmd_paste">Coller</span></button>
  <div class="ctx-sep"></div>
  <button type="button" class="ctx-item" onclick="selectAllItems()">☑️ <span data-i18n="cmd_all">Tout</span></button>
  <button type="button" class="ctx-item" onclick="reloadActiveExplorer()">🔄 <span data-i18n="ctx_refresh">Actualiser</span></button>
</div>

<div id="modal-mkdir" class="win-modal-bg" onclick="if(event.target===this) closeModal('modal-mkdir')">
  <div class="win-modal">
    <h3 data-i18n="cmd_new_folder">Nouveau dossier</h3>
    <form onsubmit="submitMkdir(event)">
      <input id="inp-mkdir-name" type="text" required style="margin-bottom:14px">
      <div class="act-row" style="justify-content:flex-end">
        <button type="button" class="btn-win sec" onclick="closeModal('modal-mkdir')" data-i18n="btn_cancel">Annuler</button>
        <button type="submit" class="btn-win" data-i18n="btn_create_plain">Créer</button>
      </div>
    </form>
  </div>
</div>

<div id="modal-share-link" class="win-modal-bg" onclick="if(event.target===this) closeModal('modal-share-link')">
  <div class="win-modal" style="max-width:460px">
    <h3>🔗 <span data-i18n="ctx_share_link">Partager (lien temporaire)</span></h3>
    <form onsubmit="submitShareLink(event)" class="act-stack">
      <input id="share-item-rel" type="hidden" value="">
      <div style="font-size:.86rem;margin-bottom:4px"><strong id="share-item-name"></strong></div>
      <div>
        <small style="color:var(--win-muted)" data-i18n="sh_exp">Expiration</small>
        <select id="share-hours">
          <option value="1">1 heure / 1 hour</option>
          <option value="24" selected>24 heures / 24 hours</option>
          <option value="168">7 jours / 7 days</option>
          <option value="720">30 jours / 30 days</option>
          <option value="0">Sans expiration / Never</option>
        </select>
      </div>
      <div>
        <small style="color:var(--win-muted)" data-i18n="sh_pass">Mot de passe (optionnel)</small>
        <input id="share-pass" type="password" placeholder="Laisser vide = accès libre">
      </div>
      <div id="share-result-box" style="display:none;margin-top:8px;padding:10px;border-radius:8px;background:var(--win-bg);border:1px solid var(--ok)">
        <small style="color:var(--ok);font-weight:600" data-i18n="sh_ready">Lien prêt à partager :</small>
        <div class="act-row" style="margin-top:6px">
          <input id="share-url-out" type="text" readonly style="flex:1;font-family:monospace;font-size:.8rem">
          <button type="button" class="btn-win" onclick="copyGeneratedShareLink()" data-i18n="cmd_copy">Copier</button>
        </div>
      </div>
      <div class="act-row" style="justify-content:flex-end;margin-top:10px">
        <button type="button" class="btn-win sec" onclick="closeModal('modal-share-link')" data-i18n="btn_close">Fermer</button>
        <button type="submit" class="btn-win" data-i18n="sh_gen">Générer le lien</button>
      </div>
    </form>
  </div>
</div>

<div id="modal-rename" class="win-modal-bg" onclick="if(event.target===this) closeModal('modal-rename')">
  <div class="win-modal">
    <h3 data-i18n="cmd_rename">Renommer</h3>
    <form onsubmit="submitRename(event)">
      <input id="rename-item-rel" type="hidden" value="">
      <input id="inp-rename-name" type="text" required style="margin-bottom:14px">
      <div class="act-row" style="justify-content:flex-end">
        <button type="button" class="btn-win sec" onclick="closeModal('modal-rename')" data-i18n="btn_cancel">Annuler</button>
        <button type="submit" class="btn-win" data-i18n="cmd_rename">Renommer</button>
      </div>
    </form>
  </div>
</div>

<div id="modal-saveas" class="win-modal-bg" onclick="if(event.target===this) closeModal('modal-saveas')">
  <div class="win-modal">
    <h3 data-i18n="np_saveas">Enregistrer sous</h3>
    <form onsubmit="submitNotepadSaveAs(event)" class="act-stack">
      <input id="saveas-win-id" type="hidden" value="">
      <div>
        <small style="color:var(--win-muted)" data-i18n="side_shares">Partages réseau</small>
        <select id="saveas-share"></select>
      </div>
      <div>
        <small style="color:var(--win-muted)" data-i18n="np_rel_path">Chemin / nom du fichier (ex: notes.txt ou dossier/note.txt)</small>
        <input id="saveas-path" type="text" required placeholder="notes.txt">
      </div>
      <div class="act-row" style="justify-content:flex-end;margin-top:8px">
        <button type="button" class="btn-win sec" onclick="closeModal('modal-saveas')" data-i18n="btn_cancel">Annuler</button>
        <button type="submit" class="btn-win" data-i18n="btn_save">Enregistrer</button>
      </div>
    </form>
  </div>
</div>

<div id="modal-np-open" class="win-modal-bg" onclick="if(event.target===this) closeModal('modal-np-open')">
  <div class="win-modal" style="max-width:520px">
    <h3 data-i18n="np_open_title">Ouvrir un fichier serveur</h3>
    <input id="np-open-win-id" type="hidden" value="">
    <div class="act-row" style="margin-bottom:6px">
      <select id="np-open-share" style="width:auto;flex:1" onchange="loadNpOpenBrowser(this.value, '')"></select>
      <button type="button" class="btn-win sec" id="np-open-up-btn">⬆️</button>
    </div>
    <small id="np-open-curpath" style="color:var(--win-muted)">/</small>
    <div id="np-open-list" class="np-open-list"></div>
    <div class="act-row" style="justify-content:flex-end">
      <button type="button" class="btn-win sec" onclick="closeModal('modal-np-open')" data-i18n="btn_cancel">Annuler</button>
    </div>
  </div>
</div>

<div id="modal-wg-qr" class="win-modal-bg" onclick="if(event.target===this) closeModal('modal-wg-qr')">
  <div class="win-modal" style="max-width:460px;text-align:center">
    <h3 id="wg-qr-title">WireGuard VPN</h3>
    <div id="wg-qr-svg" class="wg-qr-box"></div>
    <pre id="wg-qr-conf" class="wg-conf-pre"></pre>
    <div class="act-row" style="justify-content:center;margin-top:10px">
      <button type="button" class="btn-win sec" onclick="copyWgModalConf()" data-i18n="cmd_copy">Copier</button>
      <a id="wg-qr-dl" class="btn-win" href="?download_wg=1">⬇️ .conf</a>
      <button type="button" class="btn-win sec" onclick="closeModal('modal-wg-qr')" data-i18n="btn_close">Fermer</button>
    </div>
  </div>
</div>

<script>
const CSRF_TOKEN = <?= json_encode($_SESSION['csrf']) ?>;
const CUR_USER = <?= json_encode($cur_user) ?>;
const HOSTNAME = <?= json_encode($hostname) ?>;
const DEFAULT_LANG = <?= json_encode(DEFAULT_UI_LANG) ?>;
const IS_ADMIN = <?= json_encode($is_admin) ?>;
const INITIAL_FDATA = <?= json_encode($fdata) ?>;
let adminStatusData = <?= json_encode($data) ?>;
const QUOTA_PRESETS = [[0,'∞'],[5,'5 GB'],[10,'10 GB'],[25,'25 GB'],[50,'50 GB'],[100,'100 GB'],[250,'250 GB'],[500,'500 GB']];
const WEEK_DAYS = [['Mon','Lun / Mon'],['Tue','Mar / Tue'],['Wed','Mer / Wed'],['Thu','Jeu / Thu'],['Fri','Ven / Fri'],['Sat','Sam / Sat'],['Sun','Dim / Sun']];
const TEXT_EXTS = new Set(['txt','md','log','csv','json','conf','ini','cfg','sh','py','php','html','htm','css','js','xml','yml','yaml','sql']);
const QA_STORAGE_KEY = 'win11_quick_access_' + CUR_USER;
const CB_STORAGE_KEY = 'win11_clipboard_' + CUR_USER;
const DESK_SC_KEY = 'win11_desktop_shortcuts_' + CUR_USER;

const I18N = {
  fr: {
    desk_explorer: 'Explorateur',
    desk_calc: 'Calculatrice',
    desk_settings: 'Paramètres',
    desk_users: 'Utilisateurs & Groupes',
    desk_backups: 'Sauvegardes',
    desk_sched: 'Planification & Disque',
    desk_drop_hint: '🔗 Relâcher sur le Bureau pour créer un raccourci',
    logout: 'Déconnexion',
    start: 'Démarrer',
    tb_win: 'Fenêtre',
    quit: 'Quitter',
    sm_new_exp: 'Nouvelle fenêtre Explorateur',
    sm_public: 'Partage Public',
    sm_settings: 'Paramètres, Langue & Quotas',
    cmd_new_folder: 'Nouveau dossier',
    cmd_up_files: 'Importer fichiers',
    cmd_up_folder: 'Importer dossier',
    cmd_cut: 'Couper',
    cmd_copy: 'Copier',
    cmd_paste: 'Coller',
    cmd_rename: 'Renommer',
    cmd_dl: 'Télécharger',
    cmd_del: 'Supprimer',
    cmd_all: 'Tout',
    cmd_details: 'Détails',
    cmd_icons: 'Icônes',
    filter_ph: '🔍 Filtrer dans ce dossier...',
    side_shares: 'Partages réseau',
    side_qa: 'Accès rapide',
    side_quota: 'Mon espace personnel',
    drop_title: 'Déposez vos fichiers ou dossiers ici',
    col_name: 'Nom',
    col_owner: 'Propriétaire',
    col_mtime: 'Modifié le',
    col_type: 'Type',
    col_size: 'Taille',
    set_lang_title: "Langue de l'interface",
    set_theme_title: "Thème d'affichage",
    theme_light: '☀️ Clair',
    theme_mid: '🌗 Gris',
    theme_dark: '🌙 Sombre',
    set_win_title: 'Fenêtres',
    btn_tile: 'Mosaïque automatique',
    btn_new_exp: '+ Nouvelle fenêtre Explorateur',
    set_pass_title: 'Changer mon mot de passe Samba',
    lbl_old_pass: 'Mot de passe actuel',
    lbl_new_pass: 'Nouveau mot de passe',
    lbl_cnf_pass: 'Confirmer le nouveau mot de passe',
    btn_upd_pass: 'Mettre à jour le mot de passe',
    set_quota_title: 'Détail de mes quotas & espaces réseau',
    kpi_users: 'Utilisateurs Samba',
    kpi_groups: 'Groupes & Partages',
    kpi_backups: 'Sauvegardes',
    kpi_disk: 'Espace occupé Données',
    adm_users_h: 'Utilisateurs Samba',
    adm_groups_h: 'Groupes & Partages Dédiés',
    adm_bkp_h: 'Sauvegardes (Comptes, Groupes & Données)',
    adm_sch_h: 'Planification Automatique',
    adm_ret_h: 'Rotation des Sauvegardes',
    adm_dsk_h: 'Disque de Sauvegarde',
    adm_adm_h: 'Administrateurs Web',
    adm_log_h: "Journal d'audit MariaDB",
    btn_add: '+ Ajouter',
    btn_create: '+ Créer',
    btn_create_plain: 'Créer',
    btn_apply: 'Appliquer',
    btn_save: 'Enregistrer',
    btn_confirm: 'Confirmer',
    btn_cancel: 'Annuler',
    btn_bkp_now: '+ Créer une sauvegarde manuelle',
    btn_rest_all: 'Tout restaurer',
    btn_user: 'Utilisateur',
    btn_share: 'Partage',
    th_account: 'Compte',
    th_qg: 'Quota & Groupes',
    th_mgmt: 'Gestion',
    th_group: 'Groupe / Partage',
    th_members: 'Membres',
    th_bkp: 'Sauvegarde',
    th_inc: 'Inclus',
    th_rest: 'Restauration',
    th_target: 'Cible',
    th_details: 'Détails',
    bkp_auto: 'Planifiée',
    bkp_man: 'Manuelle',
    lbl_ret: 'Max planifiées :',
    ctx_open: 'Ouvrir / Télécharger',
    ctx_newtab: 'Ouvrir dans un nouvel onglet',
    ctx_newwin: 'Ouvrir dans une nouvelle fenêtre',
    ctx_shortcut: 'Envoyer sur le Bureau (raccourci)',
    ctx_share_link: 'Partager (lien temporaire)',
    epub_studio: 'EPUB Studio',
    epub_new: 'Nouveau livre',
    epub_save: 'Enregistrer',
    epub_download: 'Télécharger',
    epub_chapters: 'Chapitres',
    epub_meta: 'Métadonnées',
    epub_css: 'Style CSS',
    epub_add_ch: '+ Chapitre',
    epub_title: 'Titre du livre',
    epub_author: 'Auteur',
    epub_lang: 'Langue (ex: en, fr)',
    epub_pub: 'Éditeur',
    epub_desc: 'Description / Résumé',
    epub_cover: 'Couverture (JPG/PNG)',
    epub_rm_cover: 'Retirer la couverture',
    epub_saved: 'EPUB enregistré avec succès !',
    epub_words: 'mots',
    epub_chars: 'caractères',
    epub_html_mode: 'Code HTML',
    epub_vis_mode: 'Mode Visuel',
    sh_exp: 'Expiration',
    sh_pass: 'Mot de passe (optionnel)',
    sh_ready: 'Lien prêt à partager :',
    sh_gen: 'Générer le lien',
    ctx_refresh: 'Actualiser',
    dir_type: 'Dossier de fichiers',
    file_type: 'Fichier',
    empty_dir: 'Ce dossier est vide. Glissez-déposez des fichiers ou dossiers ici.',
    parent_dir: '.. (Dossier parent)',
    unlimited: 'Illimité',
    items_cnt: 'élément(s)',
    selected_one: 'sélectionné',
    selected_many: 'sélectionnés',
    hint_bar: 'Glissez vers une autre fenêtre pour déplacer ou vers le Bureau pour un raccourci',
    confirm_del_one: 'Supprimer « {name} » ?',
    confirm_del_many: 'Supprimer définitivement ces {count} éléments ?',
    pass_ok: '✅ Votre mot de passe Samba a été modifié avec succès.',
    desk_notepad: 'Bloc-notes',
    desk_admin: 'Administration',
    tab_users: 'Utilisateurs',
    tab_groups: 'Groupes',
    tab_backups: 'Sauvegardes',
    tab_schedule: 'Planification',
    tab_disk: 'Disques',
    adm_busy: 'Traitement en cours...',
    ctx_notepad: 'Ouvrir dans le Bloc-notes',
    np_new: 'Nouveau',
    np_save: 'Enregistrer',
    np_saveas: 'Enregistrer sous',
    np_find: 'Rechercher',
    np_find_ph: 'Rechercher...',
    np_repl_ph: 'Remplacer par...',
    np_next: 'Suivant',
    np_replace: 'Remplacer',
    np_replace_all: 'Tout remplacer',
    np_rel_path: 'Chemin / nom du fichier (ex: notes.txt)',
    np_untitled: 'Sans titre',
    np_saved_ok: '✅ Fichier enregistré.',
    disk_mounts_h: 'Disques & Partitions montées',
    disk_move_chk: 'Déplacer les sauvegardes existantes vers le nouveau chemin (préserve les hardlinks)',
    disk_use_btn: 'Utiliser',
    disk_cur_path: 'Chemin de sauvegarde actuel',
    disk_data_h: 'Disque de données (/data)',
    disk_save_only: 'Enregistrer le chemin',
    disk_move_btn: 'Déplacer & Enregistrer',
    tab_vpn: 'VPN',
    np_open: 'Ouvrir',
    np_open_title: 'Ouvrir un fichier serveur',
    np_goto: 'Ligne',
    np_unsaved: 'Des modifications non enregistrées seront perdues. Continuer ?',
    set_wg_title: 'Mon VPN WireGuard (Accès distant sécurisé)',
    btn_close: 'Fermer',
    disk_data_cur: 'Chemin des données actuel',
    disk_data_move_chk: 'Déplacer les données existantes (global, users, groups) vers le nouveau chemin',
    disk_use_data: '→ Données',
    disk_use_bkp: '→ Sauvegardes',
    wg_srv_h: 'Configuration Serveur WireGuard',
    wg_peers_h: 'Clients VPN (configurés automatiquement par utilisateur)',
    wg_split: 'Tunnel partagé (Serveur uniquement)',
    wg_full: 'Tunnel complet (Tout le trafic Internet)',
    wg_regen: 'Régénérer clés',
    wg_active: 'Actif',
    wg_disabled: 'Désactivé',
    tab_monitoring: 'Monitoring',
    mon_smb_h: 'Sessions SMB actives (smbstatus)',
    mon_shares_h: 'Partages montés actuellement',
    mon_no_sess: 'Aucune session SMB active.'
  },
  en: {
    desk_explorer: 'File Explorer',
    desk_calc: 'Calculator',
    desk_settings: 'Settings',
    desk_users: 'Users & Groups',
    desk_backups: 'Backups',
    desk_sched: 'Schedule & Disk',
    desk_drop_hint: '🔗 Drop onto Desktop to create a shortcut',
    logout: 'Sign out',
    start: 'Start',
    tb_win: 'Window',
    quit: 'Exit',
    sm_new_exp: 'New File Explorer Window',
    sm_public: 'Public Share',
    sm_settings: 'Settings, Language & Quotas',
    cmd_new_folder: 'New folder',
    cmd_up_files: 'Upload files',
    cmd_up_folder: 'Upload folder',
    cmd_cut: 'Cut',
    cmd_copy: 'Copy',
    cmd_paste: 'Paste',
    cmd_rename: 'Rename',
    cmd_dl: 'Download',
    cmd_del: 'Delete',
    cmd_all: 'Select all',
    cmd_details: 'Details',
    cmd_icons: 'Icons',
    filter_ph: '🔍 Filter in this folder...',
    side_shares: 'Network shares',
    side_qa: 'Quick access',
    side_quota: 'My personal storage',
    drop_title: 'Drop your files or folders here',
    col_name: 'Name',
    col_owner: 'Owner',
    col_mtime: 'Date modified',
    col_type: 'Type',
    col_size: 'Size',
    set_lang_title: 'Interface Language',
    set_theme_title: 'Display Theme',
    theme_light: '☀️ Light',
    theme_mid: '🌗 Gray',
    theme_dark: '🌙 Dark',
    set_win_title: 'Windows Layout',
    btn_tile: 'Auto Tile Windows',
    btn_new_exp: '+ New File Explorer Window',
    set_pass_title: 'Change my Samba password',
    lbl_old_pass: 'Current password',
    lbl_new_pass: 'New password',
    lbl_cnf_pass: 'Confirm new password',
    btn_upd_pass: 'Update password',
    set_quota_title: 'My Quotas & Network Shares Details',
    kpi_users: 'Samba Users',
    kpi_groups: 'Groups & Shares',
    kpi_backups: 'Backups',
    kpi_disk: 'Used Data space',
    adm_users_h: 'Samba Users',
    adm_groups_h: 'Groups & Dedicated Shares',
    adm_bkp_h: 'Backups (Accounts, Groups & Data)',
    adm_sch_h: 'Automatic Schedule',
    adm_ret_h: 'Backup Retention',
    adm_dsk_h: 'Backup Disk',
    adm_adm_h: 'Web Administrators',
    adm_log_h: 'MariaDB Audit Log',
    btn_add: '+ Add',
    btn_create: '+ Create',
    btn_create_plain: 'Create',
    btn_apply: 'Apply',
    btn_save: 'Save',
    btn_confirm: 'Confirm',
    btn_cancel: 'Cancel',
    btn_bkp_now: '+ Create manual backup',
    btn_rest_all: 'Restore all',
    btn_user: 'User',
    btn_share: 'Share',
    th_account: 'Account',
    th_qg: 'Quota & Groups',
    th_mgmt: 'Management',
    th_group: 'Group / Share',
    th_members: 'Members',
    th_bkp: 'Backup',
    th_inc: 'Included',
    th_rest: 'Restore',
    th_target: 'Target',
    th_details: 'Details',
    bkp_auto: 'Scheduled',
    bkp_man: 'Manual',
    lbl_ret: 'Max scheduled:',
    ctx_open: 'Open / Download',
    ctx_newtab: 'Open in new tab',
    ctx_newwin: 'Open in new window',
    ctx_shortcut: 'Send to Desktop (shortcut)',
    ctx_share_link: 'Share (temporary link)',
    epub_studio: 'EPUB Studio',
    epub_new: 'New Book',
    epub_save: 'Save',
    epub_download: 'Download',
    epub_chapters: 'Chapters',
    epub_meta: 'Metadata',
    epub_css: 'CSS Style',
    epub_add_ch: '+ Chapter',
    epub_title: 'Book Title',
    epub_author: 'Author',
    epub_lang: 'Language (e.g. en, fr)',
    epub_pub: 'Publisher',
    epub_desc: 'Description / Summary',
    epub_cover: 'Cover Image (JPG/PNG)',
    epub_rm_cover: 'Remove Cover',
    epub_saved: 'EPUB saved successfully!',
    epub_words: 'words',
    epub_chars: 'chars',
    epub_html_mode: 'HTML Source',
    epub_vis_mode: 'Visual Mode',
    sh_exp: 'Expiration',
    sh_pass: 'Password (optional)',
    sh_ready: 'Link ready to share:',
    sh_gen: 'Generate link',
    ctx_refresh: 'Refresh',
    dir_type: 'File folder',
    file_type: 'File',
    empty_dir: 'This folder is empty. Drag and drop files or folders here.',
    parent_dir: '.. (Parent folder)',
    unlimited: 'Unlimited',
    items_cnt: 'item(s)',
    selected_one: 'selected',
    selected_many: 'selected',
    hint_bar: 'Drag to another window to move or onto the Desktop to create a shortcut',
    confirm_del_one: 'Delete "{name}"?',
    confirm_del_many: 'Permanently delete these {count} items?',
    pass_ok: '✅ Your Samba password has been updated.',
    desk_notepad: 'Notepad',
    desk_admin: 'Administration',
    tab_users: 'Users',
    tab_groups: 'Groups',
    tab_backups: 'Backups',
    tab_schedule: 'Schedule',
    tab_disk: 'Disk',
    adm_busy: 'Processing...',
    ctx_notepad: 'Open in Notepad',
    np_new: 'New',
    np_save: 'Save',
    np_saveas: 'Save as',
    np_find: 'Find',
    np_find_ph: 'Find...',
    np_repl_ph: 'Replace with...',
    np_next: 'Next',
    np_replace: 'Replace',
    np_replace_all: 'Replace all',
    np_rel_path: 'Path / file name (e.g. notes.txt)',
    np_untitled: 'Untitled',
    np_saved_ok: '✅ File saved.',
    disk_mounts_h: 'Mounted Disks & Partitions',
    disk_move_chk: 'Move existing backups to the new path (preserves hardlinks)',
    disk_use_btn: 'Use',
    disk_cur_path: 'Current backup path',
    disk_data_h: 'Data Disk (/data)',
    disk_save_only: 'Save path',
    disk_move_btn: 'Move & Save',
    tab_vpn: 'VPN',
    np_open: 'Open',
    np_open_title: 'Open server file',
    np_goto: 'Line',
    np_unsaved: 'Unsaved changes will be lost. Continue?',
    set_wg_title: 'My WireGuard VPN (Secure Remote Access)',
    btn_close: 'Close',
    disk_data_cur: 'Current data path',
    disk_data_move_chk: 'Move existing data (global, users, groups) to the new path',
    disk_use_data: '→ Data',
    disk_use_bkp: '→ Backups',
    wg_srv_h: 'WireGuard Server Configuration',
    wg_peers_h: 'VPN Clients (auto-configured per user)',
    wg_split: 'Split tunnel (Server only)',
    wg_full: 'Full tunnel (All Internet traffic)',
    wg_regen: 'Regenerate keys',
    wg_active: 'Active',
    wg_disabled: 'Disabled',
    tab_monitoring: 'Monitoring',
    mon_smb_h: 'Active SMB Sessions (smbstatus)',
    mon_shares_h: 'Currently Mounted Shares',
    mon_no_sess: 'No active SMB sessions.'
  }
};

let currentLang = localStorage.getItem('win_ui_lang') || DEFAULT_LANG || 'fr';
if (!I18N[currentLang]) currentLang = 'fr';

function t(key) {
  return (I18N[currentLang] && I18N[currentLang][key]) || I18N.fr[key] || key;
}

function applyTranslations(rootEl = document) {
  rootEl.querySelectorAll('[data-i18n]').forEach(el => {
    el.textContent = t(el.dataset.i18n);
  });
  rootEl.querySelectorAll('[data-i18n-ph]').forEach(el => {
    el.placeholder = t(el.dataset.i18nPh);
  });
  const trayBtn = document.getElementById('tray-lang-toggle');
  if (trayBtn) trayBtn.textContent = currentLang.toUpperCase();
  document.querySelectorAll('[data-set-lang]').forEach(btn => {
    btn.classList.toggle('active', btn.dataset.setLang === currentLang);
  });
}

function setUILanguage(lang) {
  if (!I18N[lang]) return;
  currentLang = lang;
  localStorage.setItem('win_ui_lang', lang);
  applyTranslations(document);
  windowsRegistry.forEach(m => {
    if (m.type === 'explorer') renderExplorerWindow(m, m.explorerState.data);
    if (m.type === 'settings') renderDetailedQuotas(m.bodyEl.querySelector('.settings-quota-details'));
    if (m.type === 'admin') renderAdminHub(m);
  });
}

function toggleLanguage() {
  setUILanguage(currentLang === 'fr' ? 'en' : 'fr');
}

let topZIndex = 200;
let windowCounter = 0;
let focusedWindowId = null;
const windowsRegistry = new Map();
let internalDragItems = null;
let pickerTargetWinId = null;

const WIN_GEOM_KEY = 'win11_geom_' + CUR_USER;
function loadWinGeom(key) {
  try { return (JSON.parse(localStorage.getItem(WIN_GEOM_KEY) || '{}'))[key] || null; }
  catch (e) { return null; }
}
function saveWinGeom(key, winEl) {
  if (!key || !winEl || winEl.classList.contains('minimized')) return;
  try {
    const all = JSON.parse(localStorage.getItem(WIN_GEOM_KEY) || '{}');
    const isMax = winEl.classList.contains('maximized');
    const prev = all[key] || {};
    all[key] = isMax ? { ...prev, maximized: true } : {
      left: winEl.offsetLeft, top: winEl.offsetTop,
      width: winEl.offsetWidth, height: winEl.offsetHeight, maximized: false
    };
    localStorage.setItem(WIN_GEOM_KEY, JSON.stringify(all));
  } catch (e) {}
}

function createOSWindow({ title, icon, width = 940, height = 600, type = 'generic', singletonKey = null, resizable = true }) {
  if (singletonKey) {
    for (const [id, meta] of windowsRegistry.entries()) {
      if (meta.singletonKey === singletonKey) {
        if (meta.el.classList.contains('minimized')) meta.el.classList.remove('minimized');
        focusOSWindow(id);
        return meta;
      }
    }
  }

  windowCounter++;
  const winId = 'oswin_' + windowCounter;
  const offset = ((windowCounter - 1) % 7) * 28;
  const geomKey = singletonKey || type;
  const savedGeom = loadWinGeom(geomKey);
  const safeW = Math.min(window.innerWidth - 40, savedGeom?.width || width);
  const safeH = Math.min(window.innerHeight - 70, savedGeom?.height || height);
  const defLeft = Math.max(16, Math.min(window.innerWidth - safeW - 16, 120 + offset));
  const defTop = Math.max(12, Math.min(window.innerHeight - safeH - 56, 24 + offset));

  const winEl = document.createElement('div');
  winEl.className = 'os-window' + (resizable ? '' : ' no-resize');
  winEl.id = winId;
  winEl.style.width = safeW + 'px';
  winEl.style.height = safeH + 'px';
  winEl.style.left = Math.max(0, Math.min(window.innerWidth - 100, savedGeom?.left ?? defLeft)) + 'px';
  winEl.style.top = Math.max(0, Math.min(window.innerHeight - 90, savedGeom?.top ?? defTop)) + 'px';
  if (resizable && savedGeom?.maximized) winEl.classList.add('maximized');

  winEl.innerHTML = `
    <div class="os-win-header">
      <div class="os-win-title"><span>${icon}</span> <span class="os-win-title-text">${escHtml(title)}</span></div>
      <div class="os-win-controls">
        <button type="button" class="os-ctrl-btn act-min">—</button>
        ${resizable ? '<button type="button" class="os-ctrl-btn act-max">□</button>' : ''}
        <button type="button" class="os-ctrl-btn close act-close">✕</button>
      </div>
    </div>
    <div class="os-win-body"></div>
  `;
  document.body.appendChild(winEl);

  const taskBtn = document.createElement('button');
  taskBtn.type = 'button';
  taskBtn.className = 'taskbar-app-btn';
  taskBtn.innerHTML = `<span>${icon}</span> <span class="tb-lbl">${escHtml(title)}</span>`;
  document.getElementById('taskbar-apps').appendChild(taskBtn);

  const meta = {
    id: winId,
    el: winEl,
    bodyEl: winEl.querySelector('.os-win-body'),
    titleEl: winEl.querySelector('.os-win-title-text'),
    taskBtn,
    taskLabelEl: taskBtn.querySelector('.tb-lbl'),
    type,
    singletonKey,
    explorerState: null,
    cleanups: []
  };
  windowsRegistry.set(winId, meta);

  winEl.addEventListener('mousedown', () => focusOSWindow(winId));

  const header = winEl.querySelector('.os-win-header');
  let dragging = false, startX = 0, startY = 0;

  header.addEventListener('mousedown', (e) => {
    if (e.target.closest('.os-win-controls') || winEl.classList.contains('maximized')) return;
    dragging = true;
    startX = e.clientX - winEl.offsetLeft;
    startY = e.clientY - winEl.offsetTop;
    focusOSWindow(winId);
  });

  const onWinMove = (e) => {
    if (!dragging) return;
    const maxL = window.innerWidth - 100;
    const maxT = window.innerHeight - 90;
    winEl.style.left = Math.max(-winEl.offsetWidth + 100, Math.min(maxL, e.clientX - startX)) + 'px';
    winEl.style.top = Math.max(0, Math.min(maxT, e.clientY - startY)) + 'px';
  };
  const onWinUp = () => {
    if (dragging) { dragging = false; saveWinGeom(geomKey, winEl); }
  };
  window.addEventListener('mousemove', onWinMove);
  window.addEventListener('mouseup', onWinUp);
  meta.cleanups.push(() => {
    window.removeEventListener('mousemove', onWinMove);
    window.removeEventListener('mouseup', onWinUp);
  });

  if (resizable) {
    winEl.addEventListener('mouseup', () => {
      if (!winEl.classList.contains('maximized')) saveWinGeom(geomKey, winEl);
    });
    header.addEventListener('dblclick', (e) => {
      if (!e.target.closest('.os-win-controls')) {
        winEl.classList.toggle('maximized');
        saveWinGeom(geomKey, winEl);
      }
    });
    winEl.querySelector('.act-max').addEventListener('click', (e) => {
      e.stopPropagation();
      winEl.classList.toggle('maximized');
      saveWinGeom(geomKey, winEl);
      focusOSWindow(winId);
    });
  }

  winEl.querySelector('.act-min').addEventListener('click', (e) => {
    e.stopPropagation();
    winEl.classList.add('minimized');
    taskBtn.classList.add('is-minimized');
    taskBtn.classList.remove('is-focused');
    if (focusedWindowId === winId) focusedWindowId = null;
  });

  winEl.querySelector('.act-close').addEventListener('click', (e) => {
    e.stopPropagation();
    meta.cleanups.forEach(fn => fn());
    winEl.remove();
    taskBtn.remove();
    windowsRegistry.delete(winId);
    if (focusedWindowId === winId) {
      const rem = Array.from(windowsRegistry.keys());
      focusedWindowId = rem.length ? rem[rem.length - 1] : null;
      if (focusedWindowId) focusOSWindow(focusedWindowId);
    }
  });

  taskBtn.addEventListener('click', () => {
    if (winEl.classList.contains('minimized')) {
      winEl.classList.remove('minimized');
      taskBtn.classList.remove('is-minimized');
      focusOSWindow(winId);
    } else if (focusedWindowId === winId) {
      winEl.classList.add('minimized');
      taskBtn.classList.add('is-minimized');
      taskBtn.classList.remove('is-focused');
      focusedWindowId = null;
    } else {
      focusOSWindow(winId);
    }
  });

  focusOSWindow(winId);
  return meta;
}

function focusOSWindow(winId) {
  const meta = windowsRegistry.get(winId);
  if (!meta) return;
  focusedWindowId = winId;
  meta.el.style.zIndex = ++topZIndex;
  windowsRegistry.forEach((m, id) => {
    const isFoc = id === winId && !m.el.classList.contains('minimized');
    m.el.classList.toggle('focused', isFoc);
    m.taskBtn.classList.toggle('is-focused', isFoc);
  });
}

function getActiveExplorerMeta() {
  if (focusedWindowId && windowsRegistry.has(focusedWindowId)) {
    const m = windowsRegistry.get(focusedWindowId);
    if (m.type === 'explorer' && !m.el.classList.contains('minimized')) return m;
  }
  for (const m of Array.from(windowsRegistry.values()).reverse()) {
    if (m.type === 'explorer' && !m.el.classList.contains('minimized')) return m;
  }
  return null;
}

function tileOpenWindows() {
  const openWins = Array.from(windowsRegistry.values()).filter(m => !m.el.classList.contains('minimized'));
  if (!openWins.length) return;
  const cols = Math.ceil(Math.sqrt(openWins.length));
  const rows = Math.ceil(openWins.length / cols);
  const availW = window.innerWidth - 130;
  const availH = window.innerHeight - 54;
  const w = Math.floor(availW / cols);
  const h = Math.floor(availH / rows);

  openWins.forEach((m, idx) => {
    m.el.classList.remove('maximized');
    const c = idx % cols;
    const r = Math.floor(idx / cols);
    m.el.style.left = (124 + c * w) + 'px';
    m.el.style.top = (6 + r * h) + 'px';
    m.el.style.width = (w - 8) + 'px';
    m.el.style.height = (h - 8) + 'px';
  });
}

function toggleStartMenu(forceState = null) {
  const sm = document.getElementById('start-menu');
  if (forceState === null) sm.classList.toggle('open');
  else sm.classList.toggle('open', forceState);
}
document.addEventListener('click', (e) => {
  if (!e.target.closest('#start-menu') && !e.target.closest('.start-btn')) toggleStartMenu(false);
});

function getDesktopShortcuts() {
  try { return JSON.parse(localStorage.getItem(DESK_SC_KEY) || '[]'); }
  catch (e) { return []; }
}

function saveDesktopShortcuts(list) {
  localStorage.setItem(DESK_SC_KEY, JSON.stringify(list));
  renderDesktopShortcuts();
}

function addDesktopShortcutsFromItems(srcShare, items) {
  const list = getDesktopShortcuts();
  for (const it of items) {
    if (!list.some(x => x.share === srcShare && x.rel === it.rel)) {
      list.push({
        share: srcShare,
        rel: it.rel,
        name: it.name,
        is_dir: !!it.is_dir
      });
    }
  }
  saveDesktopShortcuts(list);
}

function removeDesktopShortcut(share, rel) {
  const list = getDesktopShortcuts().filter(x => !(x.share === share && x.rel === rel));
  saveDesktopShortcuts(list);
}

function renderDesktopShortcuts() {
  const container = document.getElementById('desktop-shortcuts-container');
  if (!container) return;
  container.innerHTML = '';
  const list = getDesktopShortcuts();

  list.forEach(sc => {
    const el = document.createElement('div');
    el.className = 'desktop-icon';
    el.title = `${sc.share} / ${sc.rel}`;
    const ico = getFileIcon(sc.name, sc.is_dir);

    el.innerHTML = `
      <button type="button" class="d-del-btn" title="Supprimer le raccourci">×</button>
      <span class="d-ico">${ico}<span class="d-shortcut-badge">↗</span></span>
      <span class="d-lbl">${escHtml(sc.name)}</span>
    `;

    el.querySelector('.d-del-btn').onclick = (e) => {
      e.stopPropagation();
      removeDesktopShortcut(sc.share, sc.rel);
    };

    el.onclick = () => {
      if (sc.is_dir) {
        openExplorerWindow(sc.share, sc.rel, sc.name);
      } else if (isTxtFile(sc.name)) {
        openNotepadWithFile(sc.share, sc.rel, sc.name);
      } else if (isEpubFile(sc.name)) {
        openEpubEditor(sc.share, sc.rel, sc.name);
      } else if (isPreviewable(sc.name)) {
        openViewerWindow(sc.share, sc.rel, sc.name);
      } else {
        window.location.href = `/?share=${encodeURIComponent(sc.share)}&download_file=${encodeURIComponent(sc.rel)}`;
      }
    };

    container.appendChild(el);
  });
}

function triggerCreateDesktopShortcutSelected() {
  const meta = getActiveExplorerMeta();
  if (!meta) return;
  const selList = getWindowSelectedList(meta);
  if (!selList.length) return;
  addDesktopShortcutsFromItems(meta.explorerState.data.current_share || 'home', selList);
  hideContextMenus();
}

(function bindDesktopDropZone() {
  const desk = document.getElementById('desktop-area');
  desk.addEventListener('dragover', (e) => {
    if (!internalDragItems) return;
    if (e.target.closest('.os-window')) return;
    e.preventDefault();
    e.dataTransfer.dropEffect = 'link';
    desk.classList.add('desktop-drop-active');
  });
  desk.addEventListener('dragleave', (e) => {
    if (e.target === desk) desk.classList.remove('desktop-drop-active');
  });
  desk.addEventListener('drop', (e) => {
    desk.classList.remove('desktop-drop-active');
    if (!internalDragItems) return;
    if (e.target.closest('.os-window')) return;
    e.preventDefault();
    e.stopPropagation();
    addDesktopShortcutsFromItems(internalDragItems.srcShare, internalDragItems.items);
    internalDragItems = null;
  });
})();

function openCalculatorWindow() {
  const meta = createOSWindow({
    title: t('desk_calc'),
    icon: '🧮',
    width: 315,
    height: 440,
    type: 'calculator',
    singletonKey: 'app_calculator',
    resizable: false
  });
  if (meta.bodyEl.hasChildNodes()) return;

  const tpl = document.getElementById('tpl-calculator-body');
  meta.bodyEl.appendChild(tpl.content.cloneNode(true));

  const exprEl = meta.bodyEl.querySelector('.calc-expr');
  const valEl = meta.bodyEl.querySelector('.calc-val');

  let current = '0';
  let prev = null;
  let operator = null;
  let resetNext = false;

  const fmtNum = (n) => {
    if (!isFinite(n)) return 'Error';
    const rounded = Math.round(n * 1e10) / 1e10;
    return String(rounded).replace('.', ',');
  };
  const parseNum = (s) => parseFloat(String(s).replace(',', '.')) || 0;

  const refreshDisplay = () => {
    valEl.textContent = current;
    const opSym = { '+': '+', '-': '−', '*': '×', '/': '÷' }[operator] || '';
    exprEl.textContent = (prev !== null && operator) ? `${fmtNum(prev)} ${opSym}` : '';
  };

  const compute = (a, b, op) => {
    if (op === '+') return a + b;
    if (op === '-') return a - b;
    if (op === '*') return a * b;
    if (op === '/') return b === 0 ? NaN : a / b;
    return b;
  };

  const handleKey = (k) => {
    if (/^[0-9]$/.test(k)) {
      if (resetNext || current === '0' || current === 'Error') {
        current = k;
        resetNext = false;
      } else if (current.length < 16) {
        current += k;
      }
    } else if (k === '.' || k === ',') {
      if (resetNext || current === 'Error') {
        current = '0,';
        resetNext = false;
      } else if (!current.includes(',')) {
        current += ',';
      }
    } else if (k === 'c') {
      current = '0';
      prev = null;
      operator = null;
      resetNext = false;
    } else if (k === 'ce') {
      current = '0';
      resetNext = false;
    } else if (k === 'bs') {
      if (resetNext || current === 'Error') {
        current = '0';
      } else {
        current = current.slice(0, -1);
        if (!current || current === '-') current = '0';
      }
    } else if (k === 'neg') {
      if (current !== '0' && current !== 'Error') {
        current = current.startsWith('-') ? current.slice(1) : '-' + current;
      }
    } else if (k === 'pct') {
      const v = parseNum(current);
      current = fmtNum(prev !== null ? (prev * v / 100) : (v / 100));
      resetNext = true;
    } else if (k === 'inv') {
      const v = parseNum(current);
      current = v === 0 ? 'Error' : fmtNum(1 / v);
      resetNext = true;
    } else if (k === 'sqr') {
      const v = parseNum(current);
      current = fmtNum(v * v);
      resetNext = true;
    } else if (k === 'sqrt') {
      const v = parseNum(current);
      current = v < 0 ? 'Error' : fmtNum(Math.sqrt(v));
      resetNext = true;
    } else if (['+', '-', '*', '/'].includes(k)) {
      const v = parseNum(current);
      if (prev !== null && operator && !resetNext) {
        prev = compute(prev, v, operator);
        current = fmtNum(prev);
      } else {
        prev = v;
      }
      operator = k;
      resetNext = true;
    } else if (k === '=') {
      if (prev !== null && operator) {
        const v = parseNum(current);
        const res = compute(prev, v, operator);
        exprEl.textContent = `${fmtNum(prev)} ${({ '+': '+', '-': '−', '*': '×', '/': '÷' }[operator])} ${fmtNum(v)} =`;
        valEl.textContent = fmtNum(res);
        current = fmtNum(res);
        prev = null;
        operator = null;
        resetNext = true;
        return;
      }
    }
    refreshDisplay();
  };

  meta.bodyEl.querySelectorAll('.calc-btn').forEach(btn => {
    btn.addEventListener('click', () => handleKey(btn.dataset.k));
  });
  meta.calcHandler = handleKey;
}

function openSettingsWindow() {
  const meta = createOSWindow({
    title: `${t('desk_settings')} — ${CUR_USER}`,
    icon: '⚙️',
    width: 760,
    height: 550,
    type: 'settings',
    singletonKey: 'app_settings'
  });
  if (!meta.bodyEl.hasChildNodes()) {
    const tpl = document.getElementById('tpl-settings-body');
    meta.bodyEl.appendChild(tpl.content.cloneNode(true));
  }
  applyTranslations(meta.el);
  setExplorerTheme(localStorage.getItem('win_explorer_theme') || 'dark');
  renderDetailedQuotas(meta.bodyEl.querySelector('.settings-quota-details'));
  renderUserWireGuardBox(meta.bodyEl.querySelector('.settings-wg-box'));
}

function isTxtFile(name) {
  return /\.txt$/i.test(String(name || ''));
}
function isEpubFile(name) {
  return /\.epub$/i.test(String(name || ''));
}

async 



function isEpubFile(name) {
  return /\.epub$/i.test(String(name || ''));
}

async function openEpubEditor(share = 'home', rel = '', name = '') {
  const isNew = !rel;
  const winKey = isNew ? ('epub_new_' + Date.now()) : ('epub_' + share + '::' + rel);
  const meta = createOSWindow({
    title: isNew ? t('epub_studio') : (t('epub_studio') + ' — ' + name),
    icon: '📖',
    width: 1120,
    height: 700,
    type: 'epub',
    singletonKey: winKey
  });
  if (meta.bodyEl.hasChildNodes()) return meta;

  let book = {
    share: share || 'home',
    rel: rel || '',
    name: name || 'my-book.epub',
    metadata: { title: 'Untitled Book', author: CUR_USER || '', language: CUR_LANG || 'en', publisher: '', description: '' },
    chapters: [{ id: 'chap_1', title: 'Chapter 1', html: '<h1>Chapter 1</h1><p>Start writing your story here...</p>' }],
    css: 'body { font-family: Georgia, serif; line-height: 1.65; margin: 1.2em; }\nh1, h2, h3 { font-family: sans-serif; }\np { text-indent: 1.2em; margin: 0.4em 0; }\nblockquote { margin: 1em 2em; font-style: italic; }',
    cover_b64: ''
  };

  if (!isNew) {
    meta.bodyEl.innerHTML = '<div style="padding:24px;color:var(--win-muted)">⏳ Loading EPUB...</div>';
    const res = await postExplorerAction({ action: 'ajax_epub_read', share, item_rel: rel });
    if (!res.ok) {
      showAjaxError(res.error || 'Failed to open EPUB');
      meta.close();
      return meta;
    }
    book.name = res.name || name;
    book.rel = res.rel || rel;
    book.metadata = res.metadata || book.metadata;
    book.chapters = (res.chapters && res.chapters.length) ? res.chapters : book.chapters;
    book.css = res.css || book.css;
    book.cover_b64 = res.cover_b64 || '';
  }

  let curCh = 0;
  let htmlMode = false;
  let activeSide = 'chapters';

  meta.bodyEl.innerHTML =
    '<div style="display:flex;flex-direction:column;height:100%;background:var(--win-bg);color:var(--win-text)">' +
      '<div class="np-toolbar" style="flex-wrap:wrap;gap:6px">' +
        '<div class="win-cmd-group">' +
          '<button type="button" class="cmd-btn ep-new">📄 ' + escHtml(t('epub_new')) + '</button>' +
          '<input type="text" class="ep-path-inp" value="' + escHtml(book.rel || book.name) + '" placeholder="book.epub" style="width:190px;padding:4px 8px;font-size:.8rem;background:var(--win-surface);color:var(--win-text);border:1px solid var(--win-border);border-radius:4px">' +
          '<button type="button" class="cmd-btn primary ep-save">💾 ' + escHtml(t('epub_save')) + '</button>' +
          '<button type="button" class="cmd-btn ep-dl" ' + (isNew ? 'style="display:none"' : '') + '>⬇️ ' + escHtml(t('epub_download')) + '</button>' +
        '</div>' +
        '<div class="win-cmd-group" style="margin-left:auto">' +
          '<button type="button" class="cmd-btn ep-toggle-html">&lt;/&gt; ' + escHtml(t('epub_html_mode')) + '</button>' +
        '</div>' +
      '</div>' +
      '<div style="display:flex;flex:1;min-height:0">' +
        '<div style="width:260px;flex-shrink:0;border-right:1px solid var(--win-border);display:flex;flex-direction:column;background:var(--win-surface)">' +
          '<div style="display:flex;border-bottom:1px solid var(--win-border)">' +
            '<button type="button" class="cmd-btn ep-stab" data-t="chapters" style="flex:1;border-radius:0;font-size:.76rem">📑 ' + escHtml(t('epub_chapters')) + '</button>' +
            '<button type="button" class="cmd-btn ep-stab" data-t="meta" style="flex:1;border-radius:0;font-size:.76rem">ℹ️ ' + escHtml(t('epub_meta')) + '</button>' +
            '<button type="button" class="cmd-btn ep-stab" data-t="css" style="flex:1;border-radius:0;font-size:.76rem">🎨 CSS</button>' +
          '</div>' +
          '<div class="ep-side-body" style="flex:1;overflow-y:auto;padding:10px"></div>' +
        '</div>' +
        '<div style="flex:1;display:flex;flex-direction:column;min-width:0">' +
          '<div class="ep-fmt-bar" style="display:flex;flex-wrap:wrap;gap:4px;padding:6px 10px;border-bottom:1px solid var(--win-border);background:var(--win-surface)">' +
            '<button type="button" class="cmd-btn" data-cmd="bold"><b>B</b></button>' +
            '<button type="button" class="cmd-btn" data-cmd="italic"><i>I</i></button>' +
            '<button type="button" class="cmd-btn" data-cmd="underline"><u>U</u></button>' +
            '<div class="cmd-sep"></div>' +
            '<button type="button" class="cmd-btn" data-blk="H1">H1</button>' +
            '<button type="button" class="cmd-btn" data-blk="H2">H2</button>' +
            '<button type="button" class="cmd-btn" data-blk="H3">H3</button>' +
            '<button type="button" class="cmd-btn" data-blk="P">P</button>' +
            '<button type="button" class="cmd-btn" data-blk="BLOCKQUOTE">❝</button>' +
            '<div class="cmd-sep"></div>' +
            '<button type="button" class="cmd-btn" data-cmd="insertUnorderedList">• List</button>' +
            '<button type="button" class="cmd-btn" data-cmd="insertOrderedList">1. List</button>' +
            '<button type="button" class="cmd-btn" data-cmd="justifyLeft">⬅</button>' +
            '<button type="button" class="cmd-btn" data-cmd="justifyCenter">⬌</button>' +
            '<button type="button" class="cmd-btn" data-cmd="justifyRight">➡</button>' +
            '<button type="button" class="cmd-btn" data-cmd="justifyFull">☰</button>' +
            '<button type="button" class="cmd-btn" data-cmd="insertHorizontalRule">―</button>' +
            '<button type="button" class="cmd-btn" data-cmd="removeFormat">🧹</button>' +
          '</div>' +
          '<div style="padding:6px 12px;border-bottom:1px solid var(--win-border);display:flex;align-items:center;gap:8px;background:var(--win-bg)">' +
            '<small style="color:var(--win-muted)">' + escHtml(t('epub_chapters')) + ':</small>' +
            '<input type="text" class="ep-ch-title" style="flex:1;padding:4px 8px;font-weight:600;background:var(--win-surface);color:var(--win-text);border:1px solid var(--win-border);border-radius:4px">' +
          '</div>' +
          '<div class="ep-wysiwyg" contenteditable="true" style="flex:1;overflow-y:auto;padding:24px 36px;background:#faf9f6;color:#1a1a1a;font-family:Georgia,serif;font-size:1.05rem;line-height:1.7;outline:none"></div>' +
          '<textarea class="ep-raw-html" style="display:none;flex:1;padding:14px;font-family:monospace;font-size:.86rem;background:#111;color:#e5e7eb;border:none;resize:none;outline:none"></textarea>' +
          '<div class="ep-status" style="padding:4px 12px;font-size:.76rem;color:var(--win-muted);border-top:1px solid var(--win-border);display:flex;justify-content:space-between;background:var(--win-surface)">' +
            '<span class="ep-wc">0 ' + escHtml(t('epub_words')) + '</span>' +
            '<span class="ep-st-msg">EPUB 3</span>' +
          '</div>' +
        '</div>' +
      '</div>' +
    '</div>';

  const sideBody = meta.bodyEl.querySelector('.ep-side-body');
  const wysiwyg = meta.bodyEl.querySelector('.ep-wysiwyg');
  const rawHtml = meta.bodyEl.querySelector('.ep-raw-html');
  const chTitleInp = meta.bodyEl.querySelector('.ep-ch-title');
  const pathInp = meta.bodyEl.querySelector('.ep-path-inp');
  const wcEl = meta.bodyEl.querySelector('.ep-wc');
  const dlBtn = meta.bodyEl.querySelector('.ep-dl');
  const toggleBtn = meta.bodyEl.querySelector('.ep-toggle-html');

  function syncCurrentChapter() {
    if (!book.chapters[curCh]) return;
    book.chapters[curCh].title = chTitleInp.value.trim() || ('Chapter ' + (curCh + 1));
    book.chapters[curCh].html = htmlMode ? rawHtml.value : wysiwyg.innerHTML;
  }

  function updateWordCount() {
    const txt = (htmlMode ? rawHtml.value.replace(/<[^>]+>/g, ' ') : (wysiwyg.innerText || '')).trim();
    const words = txt ? txt.split(/\s+/).length : 0;
    wcEl.textContent = words + ' ' + t('epub_words') + ' · ' + txt.length + ' ' + t('epub_chars');
  }

  function loadChapter(idx) {
    curCh = Math.max(0, Math.min(book.chapters.length - 1, idx));
    const ch = book.chapters[curCh];
    chTitleInp.value = ch.title || '';
    wysiwyg.innerHTML = ch.html || '';
    rawHtml.value = ch.html || '';
    updateWordCount();
    if (activeSide === 'chapters') renderSidebar();
  }

  function renderSidebar() {
    meta.bodyEl.querySelectorAll('.ep-stab').forEach(b => {
      b.style.borderBottom = b.dataset.t === activeSide ? '2px solid var(--win-accent)' : 'none';
    });
    if (activeSide === 'chapters') {
      sideBody.innerHTML =
        '<button type="button" class="btn-win ep-add-ch" style="width:100%;margin-bottom:8px">' + escHtml(t('epub_add_ch')) + '</button>' +
        '<div class="ep-ch-list" style="display:flex;flex-direction:column;gap:4px">' +
          book.chapters.map((c, i) =>
            '<div class="ep-ch-row" data-i="' + i + '" style="display:flex;align-items:center;gap:4px;padding:6px 8px;border-radius:6px;cursor:pointer;background:' + (i===curCh?'rgba(96,205,255,0.18)':'transparent') + ';border:1px solid ' + (i===curCh?'var(--win-accent)':'var(--win-border)') + '">' +
              '<span style="flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:.82rem">' + (i+1) + '. ' + escHtml(c.title) + '</span>' +
              '<button type="button" class="cmd-btn ep-up" data-i="' + i + '" style="padding:2px 4px;font-size:.7rem">↑</button>' +
              '<button type="button" class="cmd-btn ep-dn" data-i="' + i + '" style="padding:2px 4px;font-size:.7rem">↓</button>' +
              '<button type="button" class="cmd-btn ep-rm" data-i="' + i + '" style="padding:2px 4px;font-size:.7rem">🗑️</button>' +
            '</div>'
          ).join('') +
        '</div>';
      sideBody.querySelector('.ep-add-ch').onclick = () => {
        syncCurrentChapter();
        const n = book.chapters.length + 1;
        book.chapters.push({ id: 'chap_' + n, title: 'Chapter ' + n, html: '<h1>Chapter ' + n + '</h1><p></p>' });
        loadChapter(book.chapters.length - 1);
      };
      sideBody.querySelectorAll('.ep-ch-row').forEach(row => {
        row.onclick = (e) => {
          if (e.target.closest('button')) return;
          syncCurrentChapter();
          loadChapter(parseInt(row.dataset.i, 10));
        };
      });
      sideBody.querySelectorAll('.ep-up').forEach(b => b.onclick = () => {
        syncCurrentChapter();
        const i = parseInt(b.dataset.i, 10);
        if (i > 0) { [book.chapters[i-1], book.chapters[i]] = [book.chapters[i], book.chapters[i-1]]; loadChapter(i-1); }
      });
      sideBody.querySelectorAll('.ep-dn').forEach(b => b.onclick = () => {
        syncCurrentChapter();
        const i = parseInt(b.dataset.i, 10);
        if (i < book.chapters.length - 1) { [book.chapters[i+1], book.chapters[i]] = [book.chapters[i], book.chapters[i+1]]; loadChapter(i+1); }
      });
      sideBody.querySelectorAll('.ep-rm').forEach(b => b.onclick = () => {
        if (book.chapters.length <= 1) return;
        syncCurrentChapter();
        const i = parseInt(b.dataset.i, 10);
        book.chapters.splice(i, 1);
        loadChapter(Math.min(curCh, book.chapters.length - 1));
      });
    } else if (activeSide === 'meta') {
      sideBody.innerHTML =
        '<div class="act-stack" style="gap:8px;font-size:.8rem">' +
          '<label>' + escHtml(t('epub_title')) + '<input type="text" class="ep-m-title" value="' + escHtml(book.metadata.title || '') + '"></label>' +
          '<label>' + escHtml(t('epub_author')) + '<input type="text" class="ep-m-author" value="' + escHtml(book.metadata.author || '') + '"></label>' +
          '<label>' + escHtml(t('epub_lang')) + '<input type="text" class="ep-m-lang" value="' + escHtml(book.metadata.language || 'en') + '"></label>' +
          '<label>' + escHtml(t('epub_pub')) + '<input type="text" class="ep-m-pub" value="' + escHtml(book.metadata.publisher || '') + '"></label>' +
          '<label>' + escHtml(t('epub_desc')) + '<textarea class="ep-m-desc" rows="3">' + escHtml(book.metadata.description || '') + '</textarea></label>' +
          '<label>' + escHtml(t('epub_cover')) + '<input type="file" class="ep-m-cov" accept="image/jpeg,image/png,image/webp"></label>' +
          (book.cover_b64 ? ('<img src="' + book.cover_b64 + '" style="max-width:100%;border-radius:6px;border:1px solid var(--win-border)"><button type="button" class="btn-win sec ep-rm-cov">' + escHtml(t('epub_rm_cover')) + '</button>') : '') +
        '</div>';
      sideBody.querySelector('.ep-m-title').oninput = e => book.metadata.title = e.target.value;
      sideBody.querySelector('.ep-m-author').oninput = e => book.metadata.author = e.target.value;
      sideBody.querySelector('.ep-m-lang').oninput = e => book.metadata.language = e.target.value;
      sideBody.querySelector('.ep-m-pub').oninput = e => book.metadata.publisher = e.target.value;
      sideBody.querySelector('.ep-m-desc').oninput = e => book.metadata.description = e.target.value;
      sideBody.querySelector('.ep-m-cov').onchange = e => {
        const f = e.target.files[0];
        if (!f) return;
        const rd = new FileReader();
        rd.onload = () => { book.cover_b64 = rd.result; renderSidebar(); };
        rd.readAsDataURL(f);
      };
      const rmCov = sideBody.querySelector('.ep-rm-cov');
      if (rmCov) rmCov.onclick = () => { book.cover_b64 = ''; renderSidebar(); };
    } else {
      sideBody.innerHTML = '<textarea class="ep-css-ed" style="width:100%;height:100%;min-height:420px;font-family:monospace;font-size:.78rem;background:var(--win-bg);color:var(--win-text);border:1px solid var(--win-border);border-radius:6px;padding:8px">' + escHtml(book.css) + '</textarea>';
      sideBody.querySelector('.ep-css-ed').oninput = e => book.css = e.target.value;
    }
  }

  meta.bodyEl.querySelectorAll('.ep-stab').forEach(b => b.onclick = () => {
    activeSide = b.dataset.t;
    renderSidebar();
  });

  meta.bodyEl.querySelectorAll('.ep-fmt-bar [data-cmd]').forEach(b => b.onclick = () => {
    if (htmlMode) return;
    wysiwyg.focus();
    document.execCommand(b.dataset.cmd, false, null);
    updateWordCount();
  });
  meta.bodyEl.querySelectorAll('.ep-fmt-bar [data-blk]').forEach(b => b.onclick = () => {
    if (htmlMode) return;
    wysiwyg.focus();
    document.execCommand('formatBlock', false, b.dataset.blk);
    updateWordCount();
  });

  toggleBtn.onclick = () => {
    syncCurrentChapter();
    htmlMode = !htmlMode;
    wysiwyg.style.display = htmlMode ? 'none' : 'block';
    rawHtml.style.display = htmlMode ? 'block' : 'none';
    if (htmlMode) rawHtml.value = book.chapters[curCh].html;
    else wysiwyg.innerHTML = book.chapters[curCh].html;
    toggleBtn.textContent = htmlMode ? ('👁️ ' + t('epub_vis_mode')) : ('</> ' + t('epub_html_mode'));
    updateWordCount();
  };

  wysiwyg.addEventListener('input', updateWordCount);
  rawHtml.addEventListener('input', updateWordCount);
  chTitleInp.addEventListener('input', () => {
    if (book.chapters[curCh]) book.chapters[curCh].title = chTitleInp.value;
    if (activeSide === 'chapters') {
      const span = sideBody.querySelector('.ep-ch-row[data-i="' + curCh + '"] span');
      if (span) span.textContent = (curCh + 1) + '. ' + chTitleInp.value;
    }
  });

  meta.bodyEl.querySelector('.ep-new').onclick = () => openEpubEditor('home', '', '');
  dlBtn.onclick = () => {
    if (book.rel) window.location.href = '/?share=' + encodeURIComponent(book.share) + '&download_file=' + encodeURIComponent(book.rel);
  };

  meta.bodyEl.querySelector('.ep-save').onclick = async () => {
    syncCurrentChapter();
    let targetRel = pathInp.value.trim() || 'my-book.epub';
    if (!targetRel.toLowerCase().endsWith('.epub')) targetRel += '.epub';
    const payload = JSON.stringify({
      metadata: book.metadata,
      chapters: book.chapters,
      css: book.css,
      cover_b64: book.cover_b64
    });
    const res = await postExplorerAction({
      action: 'ajax_epub_save',
      share: book.share,
      item_rel: targetRel,
      payload
    });
    if (!res.ok) {
      showAjaxError(res.error || 'Save error');
      return;
    }
    book.rel = res.rel;
    book.name = res.name;
    pathInp.value = res.rel;
    dlBtn.style.display = 'inline-flex';
    const titleEl = meta.el.querySelector('.os-win-title-text');
    if (titleEl) titleEl.textContent = t('epub_studio') + ' — ' + res.name;
    showToast(t('epub_saved'), 'ok');
  };

  loadChapter(0);
  renderSidebar();
  return meta;
}



(function mountEpubIconClean() {
  function addIcon() {
    if (document.getElementById('desk-epub-studio')) return;
    const allEls = Array.from(document.querySelectorAll('div, button'));
    const calcEl = allEls.find(el => {
      if (el.children.length > 3) return false;
      const txt = (el.textContent || '').trim();
      return (txt === 'Calculator' || txt === 'Calculatrice') && el.offsetParent !== null;
    });
    if (!calcEl || !calcEl.parentNode) return;
    const epubEl = calcEl.cloneNode(true);
    epubEl.id = 'desk-epub-studio';
    epubEl.removeAttribute('onclick');
    epubEl.removeAttribute('ondblclick');
    const children = epubEl.querySelectorAll('*');
    if (children.length >= 2) {
      children[0].textContent = '📖';
      children[children.length - 1].textContent = 'EPUB Studio';
      children[children.length - 1].removeAttribute('data-i18n');
    } else {
      epubEl.innerHTML = '<div style="font-size:2rem">📖</div><div>EPUB Studio</div>';
    }
    epubEl.addEventListener('dblclick', (e) => {
      e.preventDefault();
      e.stopPropagation();
      if (typeof openEpubEditor === 'function') openEpubEditor('home', '', '');
    });
    calcEl.insertAdjacentElement('afterend', epubEl);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', addIcon);
  else addIcon();
  setTimeout(addIcon, 300);
})();

</script>
</body>
</html>
