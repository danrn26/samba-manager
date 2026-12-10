(function () {
  window.isEpubFile = function (name) {
    return /\.epub$/i.test(String(name || ''));
  };

  function buildNotepadPro(share = 'home', rel = '', name = '', forceEpub = false) {
    const isEpub = forceEpub || window.isEpubFile(name || rel);
    const isNew = !rel;
    const winKey = isNew ? ('np_pro_' + Date.now()) : ('np_pro_' + share + '::' + rel);

    const meta = createOSWindow({
      title: isNew ? (isEpub ? 'Notepad Pro — EPUB' : 'Notepad Pro') : ('Notepad Pro — ' + (name || rel)),
      icon: isEpub ? '📖' : '📝',
      width: isEpub ? 1060 : 940,
      height: 660,
      type: 'notepad',
      singletonKey: winKey
    });
    if (meta.bodyEl.hasChildNodes()) return meta;

    let state = {
      share: share || 'home',
      rel: rel || '',
      name: name || (isEpub ? 'book.epub' : 'note.txt'),
      mode: isEpub ? 'rich' : 'text', // 'text' | 'rich'
      epubMode: isEpub,
      wrap: true,
      fontSize: 15,
      curCh: 0,
      book: {
        metadata: { title: 'Untitled Book', author: (typeof CUR_USER !== 'undefined' ? CUR_USER : ''), language: (typeof CUR_LANG !== 'undefined' ? CUR_LANG : 'en'), publisher: '', description: '' },
        chapters: [{ id: 'chap_1', title: 'Chapter 1', html: '<h1>Chapter 1</h1><p></p>' }],
        css: 'body { font-family: Georgia, serif; line-height: 1.65; margin: 1.2em; }\nh1, h2, h3 { font-family: sans-serif; }\np { text-indent: 1.2em; margin: 0.4em 0; }',
        cover_b64: ''
      }
    };

    meta.bodyEl.innerHTML = `
      <div style="display:flex;flex-direction:column;height:100%;background:var(--win-bg);color:var(--win-text)">
        <!-- Barre principale -->
        <div class="np-toolbar" style="flex-wrap:wrap;gap:5px;padding:6px 8px">
          <div class="win-cmd-group">
            <button type="button" class="cmd-btn np-new" title="Nouveau / New">📄</button>
            <input type="text" class="np-path" value="${escHtml(state.rel || state.name)}" placeholder="fichier.txt ou livre.epub" style="width:190px;padding:4px 8px;font-size:.8rem;background:var(--win-surface);color:var(--win-text);border:1px solid var(--win-border);border-radius:4px">
            <button type="button" class="cmd-btn primary np-save" title="Enregistrer (Ctrl+S)">💾 Save</button>
            <button type="button" class="cmd-btn np-dl" ${isNew ? 'style="display:none"' : ''} title="Télécharger">⬇️</button>
            <button type="button" class="cmd-btn np-print" title="Imprimer / PDF (Ctrl+P)">🖨️</button>
          </div>
          <div class="cmd-sep"></div>
          <div class="win-cmd-group">
            <button type="button" class="cmd-btn np-find-toggle" title="Rechercher / Remplacer (Ctrl+F)">🔍</button>
            <button type="button" class="cmd-btn np-wrap" title="Retour à la ligne">↩️</button>
            <button type="button" class="cmd-btn np-zout" title="Police -">A-</button>
            <button type="button" class="cmd-btn np-zin" title="Police +">A+</button>
            <button type="button" class="cmd-btn np-upper" title="MAJUSCULES">AA</button>
            <button type="button" class="cmd-btn np-lower" title="minuscules">aa</button>
            <button type="button" class="cmd-btn np-sort" title="Trier les lignes A-Z">⇅</button>
            <button type="button" class="cmd-btn np-dedup" title="Supprimer doublons">≠</button>
            <button type="button" class="cmd-btn np-date" title="Insérer Date/Heure">🕒</button>
          </div>
          <div class="win-cmd-group" style="margin-left:auto">
            <button type="button" class="cmd-btn np-mode-btn">${state.mode === 'rich' ? '📝 Texte' : '✨ Riche'}</button>
            <button type="button" class="cmd-btn np-epub-btn" style="${state.epubMode ? 'background:var(--win-accent);color:#000' : ''}">📖 EPUB</button>
          </div>
        </div>

        <!-- Barre Rechercher / Remplacer -->
        <div class="np-find-bar" style="display:none;padding:6px 10px;gap:6px;align-items:center;border-bottom:1px solid var(--win-border);background:var(--win-surface);flex-wrap:wrap">
          <input type="text" class="np-find-in" placeholder="Rechercher..." style="padding:4px 8px;font-size:.8rem;width:180px">
          <input type="text" class="np-repl-in" placeholder="Remplacer par..." style="padding:4px 8px;font-size:.8rem;width:180px">
          <label style="font-size:.76rem;display:flex;align-items:center;gap:4px"><input type="checkbox" class="np-find-case"> Aa</label>
          <button type="button" class="cmd-btn np-find-next">Suivant</button>
          <button type="button" class="cmd-btn np-repl-all">Tout remplacer</button>
          <button type="button" class="cmd-btn np-find-close" style="margin-left:auto">✖</button>
        </div>

        <!-- Barre de formatage WYSIWYG -->
        <div class="np-fmt-bar" style="display:${state.mode === 'rich' ? 'flex' : 'none'};flex-wrap:wrap;gap:4px;padding:5px 10px;border-bottom:1px solid var(--win-border);background:var(--win-surface)">
          <button type="button" class="cmd-btn" data-cmd="undo" title="Annuler">↶</button>
          <button type="button" class="cmd-btn" data-cmd="redo" title="Rétablir">↷</button>
          <div class="cmd-sep"></div>
          <button type="button" class="cmd-btn" data-cmd="bold"><b>B</b></button>
          <button type="button" class="cmd-btn" data-cmd="italic"><i>I</i></button>
          <button type="button" class="cmd-btn" data-cmd="underline"><u>U</u></button>
          <button type="button" class="cmd-btn" data-cmd="strikeThrough"><s>S</s></button>
          <div class="cmd-sep"></div>
          <button type="button" class="cmd-btn" data-blk="H1">H1</button>
          <button type="button" class="cmd-btn" data-blk="H2">H2</button>
          <button type="button" class="cmd-btn" data-blk="H3">H3</button>
          <button type="button" class="cmd-btn" data-blk="P">P</button>
          <button type="button" class="cmd-btn" data-blk="BLOCKQUOTE">❝</button>
          <div class="cmd-sep"></div>
          <button type="button" class="cmd-btn" data-cmd="insertUnorderedList">•</button>
          <button type="button" class="cmd-btn" data-cmd="insertOrderedList">1.</button>
          <button type="button" class="cmd-btn" data-cmd="justifyLeft">⬅</button>
          <button type="button" class="cmd-btn" data-cmd="justifyCenter">⬌</button>
          <button type="button" class="cmd-btn" data-cmd="justifyRight">➡</button>
          <button type="button" class="cmd-btn" data-cmd="justifyFull">☰</button>
          <button type="button" class="cmd-btn" data-cmd="insertHorizontalRule">―</button>
          <button type="button" class="cmd-btn" data-cmd="removeFormat" title="Effacer le format">🧹</button>
        </div>

        <!-- Zone principale (Panneau EPUB optionnel + Éditeur) -->
        <div style="display:flex;flex:1;min-height:0">
          <div class="np-epub-side" style="display:${state.epubMode ? 'flex' : 'none'};width:250px;flex-shrink:0;border-right:1px solid var(--win-border);flex-direction:column;background:var(--win-surface);overflow-y:auto;padding:10px;gap:10px"></div>

          <div style="flex:1;display:flex;flex-direction:column;min-width:0">
            <div class="np-ch-bar" style="display:${state.epubMode ? 'flex' : 'none'};padding:5px 10px;gap:8px;align-items:center;border-bottom:1px solid var(--win-border);background:var(--win-bg)">
              <small style="color:var(--win-muted)">Chapitre :</small>
              <input type="text" class="np-ch-title" style="flex:1;padding:3px 8px;font-weight:600;background:var(--win-surface);color:var(--win-text);border:1px solid var(--win-border);border-radius:4px">
            </div>
            <textarea class="np-plain" spellcheck="false" style="display:${state.mode === 'text' ? 'block' : 'none'};flex:1;width:100%;padding:14px;border:none;outline:none;resize:none;background:var(--win-bg);color:var(--win-text);font-family:Consolas,monospace;font-size:${state.fontSize}px;line-height:1.55"></textarea>
            <div class="np-rich" contenteditable="true" style="display:${state.mode === 'rich' ? 'block' : 'none'};flex:1;overflow-y:auto;padding:22px 32px;background:#faf9f6;color:#1a1a1a;font-family:Georgia,serif;font-size:${state.fontSize}px;line-height:1.7;outline:none"></div>
          </div>
        </div>

        <!-- Barre d'état -->
        <div style="padding:4px 12px;font-size:.76rem;color:var(--win-muted);border-top:1px solid var(--win-border);display:flex;justify-content:space-between;background:var(--win-surface)">
          <span class="np-stats">0 mots · 0 car. · 1 ligne</span>
          <span class="np-status-lbl">${state.epubMode ? 'EPUB 3' : 'UTF-8'}</span>
        </div>
      </div>
    `;

    const plainEl = meta.bodyEl.querySelector('.np-plain');
    const richEl = meta.bodyEl.querySelector('.np-rich');
    const pathInp = meta.bodyEl.querySelector('.np-path');
    const fmtBar = meta.bodyEl.querySelector('.np-fmt-bar');
    const findBar = meta.bodyEl.querySelector('.np-find-bar');
    const epubSide = meta.bodyEl.querySelector('.np-epub-side');
    const chBar = meta.bodyEl.querySelector('.np-ch-bar');
    const chTitleInp = meta.bodyEl.querySelector('.np-ch-title');
    const statsEl = meta.bodyEl.querySelector('.np-stats');
    const statusLbl = meta.bodyEl.querySelector('.np-status-lbl');
    const modeBtn = meta.bodyEl.querySelector('.np-mode-btn');
    const epubBtn = meta.bodyEl.querySelector('.np-epub-btn');
    const dlBtn = meta.bodyEl.querySelector('.np-dl');

    function updateStats() {
      const txt = state.mode === 'rich' ? (richEl.innerText || '') : (plainEl.value || '');
      const trimmed = txt.trim();
      const words = trimmed ? trimmed.split(/\s+/).length : 0;
      const lines = txt ? txt.split('\n').length : 1;
      statsEl.textContent = `${words} mots · ${txt.length} car. · ${lines} ligne(s)`;
    }

    function syncChapterFromEditor() {
      if (!state.epubMode || !state.book.chapters[state.curCh]) return;
      state.book.chapters[state.curCh].title = chTitleInp.value.trim() || ('Chapter ' + (state.curCh + 1));
      state.book.chapters[state.curCh].html = state.mode === 'rich'
        ? richEl.innerHTML
        : ('<p>' + escHtml(plainEl.value).replace(/\n\n+/g, '</p><p>').replace(/\n/g, '<br/>') + '</p>');
    }

    function loadChapterToEditor(idx) {
      state.curCh = Math.max(0, Math.min(state.book.chapters.length - 1, idx));
      const ch = state.book.chapters[state.curCh];
      chTitleInp.value = ch.title || '';
      richEl.innerHTML = ch.html || '';
      plainEl.value = ch.html || '';
      updateStats();
      renderEpubSidebar();
    }

    function renderEpubSidebar() {
      if (!state.epubMode) return;
      const m = state.book.metadata;
      epubSide.innerHTML = `
        <div style="font-weight:700;font-size:.82rem">📑 Chapitres</div>
        <button type="button" class="btn-win np-ep-add" style="width:100%;font-size:.78rem">+ Nouveau chapitre</button>
        <div style="display:flex;flex-direction:column;gap:4px">
          ${state.book.chapters.map((c, i) => `
            <div class="np-ep-row" data-i="${i}" style="display:flex;align-items:center;gap:3px;padding:5px 6px;border-radius:5px;cursor:pointer;background:${i===state.curCh?'rgba(96,205,255,0.2)':'transparent'};border:1px solid ${i===state.curCh?'var(--win-accent)':'var(--win-border)'}">
              <span style="flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:.78rem">${i+1}. ${escHtml(c.title)}</span>
              <button type="button" class="cmd-btn np-ep-up" data-i="${i}" style="padding:1px 4px;font-size:.68rem">↑</button>
              <button type="button" class="cmd-btn np-ep-dn" data-i="${i}" style="padding:1px 4px;font-size:.68rem">↓</button>
              <button type="button" class="cmd-btn np-ep-rm" data-i="${i}" style="padding:1px 4px;font-size:.68rem">🗑️</button>
            </div>
          `).join('')}
        </div>
        <hr style="border:none;border-top:1px solid var(--win-border);margin:4px 0">
        <div style="font-weight:700;font-size:.82rem">ℹ️ Métadonnées EPUB</div>
        <input type="text" class="np-ep-t" value="${escHtml(m.title||'')}" placeholder="Titre du livre" style="font-size:.78rem;padding:4px 6px">
        <input type="text" class="np-ep-a" value="${escHtml(m.author||'')}" placeholder="Auteur" style="font-size:.78rem;padding:4px 6px">
        <input type="text" class="np-ep-l" value="${escHtml(m.language||'en')}" placeholder="Langue (en, fr)" style="font-size:.78rem;padding:4px 6px">
        <label style="font-size:.74rem;color:var(--win-muted)">Couverture (JPG/PNG)<input type="file" class="np-ep-cov" accept="image/jpeg,image/png,image/webp" style="width:100%;font-size:.72rem;margin-top:3px"></label>
        ${state.book.cover_b64 ? `<img src="${state.book.cover_b64}" style="max-width:100%;border-radius:6px;border:1px solid var(--win-border)"><button type="button" class="btn-win sec np-ep-rmcov" style="font-size:.74rem">Retirer couverture</button>` : ''}
      `;
      epubSide.querySelector('.np-ep-add').onclick = () => {
        syncChapterFromEditor();
        const n = state.book.chapters.length + 1;
        state.book.chapters.push({ id: 'chap_' + n, title: 'Chapter ' + n, html: `<h1>Chapter ${n}</h1><p></p>` });
        loadChapterToEditor(state.book.chapters.length - 1);
      };
      epubSide.querySelectorAll('.np-ep-row').forEach(r => r.onclick = (e) => {
        if (e.target.closest('button')) return;
        syncChapterFromEditor();
        loadChapterToEditor(parseInt(r.dataset.i, 10));
      });
      epubSide.querySelectorAll('.np-ep-up').forEach(b => b.onclick = () => {
        syncChapterFromEditor();
        const i = parseInt(b.dataset.i, 10);
        if (i > 0) { [state.book.chapters[i-1], state.book.chapters[i]] = [state.book.chapters[i], state.book.chapters[i-1]]; loadChapterToEditor(i-1); }
      });
      epubSide.querySelectorAll('.np-ep-dn').forEach(b => b.onclick = () => {
        syncChapterFromEditor();
        const i = parseInt(b.dataset.i, 10);
        if (i < state.book.chapters.length - 1) { [state.book.chapters[i+1], state.book.chapters[i]] = [state.book.chapters[i], state.book.chapters[i+1]]; loadChapterToEditor(i+1); }
      });
      epubSide.querySelectorAll('.np-ep-rm').forEach(b => b.onclick = () => {
        if (state.book.chapters.length <= 1) return;
        syncChapterFromEditor();
        state.book.chapters.splice(parseInt(b.dataset.i, 10), 1);
        loadChapterToEditor(Math.min(state.curCh, state.book.chapters.length - 1));
      });
      epubSide.querySelector('.np-ep-t').oninput = e => state.book.metadata.title = e.target.value;
      epubSide.querySelector('.np-ep-a').oninput = e => state.book.metadata.author = e.target.value;
      epubSide.querySelector('.np-ep-l').oninput = e => state.book.metadata.language = e.target.value;
      epubSide.querySelector('.np-ep-cov').onchange = e => {
        const f = e.target.files[0];
        if (!f) return;
        const rd = new FileReader();
        rd.onload = () => { state.book.cover_b64 = rd.result; renderEpubSidebar(); };
        rd.readAsDataURL(f);
      };
      const rmc = epubSide.querySelector('.np-ep-rmcov');
      if (rmc) rmc.onclick = () => { state.book.cover_b64 = ''; renderEpubSidebar(); };
    }

    function setMode(newMode) {
      if (newMode === state.mode) return;
      if (newMode === 'rich') {
        richEl.innerHTML = plainEl.value.includes('<')
          ? plainEl.value
          : ('<p>' + escHtml(plainEl.value).replace(/\n\n+/g, '</p><p>').replace(/\n/g, '<br>') + '</p>');
      } else {
        plainEl.value = state.epubMode ? richEl.innerHTML : (richEl.innerText || '');
      }
      state.mode = newMode;
      plainEl.style.display = newMode === 'text' ? 'block' : 'none';
      richEl.style.display = newMode === 'rich' ? 'block' : 'none';
      fmtBar.style.display = newMode === 'rich' ? 'flex' : 'none';
      modeBtn.textContent = newMode === 'rich' ? '📝 Texte' : '✨ Riche';
      updateStats();
    }

    modeBtn.onclick = () => setMode(state.mode === 'text' ? 'rich' : 'text');

    epubBtn.onclick = () => {
      state.epubMode = !state.epubMode;
      epubSide.style.display = state.epubMode ? 'flex' : 'none';
      chBar.style.display = state.epubMode ? 'flex' : 'none';
      epubBtn.style.background = state.epubMode ? 'var(--win-accent)' : '';
      epubBtn.style.color = state.epubMode ? '#000' : '';
      statusLbl.textContent = state.epubMode ? 'EPUB 3' : 'UTF-8';
      if (state.epubMode) {
        if (!/\.epub$/i.test(pathInp.value)) pathInp.value = (pathInp.value.replace(/\.[^.]+$/, '') || 'book') + '.epub';
        setMode('rich');
        state.book.chapters[state.curCh].html = richEl.innerHTML;
        loadChapterToEditor(state.curCh);
      }
    };

    // Outils texte
    meta.bodyEl.querySelector('.np-new').onclick = () => buildNotepadPro('home', '', '', state.epubMode);
    meta.bodyEl.querySelector('.np-wrap').onclick = () => {
      state.wrap = !state.wrap;
      plainEl.style.whiteSpace = state.wrap ? 'pre-wrap' : 'pre';
    };
    meta.bodyEl.querySelector('.np-zin').onclick = () => {
      state.fontSize = Math.min(32, state.fontSize + 2);
      plainEl.style.fontSize = richEl.style.fontSize = state.fontSize + 'px';
    };
    meta.bodyEl.querySelector('.np-zout').onclick = () => {
      state.fontSize = Math.max(10, state.fontSize - 2);
      plainEl.style.fontSize = richEl.style.fontSize = state.fontSize + 'px';
    };
    meta.bodyEl.querySelector('.np-upper').onclick = () => {
      if (state.mode === 'text') {
        const s = plainEl.selectionStart, e = plainEl.selectionEnd;
        plainEl.value = s !== e
          ? plainEl.value.slice(0, s) + plainEl.value.slice(s, e).toUpperCase() + plainEl.value.slice(e)
          : plainEl.value.toUpperCase();
        updateStats();
      }
    };
    meta.bodyEl.querySelector('.np-lower').onclick = () => {
      if (state.mode === 'text') {
        const s = plainEl.selectionStart, e = plainEl.selectionEnd;
        plainEl.value = s !== e
          ? plainEl.value.slice(0, s) + plainEl.value.slice(s, e).toLowerCase() + plainEl.value.slice(e)
          : plainEl.value.toLowerCase();
        updateStats();
      }
    };
    meta.bodyEl.querySelector('.np-sort').onclick = () => {
      if (state.mode === 'text') {
        plainEl.value = plainEl.value.split('\n').sort((a, b) => a.localeCompare(b)).join('\n');
        updateStats();
      }
    };
    meta.bodyEl.querySelector('.np-dedup').onclick = () => {
      if (state.mode === 'text') {
        plainEl.value = [...new Set(plainEl.value.split('\n'))].join('\n');
        updateStats();
      }
    };
    meta.bodyEl.querySelector('.np-date').onclick = () => {
      const stamp = new Date().toLocaleString();
      if (state.mode === 'rich') {
        richEl.focus();
        document.execCommand('insertText', false, stamp);
      } else {
        const s = plainEl.selectionStart;
        plainEl.value = plainEl.value.slice(0, s) + stamp + plainEl.value.slice(plainEl.selectionEnd);
      }
      updateStats();
    };
    meta.bodyEl.querySelector('.np-print').onclick = () => {
      const w = window.open('', '_blank', 'width=820,height=700');
      const content = state.mode === 'rich' ? richEl.innerHTML : ('<pre style="white-space:pre-wrap;font-family:monospace">' + escHtml(plainEl.value) + '</pre>');
      w.document.write(`<!DOCTYPE html><html><head><meta charset="UTF-8"><title>${escHtml(pathInp.value)}</title></head><body style="font-family:Georgia,serif;padding:24px">${content}</body></html>`);
      w.document.close();
      w.print();
    };

    // Rechercher / Remplacer
    const findIn = meta.bodyEl.querySelector('.np-find-in');
    const replIn = meta.bodyEl.querySelector('.np-repl-in');
    const caseCb = meta.bodyEl.querySelector('.np-find-case');
    meta.bodyEl.querySelector('.np-find-toggle').onclick = () => {
      findBar.style.display = findBar.style.display === 'none' ? 'flex' : 'none';
      if (findBar.style.display === 'flex') findIn.focus();
    };
    meta.bodyEl.querySelector('.np-find-close').onclick = () => { findBar.style.display = 'none'; };
    meta.bodyEl.querySelector('.np-find-next').onclick = () => {
      const q = findIn.value;
      if (!q || state.mode !== 'text') return;
      const src = caseCb.checked ? plainEl.value : plainEl.value.toLowerCase();
      const needle = caseCb.checked ? q : q.toLowerCase();
      let pos = src.indexOf(needle, plainEl.selectionEnd);
      if (pos === -1) pos = src.indexOf(needle, 0);
      if (pos !== -1) { plainEl.focus(); plainEl.setSelectionRange(pos, pos + q.length); }
    };
    meta.bodyEl.querySelector('.np-repl-all').onclick = () => {
      const q = findIn.value;
      if (!q) return;
      const flags = caseCb.checked ? 'g' : 'gi';
      const rx = new RegExp(q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), flags);
      if (state.mode === 'text') plainEl.value = plainEl.value.replace(rx, replIn.value);
      else richEl.innerHTML = richEl.innerHTML.replace(rx, replIn.value);
      updateStats();
    };

    // Formatage WYSIWYG
    fmtBar.querySelectorAll('[data-cmd]').forEach(b => b.onclick = () => {
      richEl.focus();
      document.execCommand(b.dataset.cmd, false, null);
      updateStats();
    });
    fmtBar.querySelectorAll('[data-blk]').forEach(b => b.onclick = () => {
      richEl.focus();
      document.execCommand('formatBlock', false, b.dataset.blk);
      updateStats();
    });

    // Sauvegarde (TXT ou EPUB)
    async function saveFile() {
      const targetRel = pathInp.value.trim() || (state.epubMode ? 'book.epub' : 'note.txt');
      if (state.epubMode || /\.epub$/i.test(targetRel)) {
        syncChapterFromEditor();
        const res = await postExplorerAction({
          action: 'ajax_epub_save',
          share: state.share,
          item_rel: targetRel,
          payload: JSON.stringify(state.book)
        });
        if (!res.ok) { showAjaxError(res.error || 'EPUB save error'); return; }
        state.rel = res.rel; state.name = res.name; pathInp.value = res.rel;
        dlBtn.style.display = 'inline-flex';
        showToast('EPUB enregistré !', 'ok');
      } else {
        const content = state.mode === 'rich' ? richEl.innerHTML : plainEl.value;
        const res = await postExplorerAction({
          action: 'ajax_file_write',
          share: state.share,
          item_rel: targetRel,
          content: content
        });
        if (!res.ok) { showAjaxError(res.error || 'Save error'); return; }
        state.rel = res.rel || targetRel; pathInp.value = state.rel;
        dlBtn.style.display = 'inline-flex';
        showToast('Fichier enregistré !', 'ok');
      }
    }

    meta.bodyEl.querySelector('.np-save').onclick = saveFile;
    dlBtn.onclick = () => {
      if (state.rel) window.location.href = `/?share=${encodeURIComponent(state.share)}&download_file=${encodeURIComponent(state.rel)}`;
    };

    meta.bodyEl.addEventListener('keydown', (e) => {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); saveFile(); }
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'f') { e.preventDefault(); findBar.style.display = 'flex'; findIn.focus(); }
    });

    plainEl.addEventListener('input', updateStats);
    richEl.addEventListener('input', updateStats);
    chTitleInp.addEventListener('input', () => {
      if (state.book.chapters[state.curCh]) state.book.chapters[state.curCh].title = chTitleInp.value;
    });

    // Chargement fichier existant
    if (!isNew) {
      if (isEpub) {
        postExplorerAction({ action: 'ajax_epub_read', share: state.share, item_rel: state.rel }).then(res => {
          if (!res.ok) { showAjaxError(res.error || 'EPUB open error'); return; }
          state.book.metadata = res.metadata || state.book.metadata;
          state.book.chapters = (res.chapters && res.chapters.length) ? res.chapters : state.book.chapters;
          state.book.css = res.css || state.book.css;
          state.book.cover_b64 = res.cover_b64 || '';
          loadChapterToEditor(0);
        });
      } else {
        postExplorerAction({ action: 'ajax_file_read', share: state.share, item_rel: state.rel }).then(res => {
          if (!res.ok) { showAjaxError(res.error || 'Read error'); return; }
          plainEl.value = res.content || '';
          updateStats();
        });
      }
    } else if (state.epubMode) {
      loadChapterToEditor(0);
    }

    updateStats();
    return meta;
  }

  // Remplace les fonctions Notepad existantes par Notepad Pro
  window.openNotepadWindow = function () { return buildNotepadPro('home', '', '', false); };
  window.openNotepadWithFile = function (share, rel, name) { return buildNotepadPro(share, rel, name, window.isEpubFile(name || rel)); };
  window.openEpubEditor = function (share = 'home', rel = '', name = '') { return buildNotepadPro(share, rel, name, true); };
})();
