/* Monthly Compliance analysis uses the same store, locks and transfer confirmation as other dashboards. */
(function(){
  const $=id=>document.getElementById(id);
  const esc=s=>String(s).replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
  const st={report:'COMPLIANCE LEVEL',tab:'COMPLIANCE LEVEL',period:$('period').value};
  function toast(message){const el=$('toast');el.textContent=message;el.classList.add('show');clearTimeout(toast.timer);toast.timer=setTimeout(()=>el.classList.remove('show'),3000);}
  /* ---------- Catatan analisis ---------- */
  const NK = "konimex_notes";
  function loadNotes() { return window.AnalysisStore.snapshot(); }
  async function saveNotes(o) { return window.AnalysisStore.save(o); }
  const nkey = () => st.report + "|" + st.tab + "|" + st.period;
  let memNotes = {};
  window.AnalysisLock.configure({field:$("note"),toolbar:$("noteToolbar"),context:()=>({report:st.report,tab:st.tab,period:st.period}),notify:toast,refresh:()=>renderNotes()});

  function cleanNoteHtml(html) {
    const parsed = new DOMParser().parseFromString(String(html), "text/html");
    const allowed = new Set(["B", "STRONG", "I", "EM", "S", "STRIKE", "U", "UL", "OL", "LI", "BLOCKQUOTE", "P", "DIV", "BR"]);
    const clean = (node) => {
      if (node.nodeType === Node.TEXT_NODE) return document.createTextNode(node.textContent);
      const fragment = document.createDocumentFragment();
      if (node.nodeType !== Node.ELEMENT_NODE || ["SCRIPT", "STYLE", "IFRAME", "OBJECT"].includes(node.tagName)) return fragment;
      const result = allowed.has(node.tagName) ? document.createElement(node.tagName.toLowerCase()) : fragment;
      for (const child of node.childNodes) result.appendChild(clean(child));
      return result;
    };
    const container = document.createElement("div");
    for (const child of parsed.body.childNodes) container.appendChild(clean(child));
    return container.innerHTML;
  }
  $("noteToolbar").querySelectorAll("button").forEach((button) => {
    button.addEventListener("mousedown", (event) => event.preventDefault());
    button.onclick = () => {
      $("note").focus();
      const command = button.dataset.command;
      document.execCommand("styleWithCSS", false, false);
      const block = String(document.queryCommandValue("formatBlock")).toLowerCase();
      document.execCommand(command, false, command === "formatBlock" ? (block === "blockquote" ? "div" : "blockquote") : null);
      updateNoteToolbar();
    };
  });
  function updateNoteToolbar() {
    const selection = window.getSelection();
    if (!selection?.anchorNode || !$("note").contains(selection.anchorNode)) return;
    $("noteToolbar").querySelectorAll("button").forEach((button) => {
      const command = button.dataset.command;
      if (["undo", "redo"].includes(command)) return;
      button.setAttribute("aria-pressed", String(command === "formatBlock"
        ? String(document.queryCommandValue(command)).toLowerCase() === "blockquote"
        : document.queryCommandState(command)));
    });
  }
  document.addEventListener("selectionchange", updateNoteToolbar);
  $("note").addEventListener("paste", (event) => {
    event.preventDefault();
    document.execCommand("insertText", false, event.clipboardData.getData("text/plain"));
  });

  let editingNote = null;
  function noteEditorIdentity() {
    try {
      const user = JSON.parse(sessionStorage.getItem('konimex_login_user') || 'null');
      return user && typeof user.username === 'string' ? {username: user.username, role: typeof user.role === 'string' ? user.role : ''} : null;
    } catch (_) { return null; }
  }
  function noteCreationCredit(note) {
    const person = note.createdBy;
    const identity = person && typeof person.username === 'string'
      ? 'Dibuat oleh ' + person.username : 'Dibuat';
    return '<header class="note-creation-credit">' + esc(identity) + ' · ' + esc(note.date) + '</header>';
  }
  function noteEditCredit(note) {
    if (!note.updatedAt) return '';
    const person = note.updatedBy;
    const identity = person && typeof person.username === 'string'
      ? ' oleh ' + person.username : '';
    return '<small class="note-edit-credit">Diedit' + esc(identity) + ' · ' + esc(note.updatedAt) + '</small>';
  }
  const pencilIcon = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m16 3 5 5-12 12-6 1 1-6L16 3Z"/><path d="m14 5 5 5"/></svg>';
  const trashIcon = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7M14 10v7"/></svg>';
  function renderNotes() {
    window.AnalysisLock.context();
    if (!window.AnalysisStore.loaded) {
      $("notes").textContent = "Memuat analisis…";
      window.AnalysisStore.ready().then(() => renderNotes()).catch((error) => { $("notes").textContent = error.message; });
      return;
    }
    if (editingNote && editingNote.key !== nkey()) { editingNote = null; $("note").innerHTML = ""; $("save").textContent = "Simpan"; }
    const all = Object.assign({}, memNotes, loadNotes());
    const list = all[nkey()] || [];
    $("notes").innerHTML = list.length ? list.map((n) =>
      '<article class="note">' + noteCreationCredit(n) + '<div class="note-content">' + (n.html ? cleanNoteHtml(n.html) : '<p>' + esc(n.text) + '</p>') + "</div><footer><span>" + '' + noteEditCredit(n) + '</span><span class="note-actions">' + window.AnalysisToTmBod.button(n.id) + '<button class="note-edit" data-action="edit" aria-label="Edit analisis" title="Edit analisis" data-id="' + esc(n.id) + '">' + pencilIcon + '</button><button class="note-delete" aria-label="Hapus analisis" title="Hapus analisis" data-id="' + esc(n.id) + '">' + trashIcon + '</button></span></footer></article>').join("")
      : '<p class="none">Belum ada catatan untuk laporan ini.</p>';
    $("notes").querySelectorAll("button").forEach((b) => b.onclick = async () => {
      if (b.dataset.action === "tm-bod") {
        b.disabled = true;
        try { await window.AnalysisToTmBod.send(b.dataset.id, st.period, toast); }
        finally { b.disabled = false; }
        return;
      }
      try { await window.AnalysisLock.ensure(); }
      catch (_) { return; }
      const o = Object.assign({}, memNotes, loadNotes());
      if (b.dataset.action === "edit") {
        const note = (o[nkey()] || []).find((n) => String(n.id) === b.dataset.id);
        if (!note) return;
        editingNote = {id: String(note.id), key: nkey()};
        $("note").innerHTML = note.html ? cleanNoteHtml(note.html) : esc(note.text).replace(/\n/g,"<br>");
        $("save").textContent = "Simpan perubahan";
        $("note").focus(); $("note").scrollIntoView({behavior:"smooth",block:"center"});
        return;
      }
      if (editingNote?.id === b.dataset.id) { editingNote = null; $("note").innerHTML = ""; $("save").textContent = "Simpan"; }
      o[nkey()] = (o[nkey()] || []).filter((n) => String(n.id) !== b.dataset.id);
      try { await saveNotes(o); await window.AnalysisLock.release(); memNotes = {}; renderNotes(); }
      catch (error) { toast(error.message); }
    });
  }
  $("cancel").onclick = () => { window.AnalysisLock.release(); editingNote = null; $("save").textContent = "Simpan"; $("note").innerHTML = ""; toast("Dibatalkan"); };
  $("save").onclick = async () => {
    if (!window.AnalysisStore.loaded) { toast("Analisis belum terhubung ke database. Muat ulang halaman dan periksa koneksi."); return; }
    const saveKey=nkey();
    const text = $("note").innerText.trim();
    const html = cleanNoteHtml($("note").innerHTML);
    if (!text) { toast("Tulis analisis terlebih dahulu."); $("note").focus(); return; }
    try { await window.AnalysisLock.ensure(); } catch (_) { return; }
    if(nkey()!==saveKey)return;
    const date = new Date().toLocaleString("id-ID", { day: "numeric", month: "long", year: "numeric", hour: "2-digit", minute: "2-digit" });
    const o = Object.assign({}, memNotes, loadNotes());
    const list = o[nkey()] = o[nkey()] || [];
    if (editingNote && editingNote.key === nkey()) {
      const note = list.find((n) => String(n.id) === editingNote.id);
      if (!note) { toast("Analisis tidak ditemukan. Muat ulang halaman."); return; }
      Object.assign(note, {text, html, updatedAt: date, updatedBy: noteEditorIdentity()});
    } else list.unshift({id: crypto.randomUUID(), text, html, date, createdBy: noteEditorIdentity()});
    $("save").disabled = true;
    try { await saveNotes(o); await window.AnalysisLock.release(); }
    catch (error) { toast(error.message); return; }
    finally { $("save").disabled = false; }
    editingNote = null; $("save").textContent = "Simpan";
    memNotes = {};
    if(nkey()===saveKey)$("note").innerHTML = ""; renderNotes(); toast("Catatan tersimpan");
  };


  $('period').addEventListener('change',()=>{st.period=$('period').value;renderNotes();});
  renderNotes();
})();
