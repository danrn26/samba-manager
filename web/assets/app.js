const CSRF_TOKEN = window.APP_CONFIG.csrf;
const CUR_USER = window.APP_CONFIG.curUser;
const HOSTNAME = window.APP_CONFIG.hostname;
const DEFAULT_LANG = window.APP_CONFIG.defaultLang;
const IS_ADMIN = window.APP_CONFIG.isAdmin;
const INITIAL_FDATA = window.APP_CONFIG.initialFdata;
let adminStatusData = window.APP_CONFIG.adminStatusData;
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
    wg_disabled: 'Désactivé'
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
    wg_disabled: 'Disabled'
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
  try {
    const all = JSON.parse(localStorage.getItem(WIN_GEOM_KEY) || '{}');
    return all[key] || null;
  } catch (e) { return null; }
}

function saveWinGeom(key, winEl) {
  if (!key || !winEl || winEl.classList.contains('minimized')) return;
  try {
    const all = JSON.parse(localStorage.getItem(WIN_GEOM_KEY) || '{}');
    const isMax = winEl.classList.contains('maximized');
    const prev = all[key] || {};
    all[key] = isMax
      ? { ...prev, maximized: true }
      : {
          left: winEl.offsetLeft,
          top: winEl.offsetTop,
          width: winEl.offsetWidth,
          height: winEl.offsetHeight,
          maximized: false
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
  if (resizable && savedGeom?.maximized) {
    winEl.classList.add('maximized');
  }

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
    if (dragging) {
      dragging = false;
      saveWinGeom(geomKey, winEl);
    }
  };
  window.addEventListener('mousemove', onWinMove);
  window.addEventListener('mouseup', onWinUp);
  meta.cleanups.push(() => {
    window.removeEventListener('mousemove', onWinMove);
    window.removeEventListener('mouseup', onWinUp);
  });

  if (resizable) {
    winEl.addEventListener('mouseup', () => {
      if (!winEl.classList.contains('maximized')) {
        saveWinGeom(geomKey, winEl);
      }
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
function isTextEditable(name) {
  const ext = (String(name || '').split('.').pop() || '').toLowerCase();
  return TEXT_EXTS.has(ext);
}

function showToast(msg, kind = 'ok') {
  const el = document.getElementById('ajax-flash');
  el.className = 'desktop-toast ' + kind;
  el.textContent = (kind === 'ok' ? '✅ ' : '❌ ') + msg;
  el.style.display = 'block';
  clearTimeout(el._timer);
  el._timer = setTimeout(() => { el.style.display = 'none'; }, 4500);
}

/* ==================== NOTEPAD (FULL-FEATURED) ==================== */
let npOpenCurShare = 'home';
let npOpenCurPath = '';

function openNotepadWindow(fileInfo = null) {
  const singleton = fileInfo ? ('np_' + fileInfo.share + '::' + fileInfo.rel) : null;
  const initTitle = fileInfo ? fileInfo.name : t('np_untitled');
  const meta = createOSWindow({
    title: `${t('desk_notepad')} — ${initTitle}`,
    icon: '📝',
    width: 860,
    height: 590,
    type: 'notepad',
    singletonKey: singleton
  });
  if (meta.bodyEl.hasChildNodes()) {
    if (fileInfo && meta.npState) meta.npState.loadContent(fileInfo);
    return meta;
  }

  const tpl = document.getElementById('tpl-notepad-body');
  meta.bodyEl.appendChild(tpl.content.cloneNode(true));
  applyTranslations(meta.el);

  const b = meta.bodyEl;
  const editor = b.querySelector('.np-editor');
  const gutter = b.querySelector('.np-gutter');
  const pathLbl = b.querySelector('.np-path-lbl');
  const statsLbl = b.querySelector('.np-stats-lbl');
  const findBar = b.querySelector('.np-findbar');
  const findInp = b.querySelector('.np-find-inp');
  const replInp = b.querySelector('.np-repl-inp');
  const chkCase = b.querySelector('.np-find-case');
  const chkRegex = b.querySelector('.np-find-regex');
  const matchCnt = b.querySelector('.np-match-cnt');

  const st = {
    share: fileInfo ? fileInfo.share : null,
    shareLabel: fileInfo ? (fileInfo.share_label || fileInfo.share) : '',
    rel: fileInfo ? fileInfo.rel : null,
    name: initTitle,
    dirty: false,
    fontSize: 14,
    wrap: true,
    showNums: true,
    history: [''],
    histIdx: 0
  };

  const pushHistory = () => {
    if (st.history[st.histIdx] === editor.value) return;
    st.history = st.history.slice(0, st.histIdx + 1);
    st.history.push(editor.value);
    if (st.history.length > 80) st.history.shift();
    st.histIdx = st.history.length - 1;
  };

  const updateGutter = () => {
    const lines = editor.value.split('\n').length;
    let out = '';
    for (let i = 1; i <= lines; i++) out += i + '\n';
    gutter.textContent = out;
    gutter.scrollTop = editor.scrollTop;
  };

  const updateTitleAndStatus = () => {
    const mark = st.dirty ? ' •' : '';
    meta.titleEl.textContent = `${t('desk_notepad')} — ${st.name}${mark}`;
    meta.taskLabelEl.textContent = `${st.name}${mark}`;
    pathLbl.textContent = st.rel ? `${st.shareLabel || st.share} / ${st.rel}${mark}` : `${t('np_untitled')}${mark}`;

    const txt = editor.value;
    const pos = editor.selectionStart || 0;
    const selLen = Math.abs((editor.selectionEnd || 0) - pos);
    const before = txt.slice(0, pos);
    const curLine = before.split('\n').length;
    const curCol = pos - before.lastIndexOf('\n');
    const totalLines = txt ? txt.split('\n').length : 1;
    const words = txt.trim() ? txt.trim().split(/\s+/).length : 0;
    const selPart = selLen > 0 ? ` (${selLen} sel)` : '';
    statsLbl.textContent = `Ln ${curLine}/${totalLines}, Col ${curCol}${selPart} | ${words} mots | ${txt.length} car. | UTF-8`;
    updateGutter();
  };

  const buildFindRegex = (global = true) => {
    const q = findInp.value;
    if (!q) return null;
    const flags = (global ? 'g' : '') + (chkCase.checked ? '' : 'i');
    try {
      return new RegExp(chkRegex.checked ? q : q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), flags);
    } catch (e) {
      return null;
    }
  };

  const getAllMatches = () => {
    const re = buildFindRegex(true);
    if (!re) { matchCnt.textContent = ''; return []; }
    const res = [];
    let m;
    while ((m = re.exec(editor.value)) !== null) {
      if (m[0].length === 0) { re.lastIndex++; continue; }
      res.push([m.index, m.index + m[0].length]);
      if (res.length > 5000) break;
    }
    matchCnt.textContent = res.length ? `${res.length}` : '0';
    return res;
  };

  const findStep = (dir = 1) => {
    const matches = getAllMatches();
    if (!matches.length) return;
    const curPos = dir > 0 ? editor.selectionEnd : editor.selectionStart;
    let chosenIdx = -1;
    if (dir > 0) {
      chosenIdx = matches.findIndex(([s]) => s >= curPos);
      if (chosenIdx === -1) chosenIdx = 0;
    } else {
      for (let i = matches.length - 1; i >= 0; i--) {
        if (matches[i][1] <= curPos) { chosenIdx = i; break; }
      }
      if (chosenIdx === -1) chosenIdx = matches.length - 1;
    }
    const [s, e] = matches[chosenIdx];
    matchCnt.textContent = `${chosenIdx + 1}/${matches.length}`;
    editor.focus();
    editor.setSelectionRange(s, e);
    updateTitleAndStatus();
  };

  st.loadContent = (info) => {
    st.share = info.share;
    st.shareLabel = info.share_label || info.share;
    st.rel = info.rel;
    st.name = info.name;
    st.dirty = false;
    editor.value = info.content ?? '';
    st.history = [editor.value];
    st.histIdx = 0;
    updateTitleAndStatus();
  };

  st.saveCurrent = async () => {
    if (!st.share || !st.rel) {
      openNotepadSaveAsModal(meta);
      return;
    }
    const res = await postExplorerAction({
      action: 'ajax_write_file',
      share: st.share,
      item_rel: st.rel,
      content: editor.value
    });
    if (!res.ok) {
      showAjaxError(res.error || 'Save error');
    } else {
      st.dirty = false;
      st.name = res.name || st.name;
      st.rel = res.rel || st.rel;
      st.shareLabel = res.share_label || st.shareLabel;
      updateTitleAndStatus();
      showToast(t('np_saved_ok').replace(/^✅\s*/, ''), 'ok');
      reloadAllExplorerWindows();
    }
  };

  const replaceSelectionOrAll = (transformFn) => {
    pushHistory();
    const s = editor.selectionStart, e = editor.selectionEnd;
    if (s !== e) {
      const rep = transformFn(editor.value.slice(s, e));
      editor.value = editor.value.slice(0, s) + rep + editor.value.slice(e);
      editor.setSelectionRange(s, s + rep.length);
    } else {
      editor.value = transformFn(editor.value);
    }
    st.dirty = true;
    pushHistory();
    updateTitleAndStatus();
  };

  const duplicateCurrentLine = () => {
    pushHistory();
    const val = editor.value;
    const pos = editor.selectionStart;
    const ls = val.lastIndexOf('\n', pos - 1) + 1;
    let le = val.indexOf('\n', pos);
    if (le === -1) le = val.length;
    const lineTxt = val.slice(ls, le);
    editor.value = val.slice(0, le) + '\n' + lineTxt + val.slice(le);
    editor.setSelectionRange(le + 1, le + 1 + lineTxt.length);
    st.dirty = true;
    pushHistory();
    updateTitleAndStatus();
  };

  const insertDateTime = () => {
    pushHistory();
    const now = new Date();
    const str = now.toLocaleString(currentLang === 'en' ? 'en-GB' : 'fr-FR');
    const s = editor.selectionStart, e = editor.selectionEnd;
    editor.value = editor.value.slice(0, s) + str + editor.value.slice(e);
    editor.setSelectionRange(s + str.length, s + str.length);
    st.dirty = true;
    pushHistory();
    updateTitleAndStatus();
  };

  const gotoLinePrompt = () => {
    const total = editor.value.split('\n').length;
    const ans = prompt(`${t('np_goto')} (1 - ${total}) :`, '1');
    const n = parseInt(ans, 10);
    if (!n || n < 1) return;
    const lines = editor.value.split('\n');
    const target = Math.min(lines.length, n);
    let offset = 0;
    for (let i = 0; i < target - 1; i++) offset += lines[i].length + 1;
    editor.focus();
    editor.setSelectionRange(offset, offset + (lines[target - 1] || '').length);
    updateTitleAndStatus();
  };

  meta.npState = st;

  // Confirm unsaved changes on window close
  const closeBtn = meta.el.querySelector('.act-close');
  closeBtn.addEventListener('click', (e) => {
    if (st.dirty && !confirm(t('np_unsaved'))) {
      e.stopImmediatePropagation();
      e.preventDefault();
    }
  }, true);

  if (fileInfo) st.loadContent(fileInfo);
  else updateTitleAndStatus();

  editor.addEventListener('input', () => {
    st.dirty = true;
    pushHistory();
    updateTitleAndStatus();
    if (findBar.classList.contains('open')) getAllMatches();
  });
  editor.addEventListener('click', updateTitleAndStatus);
  editor.addEventListener('keyup', updateTitleAndStatus);
  editor.addEventListener('scroll', () => { gutter.scrollTop = editor.scrollTop; });

  editor.addEventListener('keydown', (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
      e.preventDefault();
      if (e.shiftKey) openNotepadSaveAsModal(meta);
      else st.saveCurrent();
    } else if ((e.ctrlKey || e.metaKey) && (e.key.toLowerCase() === 'f' || e.key.toLowerCase() === 'h')) {
      e.preventDefault();
      findBar.classList.add('open');
      findInp.focus(); findInp.select();
      getAllMatches();
    } else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'g') {
      e.preventDefault();
      gotoLinePrompt();
    } else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'd') {
      e.preventDefault();
      duplicateCurrentLine();
    } else if (e.key === 'F5') {
      e.preventDefault();
      insertDateTime();
    } else if (e.key === 'Tab') {
      e.preventDefault();
      pushHistory();
      const s = editor.selectionStart, end = editor.selectionEnd;
      if (e.shiftKey) {
        const ls = editor.value.lastIndexOf('\n', s - 1) + 1;
        if (editor.value.slice(ls, ls + 4) === '    ') {
          editor.value = editor.value.slice(0, ls) + editor.value.slice(ls + 4);
          editor.setSelectionRange(Math.max(ls, s - 4), Math.max(ls, end - 4));
        }
      } else {
        editor.value = editor.value.substring(0, s) + '    ' + editor.value.substring(end);
        editor.setSelectionRange(s + 4, s + 4);
      }
      st.dirty = true;
      pushHistory();
      updateTitleAndStatus();
    }
  });

  b.querySelector('.np-new').onclick = () => {
    if (st.dirty && !confirm(t('np_unsaved'))) return;
    st.share = null; st.shareLabel = ''; st.rel = null; st.name = t('np_untitled'); st.dirty = false;
    editor.value = '';
    st.history = ['']; st.histIdx = 0;
    updateTitleAndStatus();
    editor.focus();
  };
  b.querySelector('.np-open').onclick = () => openNotepadFilePicker(meta);
  b.querySelector('.np-save').onclick = () => st.saveCurrent();
  b.querySelector('.np-saveas').onclick = () => openNotepadSaveAsModal(meta);

  b.querySelector('.np-undo').onclick = () => {
    if (st.histIdx > 0) {
      st.histIdx--;
      editor.value = st.history[st.histIdx];
      st.dirty = true;
      updateTitleAndStatus();
    }
  };
  b.querySelector('.np-redo').onclick = () => {
    if (st.histIdx < st.history.length - 1) {
      st.histIdx++;
      editor.value = st.history[st.histIdx];
      st.dirty = true;
      updateTitleAndStatus();
    }
  };

  b.querySelector('.np-find-toggle').onclick = () => {
    findBar.classList.toggle('open');
    if (findBar.classList.contains('open')) { findInp.focus(); findInp.select(); getAllMatches(); }
  };
  b.querySelector('.np-find-close').onclick = () => findBar.classList.remove('open');
  findInp.addEventListener('input', getAllMatches);
  chkCase.addEventListener('change', getAllMatches);
  chkRegex.addEventListener('change', getAllMatches);
  findInp.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); findStep(e.shiftKey ? -1 : 1); } });

  b.querySelector('.np-find-next').onclick = () => findStep(1);
  b.querySelector('.np-find-prev').onclick = () => findStep(-1);
  b.querySelector('.np-repl-one').onclick = () => {
    const re = buildFindRegex(false);
    if (!re) return;
    const sel = editor.value.substring(editor.selectionStart, editor.selectionEnd);
    if (re.test(sel)) {
      pushHistory();
      const s = editor.selectionStart;
      editor.value = editor.value.substring(0, s) + replInp.value + editor.value.substring(editor.selectionEnd);
      editor.setSelectionRange(s, s + replInp.value.length);
      st.dirty = true;
      pushHistory();
      updateTitleAndStatus();
      getAllMatches();
    } else {
      findStep(1);
    }
  };
  b.querySelector('.np-repl-all').onclick = () => {
    const re = buildFindRegex(true);
    if (!re) return;
    pushHistory();
    editor.value = editor.value.replace(re, replInp.value);
    st.dirty = true;
    pushHistory();
    updateTitleAndStatus();
    getAllMatches();
  };

  b.querySelector('.np-goto').onclick = gotoLinePrompt;
  b.querySelector('.np-date').onclick = insertDateTime;
  b.querySelector('.np-upper').onclick = () => replaceSelectionOrAll(s => s.toUpperCase());
  b.querySelector('.np-lower').onclick = () => replaceSelectionOrAll(s => s.toLowerCase());
  b.querySelector('.np-sort').onclick = () => replaceSelectionOrAll(s => s.split('\n').sort((a, bL) => a.localeCompare(bL, currentLang, { numeric: true })).join('\n'));
  b.querySelector('.np-trim').onclick = () => replaceSelectionOrAll(s => s.split('\n').map(l => l.replace(/[ \t]+$/g, '')).join('\n'));
  b.querySelector('.np-dup').onclick = duplicateCurrentLine;

  b.querySelector('.np-nums-toggle').onclick = (e) => {
    st.showNums = !st.showNums;
    gutter.classList.toggle('hidden', !st.showNums);
    e.currentTarget.classList.toggle('active-toggle', st.showNums);
  };
  b.querySelector('.np-wrap-toggle').onclick = (e) => {
    st.wrap = !st.wrap;
    editor.classList.toggle('nowrap', !st.wrap);
    e.currentTarget.classList.toggle('active-toggle', st.wrap);
  };
  b.querySelector('.np-font-sel').onchange = (e) => {
    editor.classList.remove('sans', 'serif');
    if (e.target.value !== 'mono') editor.classList.add(e.target.value);
  };
  b.querySelector('.np-font-dec').onclick = () => {
    st.fontSize = Math.max(10, st.fontSize - 1);
    editor.style.fontSize = st.fontSize + 'px';
    gutter.style.fontSize = st.fontSize + 'px';
  };
  b.querySelector('.np-font-inc').onclick = () => {
    st.fontSize = Math.min(28, st.fontSize + 1);
    editor.style.fontSize = st.fontSize + 'px';
    gutter.style.fontSize = st.fontSize + 'px';
  };
  b.querySelector('.np-print').onclick = () => {
    const w = window.open('', '_blank', 'width=800,height=600');
    if (!w) return;
    w.document.write(`<pre style="font-family:monospace;white-space:pre-wrap;font-size:13px">${escHtml(editor.value)}</pre>`);
    w.document.close();
    w.print();
  };
  b.querySelector('.np-dl-local').onclick = () => {
    const blob = new Blob([editor.value], { type: 'text/plain;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = st.name.includes('.') ? st.name : (st.name + '.txt');
    a.click();
    URL.revokeObjectURL(url);
  };

  editor.focus();
  return meta;
}

function openNotepadFilePicker(meta) {
  document.getElementById('np-open-win-id').value = meta.id;
  const sel = document.getElementById('np-open-share');
  sel.innerHTML = '';
  const shares = (INITIAL_FDATA && INITIAL_FDATA.shares) || [{ key: 'home', label: `Home (${CUR_USER})` }, { key: 'public', label: 'Public' }];
  shares.forEach(s => {
    const opt = document.createElement('option');
    opt.value = s.key;
    opt.textContent = s.label;
    sel.appendChild(opt);
  });
  const initSh = (meta.npState && meta.npState.share) || 'home';
  sel.value = initSh;
  document.getElementById('np-open-up-btn').onclick = () => {
    if (!npOpenCurPath) return;
    const p = npOpenCurPath.split('/');
    p.pop();
    loadNpOpenBrowser(npOpenCurShare, p.join('/'));
  };
  openModal('modal-np-open');
  loadNpOpenBrowser(initSh, '');
}

async function loadNpOpenBrowser(share, path) {
  npOpenCurShare = share;
  npOpenCurPath = path;
  document.getElementById('np-open-curpath').textContent = `${share} / ${path}`;
  const listEl = document.getElementById('np-open-list');
  listEl.innerHTML = '<div style="padding:12px;color:var(--win-muted)">...</div>';
  try {
    const r = await fetch(`/?ajax_list=1&share=${encodeURIComponent(share)}&path=${encodeURIComponent(path)}`);
    const j = await r.json();
    if (!j.ok) { listEl.innerHTML = `<div style="padding:12px;color:var(--danger)">${escHtml(j.error || 'Error')}</div>`; return; }
    listEl.innerHTML = '';
    const entries = j.entries || [];
    if (!entries.length) {
      listEl.innerHTML = `<div style="padding:12px;color:var(--win-muted)">${escHtml(t('empty_dir'))}</div>`;
      return;
    }
    entries.forEach(ent => {
      const row = document.createElement('div');
      row.className = 'np-open-row';
      row.innerHTML = `<span>${getFileIcon(ent.name, ent.is_dir)} ${escHtml(ent.name)}</span><small style="color:var(--win-muted)">${ent.is_dir ? '' : formatBytes(ent.size)}</small>`;
      row.onclick = async () => {
        if (ent.is_dir) {
          loadNpOpenBrowser(share, ent.rel);
        } else {
          const winId = document.getElementById('np-open-win-id').value;
          const targetMeta = windowsRegistry.get(winId);
          const res = await postExplorerAction({ action: 'ajax_read_file', share, item_rel: ent.rel });
          closeModal('modal-np-open');
          if (!res.ok) { showAjaxError(res.error || 'Cannot open file'); return; }
          if (targetMeta && targetMeta.npState) targetMeta.npState.loadContent(res);
          else openNotepadWindow(res);
        }
      };
      listEl.appendChild(row);
    });
  } catch (e) {
    listEl.innerHTML = '<div style="padding:12px;color:var(--danger)">Network error</div>';
  }
}

async function openNotepadWithFile(share, rel, name) {
  const res = await postExplorerAction({ action: 'ajax_read_file', share, item_rel: rel });
  if (!res.ok) {
    showAjaxError(res.error || 'Cannot open file');
    return;
  }
  openNotepadWindow(res);
}

function openNotepadSaveAsModal(meta) {
  document.getElementById('saveas-win-id').value = meta.id;
  const sel = document.getElementById('saveas-share');
  sel.innerHTML = '';
  const shares = (INITIAL_FDATA && INITIAL_FDATA.shares) || [{ key: 'home', label: `Home (${CUR_USER})` }, { key: 'public', label: 'Public' }];
  shares.forEach(s => {
    const opt = document.createElement('option');
    opt.value = s.key;
    opt.textContent = s.label;
    sel.appendChild(opt);
  });
  const st = meta.npState;
  if (st.share) sel.value = st.share;
  document.getElementById('saveas-path').value = st.rel || (st.name === t('np_untitled') ? 'notes.txt' : st.name);
  openModal('modal-saveas');
}

async function submitNotepadSaveAs(e) {
  e.preventDefault();
  const winId = document.getElementById('saveas-win-id').value;
  const meta = windowsRegistry.get(winId);
  if (!meta || !meta.npState) { closeModal('modal-saveas'); return; }
  const share = document.getElementById('saveas-share').value;
  let rel = document.getElementById('saveas-path').value.trim();
  if (!rel) return;
  closeModal('modal-saveas');
  meta.npState.share = share;
  meta.npState.rel = rel;
  await meta.npState.saveCurrent();
}

function triggerOpenNotepadSelected() {
  const meta = getActiveExplorerMeta();
  if (!meta) return;
  const selList = getWindowSelectedList(meta);
  if (selList.length !== 1 || selList[0].is_dir) return;
  hideContextMenus();
  openNotepadWithFile(meta.explorerState.data.current_share || 'home', selList[0].rel, selList[0].name);
}

/* ==================== WIREGUARD USER & QR HELPERS ==================== */
function showWgConfigModal(wgData) {
  document.getElementById('wg-qr-title').textContent = `🔒 WireGuard — ${wgData.username} (${wgData.ip})`;
  const svgBox = document.getElementById('wg-qr-svg');
  if (wgData.qr_svg) {
    svgBox.innerHTML = wgData.qr_svg;
    svgBox.style.display = 'inline-flex';
  } else {
    svgBox.style.display = 'none';
  }
  document.getElementById('wg-qr-conf').textContent = wgData.config_text || '';
  document.getElementById('wg-qr-dl').href = `?download_wg=${encodeURIComponent(wgData.username)}`;
  openModal('modal-wg-qr');
}

function copyWgModalConf() {
  const txt = document.getElementById('wg-qr-conf').textContent;
  navigator.clipboard?.writeText(txt).then(() => showToast('Config copied / Copiée', 'ok'));
}

async function renderUserWireGuardBox(container) {
  if (!container) return;
  const res = await postExplorerAction({ action: 'ajax_wg_my_config' });
  if (!res.ok) {
    container.innerHTML = `<small style="color:var(--win-muted)">${escHtml(res.error || 'WireGuard unavailable')}</small>`;
    return;
  }
  const statusBadge = res.enabled
    ? `<span class="tag" style="border-color:var(--ok);color:var(--ok)">● ${escHtml(t('wg_active'))}</span>`
    : `<span class="tag" style="border-color:var(--danger);color:var(--danger)">● ${escHtml(t('wg_disabled'))}</span>`;

  container.innerHTML = `
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
      <div style="font-size:.83rem">
        ${statusBadge}
        <strong>IP VPN :</strong> ${escHtml(res.ip)} &nbsp;|&nbsp;
        <strong>Endpoint :</strong> ${escHtml(res.endpoint)}:${escHtml(res.port)}<br>
        <small style="color:var(--win-muted)">SMB VPN : \\\\${escHtml(res.server_ip)}\\Public &nbsp;•&nbsp; Web VPN : https://${escHtml(res.server_ip)}:8088</small>
      </div>
      <div class="act-row">
        <button type="button" class="btn-win sec" id="btn-user-wg-qr">📱 QR / Config</button>
        <a class="btn-win" href="?download_wg=1">⬇️ .conf</a>
      </div>
    </div>`;
  const qrBtn = container.querySelector('#btn-user-wg-qr');
  if (qrBtn) qrBtn.onclick = () => showWgConfigModal(res);
}

async function openAdminPeerQr(username) {
  const fd = new FormData();
  fd.append('csrf', CSRF_TOKEN);
  fd.append('action', 'ajax_admin');
  fd.append('sub_action', 'wg_peer_config');
  fd.append('user', username);
  const r = await fetch('/', { method: 'POST', body: fd });
  const j = await r.json();
  if (!j.ok) { showToast(j.error || 'Error', 'err'); return; }
  showWgConfigModal(j);
}

/* ==================== UNIFIED ADMIN HUB (AJAX, PERSISTENT WINDOW) ==================== */
function openAdminWindow(initialTab = 'users') {
  if (!IS_ADMIN) return;
  const meta = createOSWindow({
    title: t('desk_admin'),
    icon: '🛡️',
    width: 1100,
    height: 690,
    type: 'admin',
    singletonKey: 'admin_hub'
  });
  if (!meta.bodyEl.hasChildNodes()) {
    const tpl = document.getElementById('tpl-admin-hub');
    if (tpl) meta.bodyEl.appendChild(tpl.content.cloneNode(true));
    meta.adminActiveTab = initialTab;
    meta.bodyEl.querySelectorAll('.admin-tab-btn').forEach(btn => {
      btn.onclick = () => {
        meta.adminActiveTab = btn.dataset.atab;
        renderAdminHub(meta);
      };
    });
    meta.bodyEl.querySelector('.admin-refresh-btn').onclick = () => refreshAdminStatus(meta);
  } else if (initialTab) {
    meta.adminActiveTab = initialTab;
  }
  applyTranslations(meta.el);
  renderAdminHub(meta);
}

async function refreshAdminStatus(meta) {
  const busy = meta && meta.bodyEl.querySelector('.admin-busy-bar');
  if (busy) busy.style.display = 'block';
  try {
    const r = await fetch('/?ajax_admin_status=1');
    const j = await r.json();
    if (j.ok && j.status) {
      adminStatusData = j.status;
      if (meta) renderAdminHub(meta);
    } else {
      showToast(j.error || 'Error', 'err');
    }
  } catch (e) {
    showToast('Network error', 'err');
  } finally {
    if (busy) busy.style.display = 'none';
  }
}

async function submitAdminAction(payloadObj) {
  const meta = Array.from(windowsRegistry.values()).find(m => m.type === 'admin');
  const busy = meta && meta.bodyEl.querySelector('.admin-busy-bar');
  if (busy) busy.style.display = 'block';
  try {
    const fd = new FormData();
    fd.append('csrf', CSRF_TOKEN);
    fd.append('action', 'ajax_admin');
    for (const [k, v] of Object.entries(payloadObj)) {
      if (Array.isArray(v)) {
        v.forEach(item => fd.append(k + '[]', item));
      } else {
        fd.append(k, v);
      }
    }
    const resp = await fetch('/', { method: 'POST', body: fd });
    const res = await resp.json();
    if (res.status) adminStatusData = res.status;
    if (res.ok) {
      showToast(res.message || 'OK', 'ok');
    } else {
      showToast(res.error || 'Error', 'err');
    }
    if (meta) renderAdminHub(meta);
    reloadAllExplorerWindows();
  } catch (e) {
    showToast('Network error', 'err');
  } finally {
    if (busy) busy.style.display = 'none';
  }
}

function handleAdminForm(e, formEl) {
  e.preventDefault();
  const payload = {};
  const fd = new FormData(formEl);
  for (const [k, v] of fd.entries()) {
    if (k.endsWith('[]')) {
      const cleanK = k.slice(0, -2);
      if (!payload[cleanK]) payload[cleanK] = [];
      payload[cleanK].push(v);
    } else {
      payload[k] = v;
    }
  }
  submitAdminAction(payload);
}

function renderAdminHub(meta) {
  const b = meta.bodyEl;
  const tab = meta.adminActiveTab || 'users';
  meta.titleEl.textContent = `${t('desk_admin')} — ${t('tab_' + tab)}`;
  meta.taskLabelEl.textContent = t('desk_admin');

  b.querySelectorAll('.admin-tab-btn').forEach(btn => {
    btn.classList.toggle('active', btn.dataset.atab === tab);
  });

  const d = adminStatusData || {};
  const box = b.querySelector('.admin-tab-content');
  const dataPath = d.disk?.path || '/data';
  const diskPct = parseInt(d.disk?.used_pct || 0, 10);
  const bdiskPct = parseInt(d.backup_disk?.used_pct || 0, 10);
  const users = d.users || [];
  const groups = d.groups || [];
  const backups = d.backups || [];
  const logs = d.logs || [];
  const mounts = d.mounts || [];
  const wg = d.wireguard || {};

  const kpiHtml = `
    <div class="kpi-grid">
      <div class="kpi"><span>${escHtml(t('kpi_users'))}</span><strong>${users.length}</strong></div>
      <div class="kpi"><span>${escHtml(t('kpi_groups'))}</span><strong>${groups.length}</strong></div>
      <div class="kpi"><span>${escHtml(t('kpi_backups'))}</span><strong>${backups.length}</strong></div>
      <div class="kpi">
        <span>${escHtml(t('kpi_disk'))} (${escHtml(dataPath)})</span>
        <strong>${escHtml((d.disk?.used_gb ?? 0) + ' / ' + (d.disk?.total_gb ?? 0) + ' GB (' + diskPct + '%)')}</strong>
        <div class="bar ${diskPct >= 95 ? 'crit' : (diskPct >= 80 ? 'warn' : '')}"><div style="width:${diskPct}%"></div></div>
      </div>
    </div>`;

  if (tab === 'users') {
    const rows = users.map(u => {
      const slug = u.name.replace(/[^a-zA-Z0-9_-]/g, '_');
      const curQ = Math.round((u.hard_kb || 0) / 1048576);
      const usedGb = ((u.used_kb || 0) / 1048576).toFixed(2);
      const pct = u.hard_kb > 0 ? Math.min(100, Math.round((u.used_kb / u.hard_kb) * 100)) : 0;
      const gTags = (u.groups || []).length ? u.groups.map(g => `<span class="tag">${escHtml(g)}</span>`).join('') : '-';
      const presetsHtml = QUOTA_PRESETS.map(([v, l]) => `<button type="button" class="preset-btn" onclick="setSiblingInputVal(this, ${v})">${l}</button>`).join('');
      return `<tr>
        <td><strong>${escHtml(u.name)}</strong></td>
        <td>
          <small>${u.hard_kb > 0 ? `${usedGb} / ${curQ} GB (${pct}%)` : `${usedGb} GB / ∞`}</small>
          ${u.hard_kb > 0 ? `<div class="bar ${pct>=95?'crit':(pct>=80?'warn':'')}"><div style="width:${pct}%"></div></div>` : ''}
          <div style="margin-top:4px">${gTags}</div>
        </td>
        <td>
          <div class="act-row">
            <button type="button" class="btn-win sec" onclick="toggleDrawer(this, 'u-quota-${slug}')">Quota</button>
            <button type="button" class="btn-win sec" onclick="toggleDrawer(this, 'u-pass-${slug}')">Password</button>
            <button type="button" class="btn-win sec" onclick="openAdminPeerQr(${JSON.stringify(u.name)})">🔒 VPN</button>
            <button type="button" class="btn-win danger" onclick="toggleDrawer(this, 'u-del-${slug}')">${escHtml(t('cmd_del'))}</button>
          </div>
          <div class="drawer drawer-u-quota-${slug}">
            <div class="preset-grid">${presetsHtml}</div>
            <form onsubmit="handleAdminForm(event, this)" class="act-row">
              <input type="hidden" name="sub_action" value="user_quota">
              <input type="hidden" name="user" value="${escHtml(u.name)}">
              <input type="number" name="quota" min="0" value="${curQ}" class="w-num">
              <button type="submit" class="btn-win">${escHtml(t('btn_apply'))}</button>
            </form>
          </div>
          <div class="drawer drawer-u-pass-${slug}">
            <form onsubmit="handleAdminForm(event, this)" class="act-row">
              <input type="hidden" name="sub_action" value="passwd">
              <input type="hidden" name="user" value="${escHtml(u.name)}">
              <input type="password" name="pass" placeholder="New password" required class="w-pass">
              <button type="submit" class="btn-win">${escHtml(t('btn_save'))}</button>
            </form>
          </div>
          <div class="drawer danger-box drawer-u-del-${slug}">
            <form onsubmit="handleAdminForm(event, this)" class="act-stack">
              <input type="hidden" name="sub_action" value="del_user">
              <input type="hidden" name="user" value="${escHtml(u.name)}">
              <label style="font-size:.82rem;color:var(--danger);display:flex;align-items:center;gap:6px;cursor:pointer">
                <input type="checkbox" name="del_dir" value="1"> ${escHtml(dataPath)}/users/${escHtml(u.name)}
              </label>
              <div class="act-row"><button type="submit" class="btn-win danger">${escHtml(t('btn_confirm'))}</button></div>
            </form>
          </div>
        </td>
      </tr>`;
    }).join('');

    box.innerHTML = `${kpiHtml}
      <div class="card">
        <div class="card-header"><h2>${escHtml(t('adm_users_h'))}</h2></div>
        <form onsubmit="handleAdminForm(event, this)" class="add-bar">
          <input type="hidden" name="sub_action" value="add_user">
          <input type="text" name="user" placeholder="Username" required pattern="[a-zA-Z0-9._-]+">
          <input type="password" name="pass" placeholder="Password" required>
          <input type="number" name="quota" placeholder="GB" min="0" value="0">
          <button type="submit" class="btn-win">${escHtml(t('btn_add'))}</button>
        </form>
        <table class="win-table">
          <colgroup><col style="width:20%"><col style="width:30%"><col style="width:50%"></colgroup>
          <thead><tr><th>${escHtml(t('th_account'))}</th><th>${escHtml(t('th_qg'))}</th><th>${escHtml(t('th_mgmt'))}</th></tr></thead>
          <tbody>${rows}</tbody>
        </table>
      </div>
      <div class="card">
        <div class="card-header"><h2>${escHtml(t('adm_adm_h'))}</h2></div>
        <form onsubmit="handleAdminForm(event, this)" class="act-row">
          <input type="hidden" name="sub_action" value="set_admins">
          <input type="text" name="admin_users" value="${escHtml((d.admin_users || [CUR_USER]).join(', '))}" required style="flex:1">
          <button type="submit" class="btn-win">${escHtml(t('btn_save'))}</button>
        </form>
      </div>`;
  } else if (tab === 'groups') {
    const rows = groups.map(g => {
      const slug = g.name.replace(/[^a-zA-Z0-9_-]/g, '_');
      const curQ = Math.round((g.hard_kb || 0) / 1048576);
      const usedGb = ((g.used_kb || 0) / 1048576).toFixed(2);
      const pct = g.hard_kb > 0 ? Math.min(100, Math.round((g.used_kb / g.hard_kb) * 100)) : 0;
      const mems = g.members || [];
      const presetsHtml = QUOTA_PRESETS.map(([v, l]) => `<button type="button" class="preset-btn" onclick="setSiblingInputVal(this, ${v})">${l}</button>`).join('');
      const chipsHtml = users.map(u => {
        const isM = mems.includes(u.name);
        return `<form onsubmit="handleAdminForm(event, this)" style="display:inline">
          <input type="hidden" name="sub_action" value="group_member">
          <input type="hidden" name="mode" value="${isM ? 'del' : 'add'}">
          <input type="hidden" name="group" value="${escHtml(g.name)}">
          <input type="hidden" name="user" value="${escHtml(u.name)}">
          <button type="submit" class="member-chip ${isM ? 'in-group' : ''}"><span>${escHtml(u.name)}</span><span>${isM ? '×' : '+'}</span></button>
        </form>`;
      }).join('');
      return `<tr>
        <td>
          <strong>${escHtml(g.name)}</strong><br>
          <small style="color:var(--win-muted)">\\\\${escHtml(HOSTNAME)}\\${escHtml(g.name)}</small><br>
          <small>${g.hard_kb > 0 ? `${usedGb} / ${curQ} GB (${pct}%)` : `${usedGb} GB / ∞`}</small>
          ${g.hard_kb > 0 ? `<div class="bar ${pct>=95?'crit':(pct>=80?'warn':'')}"><div style="width:${pct}%"></div></div>` : ''}
        </td>
        <td>
          <span class="tip-badge">👥 ${mems.length}${mems.length ? `<span class="tip-box">${escHtml(mems.join(', '))}</span>` : ''}</span>
        </td>
        <td>
          <div class="act-row">
            <button type="button" class="btn-win sec" onclick="toggleDrawer(this, 'g-mem-${slug}')">${escHtml(t('th_members'))}</button>
            <button type="button" class="btn-win sec" onclick="toggleDrawer(this, 'g-quota-${slug}')">Quota</button>
            <button type="button" class="btn-win danger" onclick="toggleDrawer(this, 'g-del-${slug}')">${escHtml(t('cmd_del'))}</button>
          </div>
          <div class="drawer drawer-g-mem-${slug}"><div class="member-chip-list">${chipsHtml}</div></div>
          <div class="drawer drawer-g-quota-${slug}">
            <div class="preset-grid">${presetsHtml}</div>
            <form onsubmit="handleAdminForm(event, this)" class="act-row">
              <input type="hidden" name="sub_action" value="group_quota">
              <input type="hidden" name="group" value="${escHtml(g.name)}">
              <input type="number" name="quota" min="0" value="${curQ}" class="w-num">
              <button type="submit" class="btn-win">${escHtml(t('btn_apply'))}</button>
            </form>
          </div>
          <div class="drawer danger-box drawer-g-del-${slug}">
            <form onsubmit="handleAdminForm(event, this)" class="act-stack">
              <input type="hidden" name="sub_action" value="del_group">
              <input type="hidden" name="group" value="${escHtml(g.name)}">
              <label style="font-size:.82rem;color:var(--danger);display:flex;align-items:center;gap:6px;cursor:pointer">
                <input type="checkbox" name="del_dir" value="1"> ${escHtml(dataPath)}/groups/${escHtml(g.name)}
              </label>
              <div class="act-row"><button type="submit" class="btn-win danger">${escHtml(t('btn_confirm'))}</button></div>
            </form>
          </div>
        </td>
      </tr>`;
    }).join('');

    box.innerHTML = `${kpiHtml}
      <div class="card">
        <div class="card-header"><h2>${escHtml(t('adm_groups_h'))}</h2></div>
        <form onsubmit="handleAdminForm(event, this)" class="add-bar group-bar">
          <input type="hidden" name="sub_action" value="add_group">
          <input type="text" name="group" placeholder="Group name" required pattern="[a-zA-Z0-9_-]+">
          <input type="number" name="quota" placeholder="GB" min="0" value="0">
          <button type="submit" class="btn-win">${escHtml(t('btn_create'))}</button>
        </form>
        <table class="win-table">
          <colgroup><col style="width:32%"><col style="width:20%"><col style="width:48%"></colgroup>
          <thead><tr><th>${escHtml(t('th_group'))}</th><th>${escHtml(t('th_members'))}</th><th>${escHtml(t('th_mgmt'))}</th></tr></thead>
          <tbody>${rows}</tbody>
        </table>
      </div>`;
  } else if (tab === 'backups') {
    const rows = backups.map(bk => {
      const bId = parseInt(bk.id, 10);
      const uList = bk.saved_users || [];
      const gList = bk.saved_groups || [];
      const uBtns = uList.map(su => `<form onsubmit="handleAdminForm(event, this)" style="display:inline"><input type="hidden" name="sub_action" value="restore"><input type="hidden" name="backup_id" value="${bId}"><input type="hidden" name="restore_scope" value="user:${escHtml(su)}"><button type="submit" class="restore-item-btn">👤 ${escHtml(su)}</button></form>`).join('');
      const gBtns = gList.map(sg => `<form onsubmit="handleAdminForm(event, this)" style="display:inline"><input type="hidden" name="sub_action" value="restore"><input type="hidden" name="backup_id" value="${bId}"><input type="hidden" name="restore_scope" value="group:${escHtml(sg)}"><button type="submit" class="restore-item-btn">👥 ${escHtml(sg)}</button></form>`).join('');
      return `<tr>
        <td><strong>${escHtml(bk.name)}</strong><br><small style="color:var(--win-muted)">${escHtml(bk.snap_base || '')}</small></td>
        <td><span class="tag ${bk.is_auto ? 'plan' : ''}">${escHtml(bk.is_auto ? t('bkp_auto') : t('bkp_man'))}</span></td>
        <td>
          <span class="tip-badge">👤 ${uList.length}${uList.length ? `<span class="tip-box">${escHtml(uList.join(', '))}</span>` : ''}</span>
          <span class="tip-badge">👥 ${gList.length}${gList.length ? `<span class="tip-box">${escHtml(gList.join(', '))}</span>` : ''}</span>
        </td>
        <td><small>Conf: ${escHtml(bk.conf_kb)} KB<br>Data: ${escHtml(bk.data_size)}</small></td>
        <td>
          <div class="act-stack">
            <div class="act-row">
              <form onsubmit="handleAdminForm(event, this)" style="display:inline">
                <input type="hidden" name="sub_action" value="restore"><input type="hidden" name="backup_id" value="${bId}"><input type="hidden" name="restore_scope" value="all">
                <button type="submit" class="btn-win">${escHtml(t('btn_rest_all'))}</button>
              </form>
              <button type="button" class="btn-win sec" onclick="toggleDrawer(this, 'b-users-${bId}')">${escHtml(t('btn_user'))}</button>
              <button type="button" class="btn-win sec" onclick="toggleDrawer(this, 'b-shares-${bId}')">${escHtml(t('btn_share'))}</button>
            </div>
            <div class="drawer drawer-b-users-${bId}"><div class="restore-list">${uBtns}</div></div>
            <div class="drawer drawer-b-shares-${bId}">
              <div class="restore-list">
                <form onsubmit="handleAdminForm(event, this)" style="display:inline">
                  <input type="hidden" name="sub_action" value="restore"><input type="hidden" name="backup_id" value="${bId}"><input type="hidden" name="restore_scope" value="public">
                  <button type="submit" class="restore-item-btn">🌐 Public</button>
                </form>
                ${gBtns}
              </div>
            </div>
            <div class="act-row">
              <a class="btn-win sec" href="?download_id=${bId}">Conf (.tar.gz)</a>
              <form onsubmit="handleAdminForm(event, this)" style="display:inline">
                <input type="hidden" name="sub_action" value="del_backup"><input type="hidden" name="backup_id" value="${bId}">
                <button type="submit" class="btn-win danger">${escHtml(t('cmd_del'))}</button>
              </form>
            </div>
          </div>
        </td>
      </tr>`;
    }).join('');

    box.innerHTML = `
      <div class="card">
        <div class="card-header">
          <div>
            <h2>${escHtml(t('adm_bkp_h'))}</h2>
            <small style="color:var(--win-muted)">Path: <strong>${escHtml(d.backup_disk?.path || '/mnt/backup-data')}</strong></small>
          </div>
          <form onsubmit="handleAdminForm(event, this)">
            <input type="hidden" name="sub_action" value="backup_manual">
            <button type="submit" class="btn-win">${escHtml(t('btn_bkp_now'))}</button>
          </form>
        </div>
        <table class="win-table">
          <colgroup><col style="width:24%"><col style="width:11%"><col style="width:20%"><col style="width:12%"><col style="width:33%"></colgroup>
          <thead><tr><th>${escHtml(t('th_bkp'))}</th><th>Type</th><th>${escHtml(t('th_inc'))}</th><th>${escHtml(t('col_size'))}</th><th>${escHtml(t('th_rest'))}</th></tr></thead>
          <tbody>${rows}</tbody>
        </table>
      </div>`;
  } else if (tab === 'schedule') {
    const curDays = (d.schedule?.days || '*') === '*' ? WEEK_DAYS.map(x => x[0]) : String(d.schedule.days).split(',');
    const dayChecks = WEEK_DAYS.map(([en, lbl]) => `<label class="day-chk"><input type="checkbox" name="sched_days[]" value="${en}" ${curDays.includes(en) ? 'checked' : ''}> ${lbl}</label>`).join('');
    const logRows = logs.map(l => `<tr>
      <td><small style="color:var(--win-muted)">${escHtml(l.dt)}</small></td>
      <td><span class="tag">${escHtml(l.action)}</span></td>
      <td><strong>${escHtml(l.target)}</strong></td>
      <td>${escHtml(l.details)}</td>
    </tr>`).join('');

    box.innerHTML = `
      <div class="two-col">
        <div class="card">
          <div class="card-header"><h2>${escHtml(t('adm_sch_h'))}</h2></div>
          <form onsubmit="handleAdminForm(event, this)">
            <input type="hidden" name="sub_action" value="set_schedule">
            <div class="day-grid">${dayChecks}</div>
            <div class="act-row" style="margin-top:12px">
              <input type="time" name="sched_time" value="${escHtml(d.schedule?.time || '02:30')}" required style="width:120px">
              <button type="submit" class="btn-win">${escHtml(t('btn_save'))}</button>
            </div>
          </form>
        </div>
        <div class="card">
          <div class="card-header"><h2>${escHtml(t('adm_ret_h'))}</h2></div>
          <form onsubmit="handleAdminForm(event, this)" class="act-row">
            <input type="hidden" name="sub_action" value="set_retention">
            <label style="font-size:.86rem">${escHtml(t('lbl_ret'))}</label>
            <input type="number" name="count" min="1" max="500" value="${parseInt(d.retention?.count || 10, 10)}" class="w-num">
            <button type="submit" class="btn-win">${escHtml(t('btn_apply'))}</button>
          </form>
        </div>
      </div>
      <div class="card">
        <div class="card-header"><h2>${escHtml(t('adm_log_h'))}</h2></div>
        <table class="win-table">
          <colgroup><col style="width:18%"><col style="width:18%"><col style="width:22%"><col style="width:42%"></colgroup>
          <thead><tr><th>Date</th><th>Action</th><th>${escHtml(t('th_target'))}</th><th>${escHtml(t('th_details'))}</th></tr></thead>
          <tbody>${logRows}</tbody>
        </table>
      </div>`;
  } else if (tab === 'disk') {
    const mountRows = mounts.map(m => {
      const base = m.mount === '/' ? '/mnt' : m.mount.replace(/\/+$/, '');
      const sugData = m.mount === '/' ? '/data' : (base + '/samba-data');
      const sugBkp = base + '/samba-backups';
      return `<tr>
        <td><strong>${escHtml(m.mount)}</strong><br><small style="color:var(--win-muted)">${escHtml(m.device)}</small></td>
        <td>
          <small>${m.used_gb} / ${m.total_gb} GB (${m.used_pct}%) — Free: ${m.free_gb} GB</small>
          <div class="bar ${m.used_pct>=95?'crit':(m.used_pct>=80?'warn':'')}"><div style="width:${m.used_pct}%"></div></div>
        </td>
        <td style="text-align:right">
          <div class="act-row" style="justify-content:flex-end">
            <button type="button" class="btn-win sec" onclick="pickDataMountPath(${JSON.stringify(sugData)})">${escHtml(t('disk_use_data'))}</button>
            <button type="button" class="btn-win sec" onclick="pickBackupMountPath(${JSON.stringify(sugBkp)})">${escHtml(t('disk_use_bkp'))}</button>
          </div>
        </td>
      </tr>`;
    }).join('');

    box.innerHTML = `
      <div class="two-col">
        <div class="card">
          <div class="card-header"><h2>${escHtml(t('disk_data_h'))}</h2></div>
          <div style="margin-bottom:10px">
            <small style="color:var(--win-muted)">${escHtml(t('disk_data_cur'))}: <strong>${escHtml(dataPath)}</strong> (mount: ${escHtml(d.disk?.mount || '/')})</small><br>
            <small style="color:var(--win-muted)">${escHtml((d.disk?.used_gb ?? 0) + ' / ' + (d.disk?.total_gb ?? 0) + ' GB (' + diskPct + '%) — Free: ' + (d.disk?.free_gb ?? 0) + ' GB')}</small>
            <div class="bar ${diskPct >= 95 ? 'crit' : (diskPct >= 80 ? 'warn' : '')}"><div style="width:${diskPct}%"></div></div>
          </div>
          <form onsubmit="handleAdminForm(event, this)" class="act-stack">
            <input type="hidden" name="sub_action" value="set_data_dir">
            <input type="text" id="inp-admin-data-dir" name="data_dir" value="${escHtml(dataPath)}" required>
            <label style="font-size:.82rem;display:flex;align-items:center;gap:6px;cursor:pointer;margin-top:4px">
              <input type="checkbox" name="move_data" value="1">
              <span>${escHtml(t('disk_data_move_chk'))}</span>
            </label>
            <div class="act-row" style="margin-top:6px">
              <button type="submit" class="btn-win">${escHtml(t('btn_apply'))}</button>
            </div>
          </form>
        </div>

        <div class="card">
          <div class="card-header"><h2>${escHtml(t('adm_dsk_h'))}</h2></div>
          <div style="margin-bottom:10px">
            <small style="color:var(--win-muted)">${escHtml(t('disk_cur_path'))}: <strong>${escHtml(d.backup_disk?.path || '/mnt/backup-data')}</strong> (mount: ${escHtml(d.backup_disk?.mount || '/')})</small><br>
            <small style="color:var(--win-muted)">${escHtml((d.backup_disk?.used_gb ?? 0) + ' / ' + (d.backup_disk?.total_gb ?? 0) + ' GB (' + bdiskPct + '%)')}</small>
            <div class="bar ${bdiskPct >= 95 ? 'crit' : (bdiskPct >= 80 ? 'warn' : '')}"><div style="width:${bdiskPct}%"></div></div>
          </div>
          <form onsubmit="handleAdminForm(event, this)" class="act-stack">
            <input type="hidden" name="sub_action" value="set_backup_dir">
            <input type="text" id="inp-admin-backup-dir" name="backup_dir" value="${escHtml(d.backup_disk?.path || '/mnt/backup-data')}" required>
            <label style="font-size:.82rem;display:flex;align-items:center;gap:6px;cursor:pointer;margin-top:4px">
              <input type="checkbox" name="move_backups" value="1">
              <span>${escHtml(t('disk_move_chk'))}</span>
            </label>
            <div class="act-row" style="margin-top:6px">
              <button type="submit" class="btn-win">${escHtml(t('btn_apply'))}</button>
            </div>
          </form>
        </div>
      </div>
      <div class="card">
        <div class="card-header"><h2>${escHtml(t('disk_mounts_h'))}</h2></div>
        <table class="win-table">
          <colgroup><col style="width:28%"><col style="width:44%"><col style="width:28%"></colgroup>
          <thead><tr><th>Mount / Device</th><th>${escHtml(t('col_size'))}</th><th></th></tr></thead>
          <tbody>${mountRows}</tbody>
        </table>
      </div>`;
  } else if (tab === 'vpn') {
    const peers = wg.peers || [];
    const subnet = wg.subnet || '10.66.66';
    const splitVal = `${subnet}.0/24`;
    const peerRows = peers.map(p => {
      const online = p.handshake && (Math.floor(Date.now() / 1000) - p.handshake) < 180;
      const hsTxt = p.handshake ? new Date(p.handshake * 1000).toLocaleTimeString(currentLang === 'en' ? 'en-GB' : 'fr-FR') : '—';
      return `<tr>
        <td><strong>${escHtml(p.username)}</strong></td>
        <td><code>${escHtml(p.ip)}</code></td>
        <td>
          <span class="tag" style="border-color:${p.enabled ? (online ? 'var(--ok)' : 'var(--win-accent)') : 'var(--danger)'};color:${p.enabled ? (online ? 'var(--ok)' : 'var(--win-text)') : 'var(--danger)'}">
            ${p.enabled ? (online ? '● Online' : escHtml(t('wg_active'))) : escHtml(t('wg_disabled'))}
          </span><br>
          <small style="color:var(--win-muted)">HS: ${escHtml(hsTxt)} | ↓${formatBytes(p.rx)} ↑${formatBytes(p.tx)}</small>
        </td>
        <td>
          <div class="act-row">
            <button type="button" class="btn-win sec" onclick="openAdminPeerQr(${JSON.stringify(p.username)})">📱 QR</button>
            <a class="btn-win sec" href="?download_wg=${encodeURIComponent(p.username)}">⬇️ .conf</a>
            <form onsubmit="handleAdminForm(event, this)" style="display:inline">
              <input type="hidden" name="sub_action" value="wg_toggle">
              <input type="hidden" name="user" value="${escHtml(p.username)}">
              <input type="hidden" name="enabled" value="${p.enabled ? '0' : '1'}">
              <button type="submit" class="btn-win sec">${p.enabled ? '⏸' : '▶'}</button>
            </form>
            <form onsubmit="handleAdminForm(event, this)" style="display:inline">
              <input type="hidden" name="sub_action" value="wg_regen">
              <input type="hidden" name="user" value="${escHtml(p.username)}">
              <button type="submit" class="btn-win danger" title="${escHtml(t('wg_regen'))}">🔑</button>
            </form>
          </div>
        </td>
      </tr>`;
    }).join('');

    box.innerHTML = `
      <div class="card">
        <div class="card-header">
          <div>
            <h2>🔒 ${escHtml(t('wg_srv_h'))}</h2>
            <small style="color:var(--win-muted)">Interface: <strong>wg0</strong> (${escHtml(wg.server_ip || '10.66.66.1')}/24) — Status: <strong style="color:${wg.active ? 'var(--ok)' : 'var(--danger)'}">${wg.active ? 'ACTIVE' : 'OFF'}</strong></small>
          </div>
        </div>
        <form onsubmit="handleAdminForm(event, this)" class="act-stack">
          <input type="hidden" name="sub_action" value="wg_settings">
          <div class="two-col">
            <div>
              <small style="color:var(--win-muted)">Endpoint (Public IP / Domain)</small>
              <input type="text" name="wg_endpoint" value="${escHtml(wg.endpoint || '')}" required>
            </div>
            <div>
              <small style="color:var(--win-muted)">UDP Port</small>
              <input type="number" name="wg_port" min="1" max="65535" value="${escHtml(wg.port || '51820')}" required>
            </div>
            <div>
              <small style="color:var(--win-muted)">AllowedIPs</small>
              <input type="text" id="inp-wg-allowed" name="wg_allowed_ips" value="${escHtml(wg.allowed_ips || splitVal)}" required>
              <div class="preset-grid" style="margin-top:4px">
                <button type="button" class="preset-btn" onclick="document.getElementById('inp-wg-allowed').value=${JSON.stringify(splitVal)}">${escHtml(t('wg_split'))}</button>
                <button type="button" class="preset-btn" onclick="document.getElementById('inp-wg-allowed').value='0.0.0.0/0'">${escHtml(t('wg_full'))}</button>
              </div>
            </div>
            <div>
              <small style="color:var(--win-muted)">DNS (Full tunnel)</small>
              <input type="text" name="wg_dns" value="${escHtml(wg.dns || '1.1.1.1')}">
            </div>
          </div>
          <div class="act-row" style="margin-top:6px">
            <button type="submit" class="btn-win">${escHtml(t('btn_save'))}</button>
          </div>
        </form>
      </div>
      <div class="card">
        <div class="card-header"><h2>${escHtml(t('wg_peers_h'))}</h2></div>
        <table class="win-table">
          <colgroup><col style="width:18%"><col style="width:16%"><col style="width:30%"><col style="width:36%"></colgroup>
          <thead><tr><th>${escHtml(t('th_account'))}</th><th>IP VPN</th><th>Status / Traffic</th><th>${escHtml(t('th_mgmt'))}</th></tr></thead>
          <tbody>${peerRows}</tbody>
        </table>
      </div>`;
  }
}

function pickDataMountPath(pathStr) {
  const inp = document.getElementById('inp-admin-data-dir');
  if (inp) { inp.value = pathStr; inp.focus(); }
}
function pickBackupMountPath(pathStr) {
  const inp = document.getElementById('inp-admin-backup-dir');
  if (inp) { inp.value = pathStr; inp.focus(); }
}
function openExplorerWindow(initialShare = 'home', initialPath = '', initialTitle = null, useInitialCache = false) {
  const title = initialTitle || (initialPath ? initialPath.split('/').pop() : (initialShare === 'public' ? 'Public' : `Home (${CUR_USER})`));
  const meta = createOSWindow({
    title: `${t('desk_explorer')} — ${title}`,
    icon: '📁',
    width: 960,
    height: 610,
    type: 'explorer'
  });

  const tpl = document.getElementById('tpl-explorer-body');
  meta.bodyEl.appendChild(tpl.content.cloneNode(true));
  applyTranslations(meta.el);

  const firstTabId = 'tab_' + Date.now() + '_' + Math.floor(Math.random() * 1000);
  const state = {
    tabs: [{ id: firstTabId, share: initialShare, path: initialPath, title }],
    activeTabId: firstTabId,
    data: useInitialCache ? INITIAL_FDATA : { current_share: initialShare, rel_path: initialPath, entries: [] },
    renderedEntries: [],
    selectedRels: new Set(),
    lastSelectedIndex: -1,
    sortField: localStorage.getItem('win_explorer_sort_field') || 'name',
    sortDir: localStorage.getItem('win_explorer_sort_dir') || 'asc',
    viewMode: localStorage.getItem('win_explorer_view') || 'list'
  };
  meta.explorerState = state;

  bindExplorerWindowEvents(meta);
  setWindowExplorerView(meta, state.viewMode);

  if (useInitialCache) renderExplorerWindow(meta, INITIAL_FDATA);
  else navigateExplorerWindowTab(meta, firstTabId, initialShare, initialPath);
  return meta;
}

function bindExplorerWindowEvents(meta) {
  const b = meta.bodyEl;
  const st = meta.explorerState;

  b.querySelector('.new-tab-btn').onclick = () => {
    const tid = 'tab_' + Date.now() + '_' + Math.floor(Math.random() * 1000);
    st.tabs.push({ id: tid, share: 'home', path: '', title: `Home (${CUR_USER})` });
    st.activeTabId = tid;
    navigateExplorerWindowTab(meta, tid, 'home', '');
  };

  b.querySelector('.act-mkdir').onclick = () => { focusOSWindow(meta.id); openModal('modal-mkdir'); };
  b.querySelector('.act-up-files').onclick = () => { pickerTargetWinId = meta.id; document.getElementById('picker-files').click(); };
  b.querySelector('.act-up-folder').onclick = () => { pickerTargetWinId = meta.id; document.getElementById('picker-folder').click(); };
  b.querySelector('.act-cut').onclick = () => { focusOSWindow(meta.id); triggerClipboard('cut'); };
  b.querySelector('.act-copy').onclick = () => { focusOSWindow(meta.id); triggerClipboard('copy'); };
  b.querySelector('.act-paste').onclick = () => { focusOSWindow(meta.id); triggerPaste(); };
  b.querySelector('.act-rename').onclick = () => { focusOSWindow(meta.id); triggerRenameSelected(); };
  b.querySelector('.act-pin').onclick = () => { focusOSWindow(meta.id); triggerPinSelected(); };
  b.querySelector('.act-download').onclick = () => { focusOSWindow(meta.id); triggerDownloadSelected(); };
  b.querySelector('.act-delete').onclick = () => { focusOSWindow(meta.id); triggerDeleteSelected(); };

  b.querySelector('.act-sel-all').onclick = () => { focusOSWindow(meta.id); selectAllItemsInWindow(meta); };
  b.querySelector('.act-view-list').onclick = () => setWindowExplorerView(meta, 'list');
  b.querySelector('.act-view-grid').onclick = () => setWindowExplorerView(meta, 'grid');
  b.querySelector('.act-reload').onclick = () => reloadExplorerWindow(meta);

  b.querySelector('.act-nav-up').onclick = () => {
    const rel = st.data.rel_path || '';
    if (!rel) return;
    const parts = rel.split('/');
    parts.pop();
    navigateExplorerWindowTab(meta, st.activeTabId, st.data.current_share, parts.join('/'));
  };

  b.querySelector('.filter-input').oninput = (e) => {
    const term = e.target.value.trim().toLowerCase();
    b.querySelectorAll('.explorer-item').forEach(el => {
      el.style.display = el.dataset.name.toLowerCase().includes(term) ? '' : 'none';
    });
  };

  b.querySelector('.chk-select-all').onchange = (e) => {
    if (e.target.checked) selectAllItemsInWindow(meta);
    else clearSelectionInWindow(meta);
  };

  b.querySelectorAll('th.sortable').forEach(th => {
    th.onclick = () => {
      const f = th.dataset.sort;
      if (st.sortField === f) st.sortDir = st.sortDir === 'asc' ? 'desc' : 'asc';
      else { st.sortField = f; st.sortDir = (f === 'mtime' || f === 'size') ? 'desc' : 'asc'; }
      localStorage.setItem('win_explorer_sort_field', st.sortField);
      localStorage.setItem('win_explorer_sort_dir', st.sortDir);
      renderExplorerWindow(meta, st.data);
    };
  });

  const mainArea = b.querySelector('.explorer-dropzone');
  mainArea.oncontextmenu = (e) => {
    if (e.target.closest('.explorer-item')) return;
    e.preventDefault();
    focusOSWindow(meta.id);
    clearSelectionInWindow(meta);
    const menu = document.getElementById('win-bg-ctx-menu');
    const cb = getClipboard();
    const hasCb = cb && cb.items && cb.items.length > 0;
    const bgPaste = document.getElementById('bg-ctx-paste');
    bgPaste.style.opacity = hasCb ? '1' : '0.4';
    bgPaste.style.pointerEvents = hasCb ? 'auto' : 'none';
    menu.style.display = 'block';
    menu.style.left = Math.min(e.clientX, window.innerWidth - 260) + 'px';
    menu.style.top = Math.min(e.clientY, window.innerHeight - 170) + 'px';
  };

  bindInternalDropTarget(mainArea, () => ({
    dstShare: st.data.current_share || 'home',
    dstRel: st.data.rel_path || ''
  }));

  let dragCounter = 0;
  mainArea.addEventListener('dragenter', (e) => {
    if (internalDragItems) return;
    if (!e.dataTransfer || !Array.from(e.dataTransfer.types || []).includes('Files')) return;
    e.preventDefault();
    dragCounter++;
    mainArea.classList.add('drag-over');
  });
  mainArea.addEventListener('dragover', (e) => {
    if (internalDragItems) return;
    if (!e.dataTransfer || !Array.from(e.dataTransfer.types || []).includes('Files')) return;
    e.preventDefault();
  });
  mainArea.addEventListener('dragleave', (e) => {
    if (internalDragItems) return;
    e.preventDefault();
    dragCounter--;
    if (dragCounter <= 0) { dragCounter = 0; mainArea.classList.remove('drag-over'); }
  });
  mainArea.addEventListener('drop', async (e) => {
    if (internalDragItems) return;
    e.preventDefault();
    dragCounter = 0;
    mainArea.classList.remove('drag-over');
    focusOSWindow(meta.id);

    const items = e.dataTransfer?.items;
    const queue = [];
    if (items && items.length > 0 && items[0].webkitGetAsEntry) {
      for (let i = 0; i < items.length; i++) {
        const entry = items[i].webkitGetAsEntry();
        if (entry) await traverseEntry(entry, '', queue);
      }
    } else if (e.dataTransfer?.files) {
      for (const f of e.dataTransfer.files) queue.push({ file: f, relPath: f.name });
    }
    if (queue.length > 0) await uploadQueueToWindow(meta, queue);
  });

  const scrollArea = b.querySelector('.files-scroll-area');
  const lasso = document.getElementById('lasso-box');
  let isLasso = false, sx = 0, sy = 0, initSel = new Set();

  scrollArea.addEventListener('mousedown', (e) => {
    if (e.button !== 0) return;
    if (e.target.closest('.explorer-item') || e.target.closest('th') || e.target.closest('input') || e.target.closest('a')) return;
    hideContextMenus();
    isLasso = true;
    sx = e.clientX;
    sy = e.clientY;
    if (e.ctrlKey || e.metaKey) initSel = new Set(st.selectedRels);
    else { st.selectedRels.clear(); initSel = new Set(); syncWindowSelectionUI(meta); }

    lasso.style.left = sx + 'px';
    lasso.style.top = sy + 'px';
    lasso.style.width = '0px';
    lasso.style.height = '0px';
    lasso.style.display = 'block';
  });

  const onLassoMove = (e) => {
    if (!isLasso) return;
    const left = Math.min(sx, e.clientX);
    const top = Math.min(sy, e.clientY);
    const width = Math.abs(e.clientX - sx);
    const height = Math.abs(e.clientY - sy);
    lasso.style.left = left + 'px';
    lasso.style.top = top + 'px';
    lasso.style.width = width + 'px';
    lasso.style.height = height + 'px';
    if (width < 4 && height < 4) return;

    const nextSel = new Set(initSel);
    const isGrid = b.querySelector('.view-grid').classList.contains('active');
    const selector = isGrid ? '.view-grid .explorer-item' : '.explorer-tbody .explorer-item';
    b.querySelectorAll(selector).forEach(el => {
      if (el.style.display === 'none') return;
      const r = el.getBoundingClientRect();
      if (!(r.right < left || r.left > left + width || r.bottom < top || r.top > top + height)) {
        nextSel.add(el.dataset.rel);
      }
    });
    st.selectedRels = nextSel;
    syncWindowSelectionUI(meta);
  };
  const onLassoUp = () => {
    if (isLasso) { isLasso = false; lasso.style.display = 'none'; }
  };
  window.addEventListener('mousemove', onLassoMove);
  window.addEventListener('mouseup', onLassoUp);
  meta.cleanups.push(() => {
    window.removeEventListener('mousemove', onLassoMove);
    window.removeEventListener('mouseup', onLassoUp);
  });
}

function renderExplorerTabsInWindow(meta) {
  const st = meta.explorerState;
  const strip = meta.bodyEl.querySelector('.exp-tabs-strip');
  strip.innerHTML = '';

  st.tabs.forEach((tab, idx) => {
    const btn = document.createElement('div');
    btn.className = 'win-tab' + (tab.id === st.activeTabId ? ' active' : '');
    btn.title = tab.title;
    btn.onclick = () => {
      st.activeTabId = tab.id;
      navigateExplorerWindowTab(meta, tab.id, tab.share, tab.path);
    };

    const lbl = document.createElement('span');
    lbl.className = 'win-tab-title';
    lbl.textContent = '📁 ' + tab.title;
    btn.appendChild(lbl);

    if (st.tabs.length > 1) {
      const closeBtn = document.createElement('button');
      closeBtn.type = 'button';
      closeBtn.className = 'tab-close-btn';
      closeBtn.textContent = '×';
      closeBtn.onclick = (e) => {
        e.stopPropagation();
        st.tabs.splice(idx, 1);
        if (st.activeTabId === tab.id) {
          const nxt = st.tabs[Math.max(0, idx - 1)];
          st.activeTabId = nxt.id;
          navigateExplorerWindowTab(meta, nxt.id, nxt.share, nxt.path);
        } else {
          renderExplorerTabsInWindow(meta);
        }
      };
      btn.appendChild(closeBtn);
    }
    strip.appendChild(btn);
  });
}

async function navigateExplorerWindowTab(meta, tabId, share, path) {
  try {
    const resp = await fetch(`/?ajax_list=1&share=${encodeURIComponent(share)}&path=${encodeURIComponent(path)}`);
    const res = await resp.json();
    if (!res.ok) { showAjaxError(res.error || 'Error'); return; }
    const st = meta.explorerState;
    const tab = st.tabs.find(t => t.id === tabId);
    const shortTitle = res.rel_path ? res.rel_path.split('/').pop() : res.current_label;
    if (tab) {
      tab.share = res.current_share;
      tab.path = res.rel_path;
      tab.title = shortTitle;
    }
    if (tabId === st.activeTabId) {
      st.data = res;
      meta.titleEl.textContent = `${t('desk_explorer')} — ${shortTitle}`;
      meta.taskLabelEl.textContent = `${t('desk_explorer')} — ${shortTitle}`;
      renderExplorerTabsInWindow(meta);
      renderExplorerWindow(meta, res);
    }
  } catch (e) {
    showAjaxError('Network error');
  }
}

function reloadExplorerWindow(meta) {
  const st = meta.explorerState;
  const tab = st.tabs.find(t => t.id === st.activeTabId) || st.tabs[0];
  navigateExplorerWindowTab(meta, tab.id, tab.share, tab.path);
}

function reloadAllExplorerWindows() {
  windowsRegistry.forEach(m => { if (m.type === 'explorer') reloadExplorerWindow(m); });
}

function renderExplorerWindow(meta, fdata) {
  const st = meta.explorerState;
  const b = meta.bodyEl;
  st.selectedRels.clear();
  st.lastSelectedIndex = -1;
  b.querySelector('.filter-input').value = '';
  applyTranslations(b);

  const curShare = fdata.current_share || 'home';
  const relPath = fdata.rel_path || '';

  ['name', 'owner', 'mtime', 'type', 'size'].forEach(col => {
    const th = b.querySelector(`th[data-sort="${col}"]`);
    const ind = b.querySelector(`.sort-ind-${col}`);
    if (!th || !ind) return;
    if (col === st.sortField) {
      th.classList.add('sort-active');
      ind.textContent = st.sortDir === 'asc' ? '▲' : '▼';
    } else {
      th.classList.remove('sort-active');
      ind.textContent = '';
    }
  });

  const mult = st.sortDir === 'asc' ? 1 : -1;
  const entries = [...(fdata.entries || [])].sort((a, bItem) => {
    if (a.is_dir !== bItem.is_dir) return a.is_dir ? -1 : 1;
    let cmp = 0;
    if (st.sortField === 'name') cmp = a.name.localeCompare(bItem.name, currentLang, { numeric: true, sensitivity: 'base' });
    else if (st.sortField === 'owner') cmp = (a.owner || '').localeCompare(bItem.owner || '', currentLang, { sensitivity: 'base' });
    else if (st.sortField === 'mtime') cmp = (a.mtime_ts || 0) - (bItem.mtime_ts || 0);
    else if (st.sortField === 'type') cmp = (a.ext || '').localeCompare(bItem.ext || '', currentLang, { sensitivity: 'base' });
    else if (st.sortField === 'size') cmp = (a.size || 0) - (bItem.size || 0);
    return cmp * mult;
  });
  st.renderedEntries = entries;

  b.querySelector('.drop-target-label').textContent = `→ ${fdata.current_label}${relPath ? '/' + relPath : ''}`;
  b.querySelector('.act-nav-up').disabled = !relPath;

  const addr = b.querySelector('.address-box');
  addr.innerHTML = '<span>💻</span>';
  const hostLink = document.createElement('a');
  hostLink.textContent = HOSTNAME;
  hostLink.onclick = () => navigateExplorerWindowTab(meta, st.activeTabId, curShare, '');
  bindInternalDropTarget(hostLink, () => ({ dstShare: curShare, dstRel: '' }));
  addr.appendChild(hostLink);

  addr.insertAdjacentHTML('beforeend', '<span style="color:var(--win-muted)">›</span>');
  const rootLink = document.createElement('a');
  rootLink.innerHTML = `<strong>${escHtml(fdata.current_label || curShare)}</strong>`;
  rootLink.onclick = () => navigateExplorerWindowTab(meta, st.activeTabId, curShare, '');
  bindInternalDropTarget(rootLink, () => ({ dstShare: curShare, dstRel: '' }));
  addr.appendChild(rootLink);

  let acc = '';
  relPath.split('/').filter(Boolean).forEach(part => {
    acc = acc ? `${acc}/${part}` : part;
    const targetRel = acc;
    addr.insertAdjacentHTML('beforeend', '<span style="color:var(--win-muted)">›</span>');
    const segLink = document.createElement('a');
    segLink.textContent = part;
    segLink.onclick = () => navigateExplorerWindowTab(meta, st.activeTabId, curShare, targetRel);
    bindInternalDropTarget(segLink, () => ({ dstShare: curShare, dstRel: targetRel }));
    addr.appendChild(segLink);
  });

  const sb = b.querySelector('.shares-sidebar-list');
  sb.innerHTML = '';
  (fdata.shares || []).forEach(sh => {
    const isAct = curShare === sh.key && !relPath;
    const ico = sh.key === 'home' ? '🏠' : (sh.key === 'public' ? '🌐' : '👥');
    const a = document.createElement('a');
    a.className = 'side-item' + (isAct ? ' active' : '');
    a.innerHTML = `<div class="side-item-left"><span>${ico}</span><span>${escHtml(sh.label)}</span></div>`;
    a.onclick = () => navigateExplorerWindowTab(meta, st.activeTabId, sh.key, '');
    a.onauxclick = (e) => { if (e.button === 1) { e.preventDefault(); openExplorerWindow(sh.key, '', sh.label); } };
    bindInternalDropTarget(a, () => ({ dstShare: sh.key, dstRel: '' }));
    sb.appendChild(a);
  });

  renderQuickAccessInWindow(meta);

  const uUsedKb = (fdata.user_quota && fdata.user_quota.used_kb) || 0;
  const uHardKb = (fdata.user_quota && fdata.user_quota.hard_kb) || 0;
  const uUsedGb = (uUsedKb / 1048576).toFixed(2);
  const qTextEl = b.querySelector('.sidebar-quota-text');
  const qBarEl = b.querySelector('.sidebar-quota-bar');
  const qFillEl = b.querySelector('.sidebar-quota-fill');
  if (uHardKb > 0) {
    const uHardGb = Math.round(uHardKb / 1048576);
    const pct = Math.min(100, Math.round((uUsedKb / uHardKb) * 100));
    qTextEl.textContent = `${uUsedGb} / ${uHardGb} GB (${pct}%)`;
    qBarEl.style.display = 'block';
    qBarEl.className = 'bar sidebar-quota-bar ' + (pct >= 95 ? 'crit' : (pct >= 80 ? 'warn' : ''));
    qFillEl.style.width = pct + '%';
  } else {
    qTextEl.textContent = `${uUsedGb} GB / ${t('unlimited')}`;
    qBarEl.style.display = 'none';
  }

  const tbody = b.querySelector('.explorer-tbody');
  const grid = b.querySelector('.view-grid');
  tbody.innerHTML = '';
  grid.innerHTML = '';

  if (relPath) {
    const pParts = relPath.split('/');
    pParts.pop();
    const pRel = pParts.join('/');
    const trUp = document.createElement('tr');
    trUp.className = 'file-row';
    trUp.innerHTML = `<td></td><td colspan="5"><div class="item-name-cell"><span>⬆️</span><a>${escHtml(t('parent_dir'))}</a></div></td>`;
    const goUp = () => navigateExplorerWindowTab(meta, st.activeTabId, curShare, pRel);
    trUp.ondblclick = goUp;
    trUp.querySelector('a').onclick = (e) => { e.stopPropagation(); goUp(); };
    bindInternalDropTarget(trUp, () => ({ dstShare: curShare, dstRel: pRel }));
    tbody.appendChild(trUp);
  }

  entries.forEach((ent, idx) => {
    const ico = getFileIcon(ent.name, ent.is_dir);
    const typeLabel = ent.is_dir ? t('dir_type') : `${t('file_type')} ${ent.ext}`;
    const sizeLabel = ent.is_dir ? '—' : formatBytes(ent.size);

    const tr = document.createElement('tr');
    tr.className = 'file-row explorer-item';
    tr.dataset.idx = idx;
    tr.dataset.rel = ent.rel;
    tr.dataset.name = ent.name;
    tr.dataset.isdir = ent.is_dir ? '1' : '0';

    tr.innerHTML = `
      <td style="text-align:center"><input type="checkbox" class="row-chk"></td>
      <td><div class="item-name-cell"><span>${ico}</span><a>${escHtml(ent.name)}</a></div></td>
      <td style="color:var(--win-muted)">👤 ${escHtml(ent.owner || '-')}</td>
      <td style="color:var(--win-muted)">${escHtml(ent.mtime)}</td>
      <td style="color:var(--win-muted)">${escHtml(typeLabel)}</td>
      <td style="color:var(--win-muted)">${escHtml(sizeLabel)}</td>
    `;
    bindItemRowEvents(meta, tr, ent, idx);
    tbody.appendChild(tr);

    const card = document.createElement('div');
    card.className = 'grid-card explorer-item';
    card.dataset.idx = idx;
    card.dataset.rel = ent.rel;
    card.dataset.name = ent.name;
    card.dataset.isdir = ent.is_dir ? '1' : '0';
    card.title = `${ent.name}\n${t('col_owner')}: ${ent.owner}\n${t('col_size')}: ${sizeLabel}`;
    card.innerHTML = `<div class="big-ico">${ico}</div><div class="grid-lbl">${escHtml(ent.name)}</div>`;
    bindItemRowEvents(meta, card, ent, idx);
    grid.appendChild(card);
  });

  if (!entries.length && !relPath) {
    tbody.innerHTML = `<tr><td colspan="6" style="text-align:center;color:var(--win-muted);padding:34px">${escHtml(t('empty_dir'))}</td></tr>`;
  }

  syncWindowSelectionUI(meta);
}

function bindItemRowEvents(meta, el, ent, idx) {
  const st = meta.explorerState;
  const curShare = st.data.current_share || 'home';
  const chk = el.querySelector('.row-chk');
  const link = el.querySelector('a');

  el.draggable = true;
  el.addEventListener('dragstart', (e) => {
    focusOSWindow(meta.id);
    if (!st.selectedRels.has(ent.rel)) {
      st.selectedRels.clear();
      st.selectedRels.add(ent.rel);
      st.lastSelectedIndex = idx;
      syncWindowSelectionUI(meta);
    }
    const items = getWindowSelectedList(meta);
    internalDragItems = {
      srcWinId: meta.id,
      srcShare: curShare,
      items
    };
    e.dataTransfer.effectAllowed = 'copyMove';
    e.dataTransfer.setData('text/plain', JSON.stringify(internalDragItems));
  });
  el.addEventListener('dragend', () => {
    internalDragItems = null;
    document.querySelectorAll('.internal-drop-target').forEach(x => x.classList.remove('internal-drop-target'));
    document.getElementById('desktop-area').classList.remove('desktop-drop-active');
  });

  if (ent.is_dir) {
    bindInternalDropTarget(el, () => ({
      dstShare: curShare,
      dstRel: ent.rel
    }));
  }

  const openAction = () => {
    if (ent.is_dir) navigateExplorerWindowTab(meta, st.activeTabId, curShare, ent.rel);
    else if (isTxtFile(ent.name)) openNotepadWithFile(curShare, ent.rel, ent.name);
    else window.location.href = `/?share=${encodeURIComponent(curShare)}&download_file=${encodeURIComponent(ent.rel)}`;
  };

  if (link) {
    link.onclick = (e) => { e.preventDefault(); e.stopPropagation(); openAction(); };
    link.onauxclick = (e) => {
      if (e.button === 1 && ent.is_dir) { e.preventDefault(); openExplorerWindow(curShare, ent.rel, ent.name); }
    };
  }

  if (chk) {
    chk.onclick = (e) => {
      e.stopPropagation();
      focusOSWindow(meta.id);
      if (chk.checked) st.selectedRels.add(ent.rel);
      else st.selectedRels.delete(ent.rel);
      st.lastSelectedIndex = idx;
      syncWindowSelectionUI(meta);
    };
  }

  el.onclick = (e) => {
    if (e.target.closest('a') || e.target.closest('input')) return;
    focusOSWindow(meta.id);
    if (e.shiftKey && st.lastSelectedIndex >= 0) {
      const start = Math.min(st.lastSelectedIndex, idx);
      const end = Math.max(st.lastSelectedIndex, idx);
      if (!e.ctrlKey && !e.metaKey) st.selectedRels.clear();
      for (let i = start; i <= end; i++) {
        if (st.renderedEntries[i]) st.selectedRels.add(st.renderedEntries[i].rel);
      }
    } else if (e.ctrlKey || e.metaKey) {
      if (st.selectedRels.has(ent.rel)) st.selectedRels.delete(ent.rel);
      else st.selectedRels.add(ent.rel);
      st.lastSelectedIndex = idx;
    } else {
      st.selectedRels.clear();
      st.selectedRels.add(ent.rel);
      st.lastSelectedIndex = idx;
    }
    syncWindowSelectionUI(meta);
  };

  el.ondblclick = (e) => {
    if (e.target.closest('input')) return;
    openAction();
  };

  el.oncontextmenu = (e) => {
    e.preventDefault();
    e.stopPropagation();
    focusOSWindow(meta.id);
    if (!st.selectedRels.has(ent.rel)) {
      st.selectedRels.clear();
      st.selectedRels.add(ent.rel);
      st.lastSelectedIndex = idx;
      syncWindowSelectionUI(meta);
    }
    showItemContextMenu(e.clientX, e.clientY, meta);
  };
}

function bindInternalDropTarget(el, getTargetFn) {
  el.addEventListener('dragover', (e) => {
    if (!internalDragItems) return;
    const tgt = getTargetFn();
    if (internalDragItems.srcShare === tgt.dstShare) {
      const invalid = internalDragItems.items.some(it =>
        it.rel === tgt.dstRel || (it.is_dir && tgt.dstRel.startsWith(it.rel + '/'))
      );
      if (invalid) return;
    }
    e.preventDefault();
    e.stopPropagation();
    e.dataTransfer.dropEffect = e.ctrlKey ? 'copy' : 'move';
    el.classList.add('internal-drop-target');
  });

  el.addEventListener('dragleave', (e) => {
    if (!el.contains(e.relatedTarget)) el.classList.remove('internal-drop-target');
  });

  el.addEventListener('drop', async (e) => {
    el.classList.remove('internal-drop-target');
    if (!internalDragItems) return;
    e.preventDefault();
    e.stopPropagation();

    const dragData = internalDragItems;
    internalDragItems = null;
    const tgt = getTargetFn();
    const opMode = e.ctrlKey ? 'copy' : 'cut';

    if (dragData.srcShare === tgt.dstShare) {
      const sameDir = dragData.items.every(it => {
        const parent = it.rel.includes('/') ? it.rel.slice(0, it.rel.lastIndexOf('/')) : '';
        return parent === tgt.dstRel;
      });
      if (sameDir && opMode === 'cut') return;
    }

    for (const item of dragData.items) {
      const res = await postExplorerAction({
        action: 'ajax_paste',
        cb_mode: opMode,
        src_share: dragData.srcShare,
        src_rel: item.rel,
        dst_share: tgt.dstShare,
        dst_path: tgt.dstRel
      });
      if (!res.ok) { showAjaxError(res.error || 'Error'); break; }
    }
    reloadAllExplorerWindows();
  });
}

function getWindowSelectedList(meta) {
  const st = meta.explorerState;
  return (st.renderedEntries || []).filter(e => st.selectedRels.has(e.rel));
}

function syncWindowSelectionUI(meta) {
  const st = meta.explorerState;
  const b = meta.bodyEl;
  const cb = getClipboard();
  const hasCb = cb && cb.items && cb.items.length > 0;
  const curShare = st.data.current_share || 'home';
  const cutSet = new Set((cb && cb.mode === 'cut' && cb.share === curShare) ? cb.items.map(i => i.rel) : []);

  b.querySelectorAll('.explorer-item').forEach(el => {
    const rel = el.dataset.rel;
    const isSel = st.selectedRels.has(rel);
    el.classList.toggle('selected', isSel);
    el.classList.toggle('cut-ghost', cutSet.has(rel));
    const chk = el.querySelector('.row-chk');
    if (chk) chk.checked = isSel;
  });

  const selList = getWindowSelectedList(meta);
  const count = selList.length;
  const totalCount = (st.renderedEntries || []).length;

  const chkAll = b.querySelector('.chk-select-all');
  if (chkAll) {
    chkAll.checked = totalCount > 0 && count === totalCount;
    chkAll.indeterminate = count > 0 && count < totalCount;
  }

  b.querySelector('.act-cut').disabled = count === 0;
  b.querySelector('.act-copy').disabled = count === 0;
  b.querySelector('.act-delete').disabled = count === 0;
  b.querySelector('.act-rename').disabled = count !== 1;
  b.querySelector('.act-download').disabled = !(count === 1 && !selList[0].is_dir);
  b.querySelector('.act-pin').disabled = !selList.some(x => x.is_dir);

  const btnPaste = b.querySelector('.act-paste');
  btnPaste.disabled = !hasCb;
  btnPaste.classList.toggle('paste-ready', hasCb);

  let statusTxt = `${totalCount} ${t('items_cnt')}`;
  if (count > 0) {
    const filesOnly = selList.filter(x => !x.is_dir);
    const bytesSum = filesOnly.reduce((acc, x) => acc + (x.size || 0), 0);
    statusTxt += `  |  ${count} ${count > 1 ? t('selected_many') : t('selected_one')}`;
    if (bytesSum > 0) statusTxt += ` (${formatBytes(bytesSum)})`;
  }
  b.querySelector('.status-count').textContent = statusTxt;
  b.querySelector('.clipboard-status').textContent = hasCb
    ? `📋 ${cb.items.length} (${cb.mode === 'cut' ? t('cmd_cut') : t('cmd_copy')})`
    : t('hint_bar');
}

function selectAllItemsInWindow(meta) {
  const st = meta.explorerState;
  (st.renderedEntries || []).forEach(e => st.selectedRels.add(e.rel));
  syncWindowSelectionUI(meta);
}

function selectAllItems() {
  const meta = getActiveExplorerMeta();
  if (meta) selectAllItemsInWindow(meta);
}

function clearSelectionInWindow(meta) {
  meta.explorerState.selectedRels.clear();
  meta.explorerState.lastSelectedIndex = -1;
  syncWindowSelectionUI(meta);
}

function setWindowExplorerView(meta, mode) {
  meta.explorerState.viewMode = mode;
  localStorage.setItem('win_explorer_view', mode);
  const b = meta.bodyEl;
  const isGrid = mode === 'grid';
  b.querySelector('.view-list').style.display = isGrid ? 'none' : 'block';
  b.querySelector('.view-grid').classList.toggle('active', isGrid);
  b.querySelector('.act-view-list').classList.toggle('active-toggle', !isGrid);
  b.querySelector('.act-view-grid').classList.toggle('active-toggle', isGrid);
}

function reloadActiveExplorer() {
  const meta = getActiveExplorerMeta();
  if (meta) reloadExplorerWindow(meta);
}

function getQuickAccess() {
  try { return JSON.parse(localStorage.getItem(QA_STORAGE_KEY) || '[]'); }
  catch (e) { return []; }
}
function saveQuickAccess(list) {
  localStorage.setItem(QA_STORAGE_KEY, JSON.stringify(list));
  windowsRegistry.forEach(m => { if (m.type === 'explorer') renderQuickAccessInWindow(m); });
}
function renderQuickAccessInWindow(meta) {
  const st = meta.explorerState;
  const b = meta.bodyEl;
  const list = getQuickAccess();
  const sec = b.querySelector('.quick-access-section');
  const box = b.querySelector('.quick-access-list');
  box.innerHTML = '';
  if (!list.length) { sec.style.display = 'none'; return; }
  sec.style.display = 'block';

  list.forEach(item => {
    const isAct = st.data.current_share === item.share && (st.data.rel_path || '') === item.path;
    const row = document.createElement('div');
    row.className = 'side-item' + (isAct ? ' active' : '');
    row.title = `${item.share}/${item.path}`;
    row.innerHTML = `<div class="side-item-left"><span>📁</span><span>${escHtml(item.label)}</span></div>`;
    row.onclick = () => navigateExplorerWindowTab(meta, st.activeTabId, item.share, item.path);
    row.onauxclick = (e) => { if (e.button === 1) { e.preventDefault(); openExplorerWindow(item.share, item.path, item.label); } };
    bindInternalDropTarget(row, () => ({ dstShare: item.share, dstRel: item.path }));

    const unpin = document.createElement('button');
    unpin.type = 'button';
    unpin.className = 'unpin-btn';
    unpin.textContent = '×';
    unpin.onclick = (e) => {
      e.stopPropagation();
      saveQuickAccess(getQuickAccess().filter(x => !(x.share === item.share && x.path === item.path)));
    };
    row.appendChild(unpin);
    box.appendChild(row);
  });
}

function triggerPinSelected() {
  const meta = getActiveExplorerMeta();
  if (!meta) return;
  const dirs = getWindowSelectedList(meta).filter(x => x.is_dir);
  if (!dirs.length) return;
  const curShare = meta.explorerState.data.current_share || 'home';
  const list = getQuickAccess();
  dirs.forEach(d => {
    if (!list.some(x => x.share === curShare && x.path === d.rel)) {
      list.push({ share: curShare, path: d.rel, label: d.name });
    }
  });
  saveQuickAccess(list);
  hideContextMenus();
}

function getClipboard() {
  try { return JSON.parse(localStorage.getItem(CB_STORAGE_KEY) || 'null'); }
  catch (e) { return null; }
}
function setClipboard(data) {
  if (!data) localStorage.removeItem(CB_STORAGE_KEY);
  else localStorage.setItem(CB_STORAGE_KEY, JSON.stringify(data));
  windowsRegistry.forEach(m => { if (m.type === 'explorer') syncWindowSelectionUI(m); });
}
function triggerClipboard(mode) {
  const meta = getActiveExplorerMeta();
  if (!meta) return;
  const selList = getWindowSelectedList(meta);
  if (!selList.length) return;
  setClipboard({
    mode,
    share: meta.explorerState.data.current_share || 'home',
    items: selList.map(x => ({ rel: x.rel, name: x.name, is_dir: x.is_dir }))
  });
  hideContextMenus();
}
async function triggerPaste() {
  hideContextMenus();
  const meta = getActiveExplorerMeta();
  const cb = getClipboard();
  if (!meta || !cb || !cb.items || !cb.items.length) return;

  const dstShare = meta.explorerState.data.current_share || 'home';
  const dstPath = meta.explorerState.data.rel_path || '';

  for (const item of cb.items) {
    const res = await postExplorerAction({
      action: 'ajax_paste',
      cb_mode: cb.mode,
      src_share: cb.share,
      src_rel: item.rel,
      dst_share: dstShare,
      dst_path: dstPath
    });
    if (!res.ok) { showAjaxError(res.error || 'Error'); break; }
  }
  if (cb.mode === 'cut') setClipboard(null);
  reloadAllExplorerWindows();
}

function showItemContextMenu(x, y, meta) {
  hideContextMenus();
  const selList = getWindowSelectedList(meta);
  if (!selList.length) return;
  const singleDir = selList.length === 1 && selList[0].is_dir;
  const cb = getClipboard();
  const hasCb = cb && cb.items && cb.items.length > 0;

  document.getElementById('ctx-open').style.display = selList.length === 1 ? 'flex' : 'none';
  document.getElementById('ctx-notepad').style.display = (selList.length === 1 && !selList[0].is_dir && isTextEditable(selList[0].name)) ? 'flex' : 'none';
  document.getElementById('ctx-newtab').style.display = singleDir ? 'flex' : 'none';
  document.getElementById('ctx-newwin').style.display = singleDir ? 'flex' : 'none';
  document.getElementById('ctx-pin').style.display = selList.some(i => i.is_dir) ? 'flex' : 'none';
  document.getElementById('ctx-rename').style.display = selList.length === 1 ? 'flex' : 'none';
  document.getElementById('ctx-paste').style.display = hasCb ? 'flex' : 'none';

  const menu = document.getElementById('win-ctx-menu');
  menu.style.display = 'block';
  menu.style.left = Math.min(x, window.innerWidth - 260) + 'px';
  menu.style.top = Math.min(y, window.innerHeight - 340) + 'px';
}

function hideContextMenus() {
  document.getElementById('win-ctx-menu').style.display = 'none';
  document.getElementById('win-bg-ctx-menu').style.display = 'none';
}
document.addEventListener('click', (e) => { if (!e.target.closest('.ctx-menu')) hideContextMenus(); });

function triggerOpenSelected() {
  const meta = getActiveExplorerMeta();
  if (!meta) return;
  const selList = getWindowSelectedList(meta);
  if (selList.length !== 1) return;
  const item = selList[0];
  const curShare = meta.explorerState.data.current_share || 'home';
  hideContextMenus();
  if (item.is_dir) navigateExplorerWindowTab(meta, meta.explorerState.activeTabId, curShare, item.rel);
  else if (isTxtFile(item.name)) openNotepadWithFile(curShare, item.rel, item.name);
  else window.location.href = `/?share=${encodeURIComponent(curShare)}&download_file=${encodeURIComponent(item.rel)}`;
}
function triggerOpenNewTabSelected() {
  const meta = getActiveExplorerMeta();
  if (!meta) return;
  const selList = getWindowSelectedList(meta);
  if (selList.length !== 1 || !selList[0].is_dir) return;
  const curShare = meta.explorerState.data.current_share || 'home';
  const tid = 'tab_' + Date.now() + '_' + Math.floor(Math.random() * 1000);
  meta.explorerState.tabs.push({ id: tid, share: curShare, path: selList[0].rel, title: selList[0].name });
  meta.explorerState.activeTabId = tid;
  hideContextMenus();
  navigateExplorerWindowTab(meta, tid, curShare, selList[0].rel);
}
function triggerOpenNewWindowSelected() {
  const meta = getActiveExplorerMeta();
  if (!meta) return;
  const selList = getWindowSelectedList(meta);
  if (selList.length !== 1 || !selList[0].is_dir) return;
  hideContextMenus();
  openExplorerWindow(meta.explorerState.data.current_share || 'home', selList[0].rel, selList[0].name);
}
function triggerDownloadSelected() {
  const meta = getActiveExplorerMeta();
  if (!meta) return;
  const selList = getWindowSelectedList(meta);
  if (selList.length === 1 && !selList[0].is_dir) {
    window.location.href = `/?share=${encodeURIComponent(meta.explorerState.data.current_share || 'home')}&download_file=${encodeURIComponent(selList[0].rel)}`;
  }
}
function triggerRenameSelected() {
  const meta = getActiveExplorerMeta();
  if (!meta) return;
  const selList = getWindowSelectedList(meta);
  if (selList.length !== 1) return;
  document.getElementById('rename-item-rel').value = selList[0].rel;
  document.getElementById('inp-rename-name').value = selList[0].name;
  hideContextMenus();
  openModal('modal-rename');
}
async function triggerDeleteSelected() {
  hideContextMenus();
  const meta = getActiveExplorerMeta();
  if (!meta) return;
  const selList = getWindowSelectedList(meta);
  if (!selList.length) return;
  const msg = selList.length === 1
    ? t('confirm_del_one').replace('{name}', selList[0].name)
    : t('confirm_del_many').replace('{count}', selList.length);
  if (!confirm(msg)) return;

  const curShare = meta.explorerState.data.current_share || 'home';
  for (const item of selList) {
    const res = await postExplorerAction({ action: 'ajax_delete', share: curShare, item_rel: item.rel });
    if (!res.ok) { showAjaxError(res.error || 'Error'); break; }
  }
  reloadAllExplorerWindows();
}

async function postExplorerAction(payloadObj) {
  const fd = new FormData();
  fd.append('csrf', CSRF_TOKEN);
  for (const [k, v] of Object.entries(payloadObj)) fd.append(k, v);
  const resp = await fetch('/', { method: 'POST', body: fd });
  return await resp.json();
}
async function submitMkdir(e) {
  e.preventDefault();
  const meta = getActiveExplorerMeta();
  const name = document.getElementById('inp-mkdir-name').value.trim();
  if (!meta || !name) return;
  const res = await postExplorerAction({
    action: 'ajax_mkdir',
    share: meta.explorerState.data.current_share || 'home',
    path: meta.explorerState.data.rel_path || '',
    folder_name: name
  });
  closeModal('modal-mkdir');
  if (!res.ok) showAjaxError(res.error || 'Error');
  else reloadAllExplorerWindows();
}
async function submitRename(e) {
  e.preventDefault();
  const meta = getActiveExplorerMeta();
  const itemRel = document.getElementById('rename-item-rel').value;
  const newName = document.getElementById('inp-rename-name').value.trim();
  if (!meta || !itemRel || !newName) return;
  const res = await postExplorerAction({
    action: 'ajax_rename',
    share: meta.explorerState.data.current_share || 'home',
    item_rel: itemRel,
    new_name: newName
  });
  closeModal('modal-rename');
  if (!res.ok) showAjaxError(res.error || 'Error');
  else reloadAllExplorerWindows();
}

async function handlePickerFiles(fileList) {
  const meta = (pickerTargetWinId && windowsRegistry.get(pickerTargetWinId)) || getActiveExplorerMeta();
  if (!meta || !fileList || !fileList.length) return;
  const queue = [];
  for (const f of fileList) queue.push({ file: f, relPath: f.webkitRelativePath || f.name });
  await uploadQueueToWindow(meta, queue);
  document.getElementById('picker-files').value = '';
  document.getElementById('picker-folder').value = '';
}
function traverseEntry(entry, prefix, queue) {
  return new Promise((resolve) => {
    if (entry.isFile) {
      entry.file((file) => { queue.push({ file, relPath: prefix + file.name }); resolve(); }, () => resolve());
    } else if (entry.isDirectory) {
      const reader = entry.createReader();
      const readAll = () => {
        reader.readEntries(async (entries) => {
          if (!entries.length) { resolve(); return; }
          for (const ent of entries) await traverseEntry(ent, prefix + entry.name + '/', queue);
          readAll();
        }, () => resolve());
      };
      readAll();
    } else resolve();
  });
}
async function uploadQueueToWindow(meta, queue) {
  const b = meta.bodyEl;
  const prog = b.querySelector('.upload-progress');
  const txt = b.querySelector('.upload-status-text');
  const fill = b.querySelector('.upload-bar-fill');
  prog.style.display = 'block';

  const curShare = meta.explorerState.data.current_share || 'home';
  const curPath = meta.explorerState.data.rel_path || '';

  for (let i = 0; i < queue.length; i++) {
    const item = queue[i];
    txt.textContent = `⏳ (${i + 1}/${queue.length}) : ${item.relPath}`;
    fill.style.width = Math.round(((i + 1) / queue.length) * 100) + '%';

    const fd = new FormData();
    fd.append('csrf', CSRF_TOKEN);
    fd.append('action', 'ajax_upload');
    fd.append('share', curShare);
    fd.append('path', curPath);
    fd.append('rel_file_path', item.relPath);
    fd.append('file', item.file);

    try {
      const resp = await fetch('/', { method: 'POST', body: fd });
      const res = await resp.json();
      if (!res.ok) { showAjaxError(res.error || `Error: ${item.relPath}`); break; }
    } catch (err) {
      showAjaxError(`Network error: ${item.relPath}`);
      break;
    }
  }
  prog.style.display = 'none';
  reloadAllExplorerWindows();
}

function setExplorerTheme(theme) {
  document.documentElement.setAttribute('data-theme', theme);
  localStorage.setItem('win_explorer_theme', theme);
  document.querySelectorAll('[data-set-theme]').forEach(btn => {
    btn.classList.toggle('active', btn.dataset.setTheme === theme);
  });
}

async function submitOwnPasswordChange(e, formEl) {
  e.preventDefault();
  const msgEl = formEl.querySelector('.own-pass-msg');
  msgEl.style.display = 'none';
  const res = await postExplorerAction({
    action: 'ajax_change_own_pass',
    old_pass: formEl.querySelector('.inp-own-old-pass').value,
    new_pass: formEl.querySelector('.inp-own-new-pass').value,
    confirm_pass: formEl.querySelector('.inp-own-cnf-pass').value
  });
  msgEl.style.display = 'block';
  if (res.ok) {
    msgEl.style.color = 'var(--ok)';
    msgEl.textContent = t('pass_ok');
    formEl.reset();
  } else {
    msgEl.style.color = 'var(--danger)';
    msgEl.textContent = '❌ ' + (res.error || 'Error');
  }
}

async function renderDetailedQuotas(container) {
  if (!container) return;
  let fdata = INITIAL_FDATA;
  try {
    const r = await fetch('/?ajax_list=1&share=home&path=');
    const j = await r.json();
    if (j.ok) fdata = j;
  } catch (e) {}

  let html = '';
  const uq = fdata.user_quota || { used_kb: 0, hard_kb: 0 };
  const uUsed = (uq.used_kb / 1048576).toFixed(2);
  if (uq.hard_kb > 0) {
    const uHard = Math.round(uq.hard_kb / 1048576);
    const pct = Math.min(100, Math.round((uq.used_kb / uq.hard_kb) * 100));
    html += `<div class="quota-detail-row">
      <div style="display:flex;justify-content:space-between"><strong>🏠 Home (${escHtml(CUR_USER)})</strong><span>${uUsed} / ${uHard} GB (${pct}%)</span></div>
      <div class="bar ${pct>=95?'crit':(pct>=80?'warn':'')}"><div style="width:${pct}%"></div></div>
    </div>`;
  } else {
    html += `<div class="quota-detail-row"><div style="display:flex;justify-content:space-between"><strong>🏠 Home (${escHtml(CUR_USER)})</strong><span>${uUsed} GB / ${t('unlimited')}</span></div></div>`;
  }

  (fdata.group_quotas || []).forEach(gq => {
    const gUsed = (gq.used_kb / 1048576).toFixed(2);
    if (gq.hard_kb > 0) {
      const gHard = Math.round(gq.hard_kb / 1048576);
      const gpct = Math.min(100, Math.round((gq.used_kb / gq.hard_kb) * 100));
      html += `<div class="quota-detail-row">
        <div style="display:flex;justify-content:space-between"><strong>👥 ${escHtml(gq.label)}</strong><span>${gUsed} / ${gHard} GB (${gpct}%)</span></div>
        <div class="bar ${gpct>=95?'crit':(gpct>=80?'warn':'')}"><div style="width:${gpct}%"></div></div>
      </div>`;
    } else {
      html += `<div class="quota-detail-row"><div style="display:flex;justify-content:space-between"><strong>👥 ${escHtml(gq.label)}</strong><span>${gUsed} GB / ${t('unlimited')}</span></div></div>`;
    }
  });

  if (fdata.server_disk) {
    const sd = fdata.server_disk;
    const spct = sd.total_gb > 0 ? Math.min(100, Math.round((sd.used_gb / sd.total_gb) * 100)) : 0;
    html += `<div class="quota-detail-row">
      <div style="display:flex;justify-content:space-between"><strong>🌐 Public (${escHtml(sd.path || '/data')})</strong><span>${sd.used_gb} / ${sd.total_gb} GB (${spct}%)</span></div>
      <div class="bar"><div style="width:${spct}%"></div></div>
    </div>`;
  }
  container.innerHTML = html;
}

document.addEventListener('keydown', (e) => {
  if (['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName)) return;

  if (focusedWindowId && windowsRegistry.has(focusedWindowId)) {
    const activeWin = windowsRegistry.get(focusedWindowId);
    if (activeWin.type === 'calculator' && !activeWin.el.classList.contains('minimized') && activeWin.calcHandler) {
      const k = e.key;
      if (/^[0-9+\-*/.,]$/.test(k)) { e.preventDefault(); activeWin.calcHandler(k); return; }
      if (k === 'Enter' || k === '=') { e.preventDefault(); activeWin.calcHandler('='); return; }
      if (k === 'Backspace') { e.preventDefault(); activeWin.calcHandler('bs'); return; }
      if (k === 'Escape') { e.preventDefault(); activeWin.calcHandler('c'); return; }
    }
  }

  const meta = getActiveExplorerMeta();
  if (!meta) return;

  if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'a') { e.preventDefault(); selectAllItemsInWindow(meta); }
  else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'c') { e.preventDefault(); triggerClipboard('copy'); }
  else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'x') { e.preventDefault(); triggerClipboard('cut'); }
  else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'v') { e.preventDefault(); triggerPaste(); }
  else if (e.key === 'F2') { e.preventDefault(); triggerRenameSelected(); }
  else if (e.key === 'Delete') { e.preventDefault(); triggerDeleteSelected(); }
  else if (e.key === 'Escape') { clearSelectionInWindow(meta); hideContextMenus(); }
});

function openModal(id) {
  document.getElementById(id).classList.add('open');
  const inp = document.querySelector(`#${id} input[type="text"]`);
  if (inp) { inp.focus(); inp.select(); }
}
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
function toggleDrawer(btn, drawerSlug) {
  const row = btn.closest('tr');
  const target = row.querySelector('.drawer-' + drawerSlug);
  const wasOpen = target.classList.contains('open');
  row.querySelectorAll('.drawer').forEach(d => d.classList.remove('open'));
  if (!wasOpen) target.classList.add('open');
}
function setSiblingInputVal(btn, val) {
  btn.closest('.drawer').querySelector('input[type="number"]').value = val;
}
function showAjaxError(msg) {
  const el = document.getElementById('ajax-flash');
  el.textContent = '❌ ' + msg;
  el.style.display = 'block';
  setTimeout(() => { el.style.display = 'none'; }, 5000);
}
function formatBytes(bytes) {
  if (!bytes || bytes <= 0) return '0 o';
  const units = ['o', 'Ko', 'Mo', 'Go', 'To'];
  const i = Math.min(units.length - 1, Math.floor(Math.log(bytes) / Math.log(1024)));
  const val = bytes / Math.pow(1024, i);
  return (i === 0 ? val : val.toFixed(1)) + ' ' + units[i];
}
function getFileIcon(name, isDir) {
  if (isDir) return '📁';
  const ext = (name.split('.').pop() || '').toLowerCase();
  if (['jpg','jpeg','png','gif','webp','svg'].includes(ext)) return '🖼️';
  if (['mp4','mkv','avi','mov','webm'].includes(ext)) return '🎬';
  if (['mp3','wav','flac','ogg'].includes(ext)) return '🎵';
  if (['zip','tar','gz','7z','rar'].includes(ext)) return '📦';
  if (['pdf'].includes(ext)) return '📕';
  if (['doc','docx','odt','txt','md'].includes(ext)) return '📝';
  if (['xls','xlsx','csv','ods'].includes(ext)) return '📊';
  return '📄';
}
function escHtml(s) {
  return String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
}

function updateClock() {
  const d = new Date();
  const locale = currentLang === 'en' ? 'en-GB' : 'fr-FR';
  const tStr = d.toLocaleTimeString(locale, { hour: '2-digit', minute: '2-digit' });
  const dStr = d.toLocaleDateString(locale);
  document.getElementById('taskbar-clock').innerHTML = `${tStr}<br>${dStr}`;
}
updateClock();
setInterval(updateClock, 15000);

applyTranslations(document);
renderDesktopShortcuts();
openExplorerWindow(window.APP_CONFIG.initShare, window.APP_CONFIG.initPath, null, true);

const initFlash = document.getElementById('desktop-flash');
if (initFlash) setTimeout(() => { initFlash.style.display = 'none'; }, 5000);