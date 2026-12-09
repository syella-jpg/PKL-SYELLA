(async () => {
  await window.TmBodAnnualReady;
  const $ = id => document.getElementById(id);
  const panel = $('ppt-preview');
  const previewToggle = $('toggle-ppt-preview');
  const director=!!window.TmBodDirector;
  const readOnly=!!window.TmBodReadOnly;
  let previewVisible = director || readOnly;
  if(readOnly){
    const style=document.createElement('style');style.textContent='.report-workspace>.body,.ppt-preview-toggle-row{display:none!important}.report-workspace.with-preview{display:block}';document.head.append(style);
  }
  function applyPreviewVisibility() {
    panel.hidden = !previewVisible;
    $('report-workspace').classList.toggle('with-preview', previewVisible);
    previewToggle.setAttribute('aria-expanded', String(previewVisible));
    previewToggle.title = previewVisible ? 'Sembunyikan preview PPT' : 'Tampilkan preview PPT';
  }
  previewToggle.onclick = () => {
    previewVisible = !previewVisible;
    applyPreviewVisibility();
  };
  applyPreviewVisibility();
  const sections = Array.from(document.querySelectorAll('main section.analysis'));
  const fields = sections.flatMap(section => Array.from(section.querySelectorAll('textarea')));
  const saveButtons = sections.map(section => section.querySelector('.section-save'));
  const statuses = sections.map(section => section.querySelector('.section-save-status'));
  function hasAnalysisContent(value) {
    const content = readValue(value);
    return !!(content.text.replace(/[\s\u200B-\u200D\uFEFF]/g, '') || content.images?.length || content.image);
  }
  function updateSaveState(section, disabled = false) {
    const field = section.querySelector('textarea');
    section.querySelector('.section-save').disabled = disabled || !hasAnalysisContent(field.richEditor ? field.richEditor.get() : field.value);
  }
  function disableSaving(disabled) {
    document.querySelectorAll('main section.analysis').forEach(section => updateSaveState(section, disabled));
  }
  const readValue = value => window.TmBodEditor ? window.TmBodEditor.read(value) : { text: typeof value === 'string' ? value : '', html: '', image: '' };
  const storageKey = 'tm-bod-sections-v2-' + (window.TmBodAnnual?.year || '2026');
  let drafts = {};
  try {
    const stored = JSON.parse(localStorage.getItem(storageKey) || ((window.TmBodAnnual?.year || '2026') === '2026' ? localStorage.getItem('tm-bod-sections-v1') : 'null'));
    if (stored && typeof stored === 'object' && !Array.isArray(stored)) drafts = stored;
  } catch (_) {}
  if(readOnly)drafts={};
  let loadingContent = false, loadGeneration = 0;
  async function persistDraft(next, q, action = 'save') {
    if(readOnly)throw new Error('Presentasi ini hanya dapat dilihat sesuai hak akses.');
    if (!window.TmBodContentStore) throw new Error('Modul database belum dimuat. Muat ulang halaman.');
    await window.TmBodContentStore.save($('cover-year').value, q, next, action);
    drafts = next;
    try { localStorage.setItem(storageKey, JSON.stringify(next)); } catch (_) { /* Database is authoritative; browser storage is only a cache. */ }
  }
  async function loadDraft() {
    previewVersion++;
    const requestedQuarter=$('quarter').value,requestedYear=$('cover-year').value;
    const generation = ++loadGeneration;
    if(readOnly){drafts={};$('download').disabled=true;}
    loadingContent = true;
    disableSaving(true);
    let loadWarning = '';
    try {
      if (!window.TmBodContentStore) throw new Error('Modul database belum dimuat. Muat ulang halaman.');
      const content = await window.TmBodContentStore.load(requestedYear, requestedQuarter);
      if (generation !== loadGeneration) return;
      if (content) Object.assign(drafts, content);
    } catch (error) {
      if(readOnly){if(generation===loadGeneration){loadingContent=false;slides=[];$('preview-slide').textContent='Presentasi belum dapat dimuat.';$('preview-status').textContent=error.message;$('preview-download').disabled=true;$('download').disabled=true;}return;}
      loadWarning = error.message;
    }
    if (generation !== loadGeneration) return;
    try { await window.TmBodIncoming?.load(requestedYear,requestedQuarter); }
    catch(error) { $('preview-status').textContent=error.message; }
    if(generation !== loadGeneration || requestedQuarter!==$('quarter').value || requestedYear!==$('cover-year').value)return;
    window.TmBodIncoming?.render(sections);
    if (window.TmBodEditor?.initEditor) restoreCustomSlides();
    const qKey=$('quarter').value;
    if(Array.isArray(drafts[qKey])) {
      const savedIds=drafts[qKey+'-section-ids'] || window.TmBodAnnual?.baselineIds || sections.map((section,i)=>'base-'+i);
      const byId=new Map([...savedIds.map((id,i)=>[id,drafts[qKey][i]]),...Object.entries(drafts[qKey+'-section-values']||{})]);
      drafts[qKey+'-section-values']=Object.fromEntries(byId);
      drafts[qKey]=sections.map(section=>byId.get(section.dataset.templateId)||'');
      drafts[qKey+'-section-ids']=sections.map(section=>section.dataset.templateId);
    }
    const values = drafts[$('quarter').value];
    fields.forEach((field, index) => {
      const saved = Array.isArray(values) ? values[index] : '';
      const value=window.TmBodIncoming?.mergeInline(sections[index],saved)??saved;
      if (field.richEditor) field.richEditor.set(value); else field.value = readValue(value).text;
      const imported=JSON.stringify(value)!==JSON.stringify(saved);
      setSectionLocked(sections[index], hasSavedValue(saved)&&!imported);
      if(imported){statuses[index].textContent='Analisis masuk ke editor. Klik Simpan untuk menyimpan isi slide.';updateSaveState(sections[index]);}
    });
    slides = [];
    applyPreviewVisibility();
    const placeholder = document.createElement('div');
    placeholder.className = 'preview-placeholder';
    placeholder.textContent = 'Klik Simpan pada salah satu kotak analisis untuk melihat slide di sini.';
    $('preview-slide').replaceChildren(placeholder);
    $('slide-position').textContent = '';
    $('preview-status').textContent = '';
    $('previous-slide').disabled = true;
    $('next-slide').disabled = true;
    $('preview-download').disabled = true;
    applyPreviewVisibility();
    statuses.forEach(status => { status.textContent = loadWarning ? loadWarning + ' Isi browser ditampilkan sebagai cadangan.' : ''; });
    $('report-search')?.dispatchEvent(new Event('input'));
    const q = $('quarter').value;
    const customs = savedCustom(q);
    const ordered = allSections();
    if(!director)await showPreviousQuarter(ordered, requestedYear, requestedQuarter);
    if(generation !== loadGeneration || requestedQuarter!==$('quarter').value || requestedYear!==$('cover-year').value)return;
    loadingContent = false; disableSaving(false);
    const firstSaved = ordered.findIndex(section => hasSavedValue(savedValue(section, q, Array.isArray(values) ? values : [], customs)));
    if (director || firstSaved >= 0) await openPreview(snapshotSections(ordered, q, Array.isArray(values) ? values : [], customs), q, director?-1:firstSaved);
  }
  let previewVersion = 0;
  let slides = [], position = 0, quarter = '', busy = false;
  // Use the same 960 x 540 coordinates and wrapped lines in preview and ODP.
  function wrapText(value, fontSize, width) {
    const maxWidth = width / fontSize;
    const measure = char => /[ilI.,'!:;| ]/.test(char) ? 0.3 : /[MW@#%]/.test(char) ? 0.9 : 0.56;
    const lines = [];
    value.replace(/\r\n?/g, '\n').split('\n').forEach(paragraph => {
      let line = '', length = 0;
      for (const word of paragraph.split(/(\s+)/)) {
        const wordWidth = Array.from(word).reduce((total, char) => total + measure(char), 0);
        if (line && length + wordWidth > maxWidth) {
          lines.push(line.trimEnd()); line = ''; length = 0;
        }
        for (const char of word) {
          if (!line && /\s/.test(char)) continue;
          if (length + measure(char) > maxWidth && line) {
            lines.push(line); line = ''; length = 0;
          }
          line += char; length += measure(char);
        }
      }
      lines.push(line.trimEnd());
    });
    return lines;
  }
  function fitText(value, initialSize, width, height, minSize) {
    let size = initialSize, lines;
    do {
      lines = wrapText(value, size, width);
      if (lines.length * size * 1.2 <= height || size === minSize) break;
      size--;
    } while (size >= minSize);
    return { lines, size, overflow: lines.length * size * 1.2 > height };
  }
  function render() {
    const slide = slides[position];
    const ns = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(ns, 'svg');
    svg.setAttribute('viewBox', '0 0 960 540');
    svg.setAttribute('role', 'img');
    svg.setAttribute('aria-label', `Slide ${position + 1}: ${slide.name}`);
    function image(href, x, y, width, height) {
      const node = document.createElementNS(ns, 'image');
      Object.entries({ href, x, y, width, height }).forEach(([key, value]) => node.setAttribute(key, value));
      svg.append(node);
    }
    const backgrounds=window.TmBodAnnual?.backgrounds,design=window.TmBodAnnual?.design;
    if (['manufacturing-support', 'marketing-sales'].includes(slide.type)&&!design?.sections?.[slide.type]) {
      image(backgrounds?.[slide.type] || backgrounds?.analysis || `assets/tm-bod/${slide.type}.png`, 0, 0, 960, 540);
    } else {
    image((backgrounds?.[slide.type] || (slide.type === 'cover' ? backgrounds?.cover : backgrounds?.analysis)) || (slide.type === 'cover' ? 'assets/tm-bod/cover-background.png' : 'assets/tm-bod/slide-background.png'), 0, 0, 960, 540);
    if (slide.type !== 'cover' && !backgrounds) image('assets/tm-bod/slide-logo.png', 33, 8, 140, 83);
    if (slide.bodyImage) {const box=slide.layout[2];image(slide.bodyImage,box.x,box.y,box.width||820,box.height||310);}
    slide.layout.forEach((layout, index) => {
      if(layout.enabled===false||(index === 2 && slide.bodyImage))return;
      const text = document.createElementNS(ns, 'text');
      Object.entries({ x: layout.x+(layout.align==='center'?(layout.width||0)/2:layout.align==='right'?(layout.width||0):0), 'text-anchor':layout.align==='center'?'middle':layout.align==='right'?'end':'start', y: layout.y + layout.size, 'font-family': 'Arial, sans-serif', 'font-size': layout.size, fill: layout.color||(slide.type === 'cover' ? (design?.coverColor||'#fff') : (design?.analysisColor||'#111')), 'font-weight': index < 2 ? 'bold' : 'normal' }).forEach(([key, value]) => text.setAttribute(key, value));
      layout.lines.forEach((line, lineIndex) => {
        const span = document.createElementNS(ns, 'tspan');
        span.setAttribute('x',layout.x+(layout.align==='center'?(layout.width||0)/2:layout.align==='right'?(layout.width||0):0));
        span.setAttribute('dy', lineIndex ? layout.size * 1.2 : 0);
        span.textContent = line;
        text.append(span);
      });
      svg.append(text);
    });
    }
    const templatePart=design?.sections?.[slide.type||'analysis'];
    for(const item of templatePart?.images||[])if(item.data)image(item.data,item.x,item.y,item.width,item.height);
    for(const item of slide.placedImages||[])image(item.data,item.x,item.y,item.width,item.height);
    $('preview-slide').replaceChildren(svg);
    $('slide-position').textContent = `Slide ${position + 1} dari ${slides.length}`;
    $('previous-slide').disabled = position === 0;
    $('next-slide').disabled = position === slides.length - 1;
  }
  let directorCategory='financial', directorSnapshot=null;
  const categoryOf=section=>{
    const name=(section.subtitle||section.title||'').toUpperCase();
    if(/REVENUE|SELLING OUT|SELLING IN|MCM|DCM|EBITDA/.test(name)&&!/MTM|RISALAH|DEFINISI/.test(name))return 'financial';
    if(/DOI|NEAR ED/.test(name))return 'doi';
    if(/RECALL|COMPLAIN|KELUHAN/.test(name))return 'recall';
    if(/SERVICE LEVEL|ISSUE BB|OUT OF STOCK|RECEIVING FG/.test(name))return 'service';
    return 'other';
  };
  if(director)window.TmBodDirectorPresentation={
    select:async category=>{directorCategory=category;if(directorSnapshot)await openPreview(directorSnapshot.sections,directorSnapshot.quarter,0);},
    categoryOf
  };
  async function openPreview(savedSections, savedQuarter, selectedIndex) {
    if(director){
      directorSnapshot={sections:savedSections,quarter:savedQuarter};
      savedSections=savedSections.filter(section=>categoryOf(section)===directorCategory);
      selectedIndex=-1;
      window.dispatchEvent(new CustomEvent('tm-bod-category',{detail:directorCategory}));
    }

    const version = ++previewVersion;
    applyPreviewVisibility();
    applyPreviewVisibility();
    $('preview-download').disabled = true;
    try {
      const restoredSlides = await Promise.all(savedSections.map(async ({ title, subtitle, value, rich }) => {
        const layout = [
          { ...fitText(title, 32, 710, 70, 16), x: 190, y: 18 },
          { ...fitText(subtitle, 24, 820, 54, 14), x: 34, y: 96 },
          { ...fitText(value, 24, 820, 310, 10), x: 34, y: 158 }
        ];
        const slide={name:subtitle||title,fields:layout.map(item=>item.lines.join('\n')),fontSizes:layout.map(item=>item.size),layout,bodyImage:''};
        window.TmBodLayoutEditor?.applySlide(slide,window.TmBodAnnual?.design,fitText);
        const customBox=window.TmBodAnnual?.design?.sections?.analysis?.boxes?.[2];
        const placed=window.TmBodTemplateImages?.analysisPlacement(rich,window.TmBodAnnual?.design?.sections?.analysis)||{rich,sources:[],images:[]};slide.analysisImages=placed.sources;slide.placedImages=placed.images;
        const body=placed.rich&&(placed.rich.html||placed.rich.text||placed.rich.images?.length||placed.rich.image)&&!customBox?.text&&customBox?.enabled!==false?await window.TmBodEditor.bodyImage(placed.rich,slide.layout[2].size,customBox):null;
        slide.bodyImage=body?.data||'';slide.bodyOverflow=body?.overflow||false;return slide;
      }));
      if (version !== previewVersion || savedQuarter !== $('quarter').value) return;
      slides = restoredSlides;
      quarter = savedQuarter;
      const date = $('cover-date').value;
      const year = $('cover-year').value;
      const dateLabel = date ? new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'Asia/Jakarta' }).format(new Date(date + 'T12:00:00+07:00')) : '';
      const coverLayout = [
        { ...fitText('Tinjauan Manajemen BOD', 42, 500, 60, 24), x: 40, y: 164 },
        { ...fitText(`${quarter} - ${year}`, 42, 500, 60, 24), x: 40, y: 218 },
        { ...fitText(dateLabel, 24, 500, 40, 16), x: 40, y: 324 }
      ];
      slides.unshift({ type: 'cover', name: 'Cover', fields: coverLayout.map(item => item.lines.join('\n')), fontSizes: coverLayout.map(item => item.size), layout: coverLayout, bodyImage: '' });
      const dividers = [
        { after: /^Executive Summary$/i, type: 'manufacturing-support', name: 'Manufacturing & Support' },
        { after: /^Rekap keluhan OEM\s*\(justified\)$/i, type: 'marketing-sales', name: 'Marketing & Sales' }
      ];
      // Locate source analyses by title so added dividers do not shift later anchors.
      const insertions = dividers.map(divider => ({ ...divider, index: savedSections.findIndex(section => divider.after.test(section.title.trim())) })).filter(divider => divider.index >= 0);
      insertions.sort((a, b) => b.index - a.index).forEach(divider => {
        slides.splice(divider.index + 2, 0, { type: divider.type, name: divider.name, fields: ['', '', ''], fontSizes: [24,24,24], layout: [], bodyImage: '' });
      });
      const design=window.TmBodAnnual?.design;
      if(design?.sections?.closing)slides.push({type:'closing',name:'Closing',fields:['Terima kasih','',''],fontSizes:[36,24,20],layout:[],bodyImage:''});
      if(window.TmBodLayoutEditor)slides.forEach(slide=>window.TmBodLayoutEditor.applySlide(slide,design,fitText,{kuartal:quarter,tahun:year,tanggal:dateLabel}));
      position = selectedIndex + 1 + insertions.filter(divider => selectedIndex > divider.index).length;
      render();
      const tooLong = slides.some(slide => slide.bodyOverflow || slide.layout.some(item => item.overflow) || slide.fields.some(value => new TextEncoder().encode(value).length > 12000));
      $('preview-status').textContent = tooLong ? 'Ada analisis terlalu panjang untuk satu slide. Ringkas isinya lalu simpan kembali sebelum mengunduh.' : '';
      $('preview-download').disabled = tooLong;
      if(director)$('download').disabled=tooLong;
    } catch (error) { if (version === previewVersion) $('preview-status').textContent = error.message; }
  }
  // Base values keep their original indices; inserted slides use stable IDs.
  const customKey = q => q + '-custom-slides';
  let customSections = [];
  const baseId = section => section.dataset.templateId || 'base-' + sections.indexOf(section);
  function allSections() { return window.TmBodEditor?.initEditor ? Array.from(document.querySelectorAll('main section.analysis')) : sections; }
  function sectionId(section) { return section.dataset?.customId || baseId(section); }
  function savedCustom(q) { return Array.isArray(drafts[customKey(q)]) ? drafts[customKey(q)] : []; }
  function savedValue(section, q, values, customs) {
    if (section.dataset?.customId) return customs.find(item => item.id === section.dataset.customId)?.value || '';
    const value=values[sections.indexOf(section)] || '';
    return window.TmBodIncoming?.merge(section,value) || value;
  }
  function snapshotSections(ordered, q, values, customs) {
    return ordered.map(item => {
      const rich = readValue(savedValue(item, q, values, customs));
      const record = item.dataset?.customId ? customs.find(saved => saved.id === item.dataset.customId) : null;
      return { title: record ? record.title : Array.from(item.querySelectorAll('h3'), node => node.textContent.trim()).join(' '),
        subtitle: record ? '' : Array.from(item.querySelectorAll('h4'), node => node.textContent.trim()).join(' '), value: rich.text.trim(), rich };
    });
  }
  async function deleteCustomSlide(section) {
    if (busy || loadingContent) return;
    const q = $('quarter').value;
    const before = allSections();
    const selectedIndex = Math.max(0, before.indexOf(section) - 1);
    const ordered = before.filter(item => item !== section);
    const records = [];
    ordered.forEach((item, index) => {
      if (!item.dataset?.customId) return;
      const saved = savedCustom(q).find(record => record.id === item.dataset.customId);
      records.push({ id: item.dataset.customId, after: sectionId(ordered[index - 1]), title: saved?.title || 'Slide baru', value: saved?.value || '' });
    });
    const next = { ...drafts, [customKey(q)]: records };
    busy = true; disableSaving(true); $('quarter').disabled = true;
    try { await persistDraft(next, q); }
    catch (error) { section.querySelector('.section-save-status').textContent = error.message; return; }
    finally { busy = false; disableSaving(false); $('quarter').disabled = false; }
    records.forEach(record => { const item = customSections.find(item => item.dataset.customId === record.id); item.dataset.after = record.after; });
    if (section.nextElementSibling?.classList.contains('add-slide-row')) section.nextElementSibling.remove();
    section.remove(); customSections = customSections.filter(item => item !== section);
    const values = Array.isArray(drafts[q]) ? drafts[q] : [];
    busy = true; disableSaving(true); $('quarter').disabled = true;
    try { await openPreview(snapshotSections(ordered, q, values, records), q, Math.min(selectedIndex, ordered.length - 1)); }
    finally { busy = false; disableSaving(false); $('quarter').disabled = false; }
    $('report-search')?.dispatchEvent(new Event('input'));
  }
  let previousGeneration = 0;
  async function showPreviousQuarter(ordered, year, q) {
    if (!window.TmBodPrevious) return;
    const generation = ++previousGeneration;
    ordered.forEach(section => section.querySelector('.previous-quarter')?.remove());
    const previous = window.TmBodPrevious.period(year, q);
    const data = readOnly ? {} : window.TmBodPrevious.stored(localStorage, previous.year);
    let incoming = [], unavailable = false, contentUnavailable = false;
    try {
      const content = await window.TmBodContentStore.load(previous.year, previous.quarter);
      if (content) Object.assign(data, content);
    } catch (_) { contentUnavailable = true; }
    try { incoming = await window.TmBodIncoming?.fetchNotes(previous.year, previous.quarter) || []; }
    catch (_) { unavailable = true; }
    if (generation !== previousGeneration || year !== $('cover-year').value || q !== $('quarter').value) return;
    ordered.forEach(section => {
      const local = window.TmBodPrevious.value(data, previous.quarter, sectionId(section), window.TmBodAnnual?.baselineIds);
      const value = window.TmBodIncoming?.merge(section, local, incoming) || local;
      const rich = readValue(value);
      const filled = !!(rich.text.trim() || rich.html || rich.images?.length || rich.image);
      const panel = document.createElement('div'); panel.className = 'previous-quarter';
      const heading = document.createElement('h5'); heading.textContent = `Isi kuartal sebelumnya — ${previous.quarter} ${previous.year}`;
      const content = document.createElement('div'); content.className = 'previous-quarter-content';
      if (rich.html) content.innerHTML = rich.html; // readValue sanitizes saved rich text.
      else { content.textContent = rich.text || 'Belum ada isi pada kuartal sebelumnya.'; content.style.whiteSpace = 'pre-wrap'; }
      (rich.images || (rich.image ? [rich.image] : [])).forEach(src => {
        const image = document.createElement('img'); image.src = src; image.alt = 'Gambar analisis kuartal sebelumnya'; content.append(image);
      });
      panel.append(heading, content);
      if (unavailable || contentUnavailable) {
        const warning = document.createElement('p'); warning.textContent = 'Sebagian isi kuartal sebelumnya belum dapat dimuat dari database. Cadangan browser ditampilkan jika tersedia.'; panel.append(warning);
      }
      if (filled) {
        const copy = document.createElement('button'); copy.type = 'button'; copy.className = 'btn save'; copy.textContent = 'Gunakan kembali';
        const confirmation = document.createElement('div'); confirmation.hidden = true;
        const explanation = document.createElement('p'); explanation.textContent = 'Isi editor saat ini akan diganti. Isi kuartal sebelumnya tetap tersimpan.';
        const yes = document.createElement('button'); yes.type = 'button'; yes.className = 'btn save'; yes.textContent = 'Ganti isi editor';
        const no = document.createElement('button'); no.type = 'button'; no.className = 'btn cancel'; no.textContent = 'Batal';
        confirmation.append(explanation, yes, no); panel.append(copy, confirmation);
        const apply = () => {
          if (busy || loadingContent || year !== $('cover-year').value || q !== $('quarter').value) return;
          const field = section.querySelector('textarea');
          if (field.richEditor?.pending()) return;
          setSectionLocked(section, false);
          if (field.richEditor) field.richEditor.set(rich); else field.value = rich.text;
          confirmation.hidden = true;
          field.dispatchEvent(new Event('input', { bubbles: true }));
          section.querySelector('.section-save-status').textContent = `Isi ${previous.quarter} disalin. Sesuaikan lalu klik Simpan untuk menyimpan ${q}.`;
          section.querySelector('.rich-editor')?.focus();
        };
        copy.onclick = () => {
          if (busy || loadingContent) return;
          const field = section.querySelector('textarea');
          const current = readValue(field.richEditor ? field.richEditor.get() : field.value);
          if (current.text.trim() || current.html || current.images?.length) confirmation.hidden = false;
          else apply();
        };
        yes.onclick = apply; no.onclick = () => { confirmation.hidden = true; };
      }
      section.append(panel);
    });
  }
  function hasSavedValue(value) { return value !== null && typeof value === 'object' || typeof value === 'string' && value.trim() !== ''; }
  function setSectionLocked(section, locked) {
    if (!window.TmBodEditor?.initEditor) return;
    section._locked = locked;
    section.classList.toggle('slide-locked', locked);
    const field = section.querySelector('textarea'); field.richEditor?.setLocked(locked);
    const title = section.querySelector('.slide-title'); if (title) title.disabled = locked;
    section.querySelector('.section-save').hidden = locked;
    const edit = section.querySelector('.edit-slide'); if (edit) edit.hidden = !locked;
  }
  function bindSave(section) {
    const button = section.querySelector('.section-save');
    const status = section.querySelector('.section-save-status');
    const field = section.querySelectorAll('textarea')[0];
    if (window.TmBodEditor?.initEditor) {
      const edit = document.createElement('button'); edit.type = 'button'; edit.className = 'btn cancel edit-slide'; edit.textContent = 'Edit'; edit.hidden = true;
      edit.onclick = () => { if (busy || loadingContent) return; setSectionLocked(section, false); status.textContent = ''; (section.querySelector('.slide-title') || section.querySelector('.rich-editor')).focus(); };
      button.parentElement.append(edit);
    }
    button.onclick = async () => {
      if (busy || loadingContent || section._locked) return;
      if (!hasAnalysisContent(field.richEditor ? field.richEditor.get() : field.value)) { updateSaveState(section); return; }
      if (field.richEditor?.pending()) { status.textContent = 'Tunggu sampai gambar selesai dimuat, lalu klik Simpan.'; return; }
      const q = $('quarter').value;
      const values = fields.map((_, index) => Array.isArray(drafts[q]) ? drafts[q][index] || '' : '');
      const customs = customSections.map(item => {
        const previous = savedCustom(q).find(saved => saved.id === item.dataset.customId);
        return { id: item.dataset.customId, after: item.dataset.after, title: previous?.title || 'Slide baru', value: previous?.value || '' };
      });
      const value = field.richEditor ? field.richEditor.get() : field.value;
      if (section.dataset?.customId) {
        const title = section.querySelector('.slide-title').value.trim();
        if (!title) { status.textContent = 'Isi judul slide terlebih dahulu.'; section.querySelector('.slide-title').focus(); return; }
        const record = customs.find(item => item.id === section.dataset.customId); record.title = title; record.value = value;
      } else values[sections.indexOf(section)] = value;
      const next = { ...drafts, [q]: values, [q+'-section-ids']:sections.map(section=>section.dataset.templateId||baseId(section)), [q+'-section-values']:{...(drafts[q+'-section-values']||{}),...Object.fromEntries(sections.map((section,i)=>[section.dataset.templateId||baseId(section),values[i]]))}, [customKey(q)]: customs };
      busy = true; disableSaving(true); $('quarter').disabled = true;
      customSections.forEach(item => { item.querySelector('.section-save').disabled = true; });
      status.textContent = 'Menyimpan ke database…';
      try { await persistDraft(next, q); }
      catch (error) { status.textContent = error.message; return; }
      finally {
        busy = false; disableSaving(false); $('quarter').disabled = false;
        customSections.forEach(item => { updateSaveState(item); });
      }
      const ordered = allSections();
      const savedSections = snapshotSections(ordered, q, values, customs);
      busy = true; disableSaving(true); customSections.forEach(item => { item.querySelector('.section-save').disabled = true; });
      $('quarter').disabled = true;
      setSectionLocked(section, true);
      status.textContent = 'Tersimpan di database.';
      try { await openPreview(savedSections, q, ordered.indexOf(section)); }
      finally { busy = false; disableSaving(false); customSections.forEach(item => { updateSaveState(item); }); $('quarter').disabled = false; }
    };
    field.addEventListener('input', () => { updateSaveState(section, busy || loadingContent); status.textContent = 'Ada perubahan. Klik Simpan pada kotak ini untuk memperbarui preview.'; });
    updateSaveState(section);
  }
  function addControl(section) {
    if (section.nextElementSibling?.classList.contains('add-slide-row')) return;
    const row = document.createElement('div'); row.className = 'add-slide-row';
    const button = document.createElement('button'); button.type = 'button'; button.textContent = '+ Tambah slide';
    button.onclick = () => {
      if (busy || loadingContent) return;
      if (allSections().length >= 190) { alert('Jumlah slide sudah mencapai batas.'); return; }
      const item = createCustom({ id: 'custom-' + crypto.randomUUID(), after: sectionId(section), title: '', value: '' }, section);
      if ($('report-search')) { $('report-search').value = ''; $('report-search').dispatchEvent(new Event('input')); }
      item.querySelector('.slide-title').focus();
    };
    row.append(button); section.after(row);
  }
  function createCustom(record, anchor) {
    const section = document.createElement('section'); section.className = 'analysis';
    section.dataset.customId = record.id; section.dataset.after = record.after;
    const label = document.createElement('label'); label.textContent = 'Judul slide';
    const title = document.createElement('input'); title.className = 'slide-title'; title.type = 'text'; title.placeholder = 'Masukkan judul slide'; title.maxLength = 200; title.value = record.title;
    label.append(title);
    const field = document.createElement('textarea'); field.placeholder = 'Tulis isi di sini…';
    const acts = document.createElement('div'); acts.className = 'acts';
    const button = document.createElement('button'); button.type = 'button'; button.className = 'btn save section-save'; button.textContent = 'Simpan'; acts.append(button);
    const remove = document.createElement('button'); remove.type = 'button'; remove.className = 'btn delete-slide'; remove.textContent = 'Hapus slide'; remove.onclick = () => deleteCustomSlide(section); acts.prepend(remove);
    const status = document.createElement('p'); status.className = 'section-save-status'; status.setAttribute('role','status');
    section.append(label, field, acts, status);
    const row = anchor.nextElementSibling;
    if (row?.classList.contains('add-slide-row')) row.after(section); else anchor.after(section);
    customSections.push(section); window.TmBodEditor.initEditor(section, allSections().length);
    field.richEditor.set(record.value); bindSave(section); addControl(section);
    setSectionLocked(section, hasSavedValue(record.value));
    title.addEventListener('input', () => { status.textContent = 'Judul berubah. Klik Simpan untuk memperbarui slide.'; });
    return section;
  }
  function restoreCustomSlides() {
    customSections.forEach(section => { if (section.nextElementSibling?.classList.contains('add-slide-row')) section.nextElementSibling.remove(); section.remove(); }); customSections = [];
    sections.forEach(addControl);
    const records = savedCustom($('quarter').value);
    const byId = new Map(sections.map(section => [sectionId(section), section]));
    // Resolve nested insertions even when records were stored in another order.
    let remaining = records.slice();
    for (let pass = 0; remaining.length && pass <= records.length; pass++) {
      const unresolved = [];
      remaining.forEach(record => { const anchor = byId.get(record.after); if (!anchor || typeof record.id !== 'string' || byId.has(record.id)) { unresolved.push(record); return; } byId.set(record.id, createCustom(record, anchor)); });
      if (unresolved.length === remaining.length) break; remaining = unresolved;
    }
  }
  sections.forEach(bindSave);
  $('quarter').addEventListener('change', loadDraft);
  $('cover-year').addEventListener('change',()=>{const year=$('cover-year').value;if(/^20\d{2}$/.test(year)&&Number(year)>=2026)window.TmBodAnnual.navigateYear(year);});
  async function refreshIncoming() {
    try {
      const q=$('quarter').value,year=$('cover-year').value;
      const changed=await window.TmBodIncoming?.load(year,q);
      if(q!==$('quarter').value || year!==$('cover-year').value)return;
      window.TmBodIncoming?.render(sections);
      if(changed && !busy) {
        sections.forEach((section,index)=>{
          if(!window.TmBodIncoming?.isInline(section))return;
          const field=fields[index],current=field.richEditor?field.richEditor.get():field.value;
          const next=window.TmBodIncoming.mergeInline(section,current);
          if(JSON.stringify(next)===JSON.stringify(current))return;
          if(field.richEditor)field.richEditor.set(next);else field.value=readValue(next).text;
          setSectionLocked(section,false);updateSaveState(section);
          statuses[index].textContent='Analisis masuk ke editor. Klik Simpan untuk menyimpan isi slide.';
        });
        const values=Array.isArray(drafts[q])?drafts[q]:[],ordered=allSections();
        const first=ordered.findIndex(section=>hasSavedValue(savedValue(section,q,values,savedCustom(q))));
        if(first>=0)await openPreview(snapshotSections(ordered,q,values,savedCustom(q)),q,slides.length?Math.min(position,ordered.length-1):first);
      }
    } catch (_) { /* Keep the previously loaded analysis visible while offline. */ }
  }
  window.addEventListener('storage',event=>{if(event.key==='tm-bod-incoming-updated')refreshIncoming();});
  window.addEventListener('focus',refreshIncoming);
  setInterval(()=>{if(!document.hidden)refreshIncoming();},15000);
  const today = new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta', year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date());
  $('cover-date').value = today;
  if (!window.TmBodAnnual) $('cover-year').value = today.slice(0, 4);
  loadDraft();
  $('previous-slide').onclick = () => { if (position > 0) { position--; render(); } };
  $('next-slide').onclick = () => { if (position < slides.length - 1) { position++; render(); } };
  $('preview-download').onclick = async () => {
    if (busy || loadingContent) return;
    const format=$('presentation-format')?.value==='pdf'?'pdf':'odp';
    busy = true;
    $('preview-download').disabled = true;
    disableSaving(true);
    $('quarter').disabled = true;
    if($('presentation-format'))$('presentation-format').disabled=true;
    $('preview-status').textContent = 'Menyiapkan unduhan…';
    try {
      const endpoint = location.protocol==='file:'?'http://127.0.0.1:8000/api/report.php?endpoint=tm_bod_download':new URL('../api/report.php?endpoint=tm_bod_download', location.href).href;
      const response = await fetch(endpoint, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ format, year:Number($('cover-year').value), designId:window.TmBodAnnual?.backgrounds?.uploadId||null, slides: slides.map(({ type, fields, fontSizes, bodyImage, analysisImages }) => ({ type, fields, fontSizes, bodyImage, analysisImages })) }) });
      if (!response.ok) {
        let message = `Unduhan gagal (HTTP ${response.status}).`;
        try { message = (await response.json()).message || message; } catch (_) {}
        throw new Error(message);
      }
      const expectedType=format==='pdf'?'application/pdf':'application/vnd.oasis.opendocument.presentation';
      if (!response.headers.get('content-type')?.includes(expectedType)) throw new Error('Server tidak mengembalikan file '+format.toUpperCase()+' yang valid.');
      const url = URL.createObjectURL(await response.blob());
      const link = document.createElement('a');
      link.href = url;
      link.download = `TM-BOD-${quarter}.${format}`;
      document.body.append(link);
      link.click();
      link.remove();
      setTimeout(() => URL.revokeObjectURL(url), 30000);
      $('preview-status').textContent = 'Unduhan selesai.';
    } catch (error) {
      $('preview-status').textContent = error instanceof TypeError
        ? 'Tidak dapat terhubung ke server unduhan. Periksa koneksi dan pastikan server aplikasi aktif, lalu coba lagi.'
        : error.message;
    }
    finally {
      busy = false;
      $('preview-download').disabled = false;
      disableSaving(false);
      $('quarter').disabled = false;
      if($('presentation-format'))$('presentation-format').disabled=false;
    }
  };
})();
