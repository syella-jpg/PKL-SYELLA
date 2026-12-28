/* Local-only suggestions. Upload parsers remain the final source of validation. */
(function (root) {
  'use strict';
  const normalize = value => String(value || '').toUpperCase().replace(/[_\s]+/g, ' ').trim();
  function detect(book, filename) {
    const names = book.SheetNames.map(normalize);
    const labels = [];
    for (const name of book.SheetNames) {
      for (const [address, cell] of Object.entries(book.Sheets[name])) {
        if (!/^[A-Z]+\d+$/.test(address) || Number(address.match(/\d+/)[0]) > 1000) continue;
        if (typeof cell.v === 'string') labels.push(normalize(cell.v));
      }
    }
    const text = labels.join('\n');
    const file = normalize(filename);
    const mnjMetaName=book.SheetNames.find(name=>String(name).trim().toUpperCase()==='_TEMPLATE');
    const mnjMeta=mnjMetaName?book.Sheets[mnjMetaName]:null;
    if(String(mnjMeta?.A1?.v||'').trim()==='KONIMEX_MNJ_V1'){
      const period=String(mnjMeta?.A2?.v||'').trim().match(/^(20\d{2})-(0[1-9]|1[0-2])$/);
      return {choices:[{section:'MNJ',label:'MNJ'}],year:period?Number(period[1]):null,month:period?Number(period[2]):null};
    }
    // Recognize the DCM table separately from BOD MNJ's promotion/operating-cost report.
    const mnjTitles=labels.map(label=>label.match(/^DISTRIBUTOR CONTRIBUTION MARGIN\s+(20\d{2})$/)).filter(Boolean);
    if(mnjTitles.length&&['DCM','REVENUE','BIAYA','TARGET AWAL','TARGET ROLLING','AKTUAL'].every(label=>labels.includes(label))){
      const years=[...new Set(mnjTitles.map(match=>Number(match[1])))];
      const aliases=['JANUARI|JANUARY|JAN','FEBRUARI|FEBRUARY|FEB','MARET|MARCH|MAR','APRIL|APR','MEI|MAY','JUNI|JUNE|JUN','JULI|JULY|JUL','AGUSTUS|AUGUST|AGT|AGS|AUG','SEPTEMBER|SEP','OKTOBER|OCTOBER|OKT|OCT','NOVEMBER|NOPEMBER|NOV|NOP','DESEMBER|DECEMBER|DES|DEC'];
      const months=[...new Set(labels.flatMap(label=>aliases.flatMap((alias,index)=>new RegExp('^YTD\\s+(?:'+alias+')$').test(label)?[index+1]:[])))];
      return {choices:[{section:'MNJ',label:'MNJ'}],year:years.length===1?years[0]:null,month:months.length===1?months[0]:null};
    }
    if(book.Sheets._TEMPLATE?.A1?.v==='KONIMEX_COMPLAINT_V1'){const period=String(book.Sheets._TEMPLATE?.A2?.v||'').match(/^(20\d{2})-(0[1-9]|1[0-2])$/);return {choices:[{section:'complaint - Accident',label:'complaint - Accident'}],year:period?Number(period[1]):null,month:period?Number(period[2]):null};}
    if(book.Sheets._TEMPLATE?.A1?.v==='KONIMEX_BRANCH_AVAILABILITY_V1'){const period=String(book.Sheets._TEMPLATE?.A2?.v||'').match(/^(20\d{2})-(0[1-9]|1[0-2])$/);return {choices:[{section:'BRANCH AVAILABILITY',label:'BRANCH AVAILABILITY'}],year:period?Number(period[1]):null,month:period?Number(period[2]):null};}
    if(book.Sheets._TEMPLATE?.A1?.v==='KONIMEX_COST_SAVING_V1'){const period=String(book.Sheets._TEMPLATE?.A2?.v||'').match(/^(20\d{2})-(0[1-9]|1[0-2])$/);return {choices:[{section:'COST SAVING',label:'COST SAVING'}],year:period?Number(period[1]):null,month:period?Number(period[2]):null};}
    if(book.Sheets._TEMPLATE?.A1?.v==='KONIMEX_DOI_V1'){const period=String(book.Sheets._TEMPLATE?.A2?.v||'').match(/^(20\d{2})-(0[1-9]|1[0-2])$/);return {choices:[{section:'DOI',label:'DOI'}],year:period?Number(period[1]):null,month:period?Number(period[2]):null};}
    if(book.Sheets._TEMPLATE?.A1?.v==='KONIMEX_NEAR_ED_V1'){const period=String(book.Sheets._TEMPLATE?.A4?.v||'').match(/^(20\d{2})-(0[1-9]|1[0-2])$/);return {choices:[{section:'NEAR ED',label:'NEAR ED'}],year:period?Number(period[1]):null,month:period?Number(period[2]):null};}
    const distrMonths=['JANUARI','FEBRUARI','MARET','APRIL','MEI','JUNI','JULI','AGUSTUS','SEPTEMBER','OKTOBER','NOVEMBER','DESEMBER'];
    const distrShort=['JAN','FEB','MAR','APR','MAY','JUN','JUL','AUG','SEP','OCT','NOV','DEC'];
    if(labels.includes('SERVICE LEVEL')&&labels.some(v=>/^EKSTERNAL\s*\(MNJ TO OUTLET\)/.test(v))&&labels.some(v=>/^INTERNAL\s*\(KX TO MNJ\)/.test(v))){
      const years=labels.map(v=>v.match(/^TH\.\s*(20\d{2})$/)?.[1]).filter(Boolean).map(Number);
      const period=file.match(/(?:^|[^0-9])(20\d{2})-(0[1-9]|1[0-2])(?:[^0-9]|$)/);
      const year=years.length?Math.max(...years):period?Number(period[1]):null;
      return {choices:[{section:'SERVICE LEVEL',label:'SERVICE LEVEL'}],year,month:period&&Number(period[1])===year?Number(period[2]):null};
    }
    if(labels.includes('NAMA PRODUK')&&labels.includes('RENCANA LAUNCH')&&labels.includes('REALISASI LAUNCH')){
      const period=file.match(/(?:^|[^0-9])(20\d{2})-(0[1-9]|1[0-2])(?:[^0-9]|$)/);
      return {choices:[{section:'LAUNCH',label:'LAUNCH'}],year:period?Number(period[1]):null,month:period?Number(period[2]):null};
    }
    const bodJmlSdmHeaders=['KETERANGAN','REAL 2025','PLAN 2026','PLAN S/D BULAN INI','REAL S/D BULAN INI','SELISIH'];
    if(bodJmlSdmHeaders.every(header=>labels.includes(header))){
      const period=file.match(/(?:^|[^0-9])(20\d{2})-(0[1-9]|1[0-2])(?:[^0-9]|$)/);
      return {choices:[{section:'BOD JML SDM',label:'BOD JML SDM'}],year:period?Number(period[1]):null,month:period?Number(period[2]):null};
    }
    // LibreOffice may prepend author/timestamp metadata to the JT header cell.
    // Match the visible legend marker anywhere in that cell, including its final line.
    if(names.includes('DAFTAR') && labels.some(label=>/(?:^|\s)JT(?:\s|$)/.test(label))) {
      const periods=labels.map(label=>label.match(/^YTD\s+(JAN|FEB|MAR|APR|MAY|JUN|JUL|AUG|SEP|OCT|NOV|DEC)\s+(20\d{2})$/)).filter(Boolean);
      const unique=[...new Map(periods.map(m=>[m[1]+m[2],m])).values()];
      const filenamePeriod=file.match(/(?:^|[^0-9])(20\d{2})-(0[1-9]|1[0-2])(?:[^0-9]|$)/);
      const year=unique.length===1?Number(unique[0][2]):!unique.length&&filenamePeriod?Number(filenamePeriod[1]):null;
      const month=unique.length===1?distrShort.indexOf(unique[0][1])+1:!unique.length&&filenamePeriod?Number(filenamePeriod[2]):null;
      return {choices:[{section:'DAFTAR',label:'DAFTAR'}],year,month};
    }
    const bodBiSignature=names.includes('BOD BI.OPR')&&names.includes('BOD BI.SDM')&&labels.includes('MATA ANGGARAN')&&labels.includes('REALISASI');
    const bodBiPeriods=labels.map(label=>label.match(/^BOD BI\.OPR\s*&\s*BOD BI\.SDM.*PERIODE\s*:\s*S\/D\s+([A-Z]+)\s+(20\d{2})$/)).filter(Boolean);
    if(bodBiSignature||bodBiPeriods.length){
      const relevant=bodBiPeriods.length?bodBiPeriods:labels.map(label=>label.match(/PERIODE\s*:\s*S\/D\s+([A-Z]+)\s+(20\d{2})$/)).filter(Boolean);
      const years=[...new Set(relevant.map(m=>Number(m[2])))],months=relevant.map(m=>distrMonths.indexOf(m[1])+1);
      const filenamePeriod=file.match(/(?:^|[^0-9])(20\d{2})-(0[1-9]|1[0-2])(?:[^0-9]|$)/);
      const year=years.length===1?years[0]:!years.length&&filenamePeriod?Number(filenamePeriod[1]):null;
      const month=years.length===1&&months.length&&months.every(Boolean)?Math.max(...months):!years.length&&filenamePeriod?Number(filenamePeriod[2]):null;
      return {choices:[{section:'BOD BI.Opr & BOD BI.SDM',label:'BOD BI.Opr & BOD BI.SDM'}],year,month};
    }
    const databaseSignature=['NAMA PRODUK','GB','QTY','SAT','NILAI','BULAN','TAHUN'].every(label=>labels.includes(label))&&labels.some(label=>/^DATABASE JAN SD /.test(label));
    const paretoSignature=names.includes('DATA PARETO UPB')&&['DATA PARETO UPB','BERDASARKAN UNIT PRODUK','BERDASARKAN RUPIAH PRODUK'].every(label=>labels.includes(label));
    if(databaseSignature||paretoSignature){
      const choices=[];if(databaseSignature)choices.push({section:'UPB DISTR',label:'UPB DISTR'});if(paretoSignature)choices.push({section:'DATA PARETO UPB',label:'DATA PARETO UPB'});
      const periods=[];let valid=true;
      const monthly=book.SheetNames.filter(name=>distrMonths.includes(normalize(name)));
      const relevant=databaseSignature?(monthly.length?monthly:book.SheetNames.filter(name=>normalize(name)==='DATABASE UPB')):book.SheetNames.filter(name=>normalize(name)==='DATA PARETO UPB');
      for(const name of relevant){
        const prefix=databaseSignature?'DATABASE':'PERIODE';
        const matches=Object.values(book.Sheets[name]).filter(cell=>typeof cell?.v==='string').map(cell=>normalize(cell.v).match(new RegExp('^'+prefix+' JAN SD ([A-Z]+) (20\\d{2})$'))).filter(Boolean);
        const unique=[...new Map(matches.map(m=>[m[1]+m[2],m])).values()];
        if(unique.length!==1){valid=false;continue;}
        const m=unique[0],month=distrShort.indexOf(m[1])+1;
        if(!month||(monthly.length&&distrMonths[month-1]!==normalize(name))){valid=false;continue;}
        periods.push({year:Number(m[2]),month});
      }
      const years=[...new Set(periods.map(p=>p.year))],last=periods.length?Math.max(...periods.map(p=>p.month)):null;
      if(monthly.length&&(last!==monthly.length||periods.length!==monthly.length))valid=false;
      return {choices,year:valid&&years.length===1?years[0]:null,month:valid&&years.length===1?last:null};
    }
    // NON BJ has its own annual summary and BB/BK/WIP detail blocks.
    // Read the headings so renamed files and shifted rows remain recognizable.
    const nonBjTitle=/UPB\s+NON\s+BJ\s+KONIMEX\s+TH\.?\s*(20\d{2})/;
    if(labels.some(label=>nonBjTitle.test(label)) &&
      [/UPB\s+BAHAN\s+BAKU/,/UPB\s+BAHAN\s+KEMAS/,/UPB\s+WIP/].every(pattern=>pattern.test(text))){
      const years=[...new Set(labels.map(label=>label.match(nonBjTitle)?.[1]).filter(Boolean))];
      const aliases=['JANUARI|JANUARY|JAN','FEBRUARI|FEBRUARY|FEB','MARET|MARCH|MAR','APRIL|APR','MEI|MAY','JUNI|JUNE|JUN','JULI|JULY|JUL','AGUSTUS|AUGUST|AGT|AGS|AUG','SEPTEMBER|SEP','OKTOBER|OCTOBER|OKT|OCT','NOVEMBER|NOPEMBER|NOV|NOP','DESEMBER|DECEMBER|DES|DEC'];
      const months=[...new Set(labels.flatMap(label=>aliases.flatMap((alias,i)=>new RegExp('\\bYTD\\s+(?:'+alias+')\\b').test(label)?[i+1]:[])))];
      return {choices:[{section:'UPB non BJ',label:'UPB non BJ'}],year:years.length===1?Number(years[0]):null,month:months.length===1?months[0]:null};
    }
    // UPB tabs are cumulative. The latest monthly tab determines the upload
    // period; conclusion headers and renamed filenames must not override it.
    const upbNames=['JANUARI','FEBRUARI','MARET','APRIL','MEI','JUNI','JULI','AGUSTUS','SEPTEMBER','OKTOBER','NOVEMBER','DESEMBER'];
    const upbSignature=/SUB TOTAL GB/.test(text)&&/KUANTITI/.test(text)&&/NILAI\s*\(RP\.?\)/.test(text)
      &&['FARMASI','SOBISCO','CANDY'].every(label=>labels.includes(label));
    if(upbSignature){
      const monthly=book.SheetNames.filter(name=>upbNames.includes(normalize(name)));
      const periods=[];let mismatch=false;
      for(const name of (monthly.length?monthly:book.SheetNames.filter(name=>!['REKAP','KESIMPULAN'].includes(normalize(name))))){
        const headings=Object.entries(book.Sheets[name]).filter(([address,cell])=>/^[A-Z]+\d+$/.test(address)&&typeof cell?.v==='string').map(([,cell])=>normalize(cell.v));
        const matches=headings.map(value=>value.match(/^MULAI\s+01\/(20\d{2})\s+HINGGA\s+(0?[1-9]|1[0-2])\/(20\d{2})$/)).filter(Boolean);
        if(matches.length!==1){mismatch=true;continue;}
        const match=matches[0],month=Number(match[2]);
        if(match[1]!==match[3]||(monthly.length&&upbNames[month-1]!==normalize(name))){mismatch=true;continue;}
        periods.push({year:Number(match[3]),month});
      }
      const years=[...new Set(periods.map(p=>p.year))];
      const last=periods.length?Math.max(...periods.map(p=>p.month)):null;
      const complete=!monthly.length||(last===monthly.length&&periods.length===monthly.length);
      return {choices:[{section:'UPB BJ kx',label:'UPB BJ kx'}],year:!mismatch&&years.length===1?years[0]:null,month:!mismatch&&years.length===1&&complete?last:null};
    }
    // Some ODS readers omit merged subtotal/header cells from the sparse preview.
    // The monthly sheet names and the UPB BJ title remain reliable in that case.
    const upbMonthlyFallback=book.SheetNames.filter(name=>upbNames.includes(normalize(name)));
    const upbTitleFallback=labels.some(label=>label==='UPB BARANG JADI KONIMEX'||label.includes('UPB BJ KX — INPUT PER GB'));
    if(upbMonthlyFallback.length&&(upbTitleFallback||file.includes('UPB BJ KX'))){
      const period=file.match(/(?:^|[^0-9])(20\d{2})-(0[1-9]|1[0-2])(?:[^0-9]|$)/);
      return {choices:[{section:'UPB BJ kx',label:'UPB BJ kx'}],year:period?Number(period[1]):null,month:period?Number(period[2]):null};
    }
    // Downloaded templates declare their destination; shared KPI contents must not
    // turn a known IB template into an ambiguous IB/target upload.
    const metaName = book.SheetNames.find(name => String(name).trim().toUpperCase() === '_TEMPLATE');
    const meta = metaName ? book.Sheets[metaName] : null;
    const marker = String(meta?.A1?.v || '').trim();
    const declaredSection = String(meta?.A2?.v || '').trim();
    let templateSection = null;
    if (marker === 'KONIMEX_INPUT_V1' && ['IB', 'MTM'].includes(declaredSection)) templateSection = declaredSection;
    else if (/^KONIMEX_UNIT_SELL_OUT_V[1-6]$/.test(marker)) templateSection = 'TARGET UNIT SELL OUT';
    else if (/^KONIMEX_ETHICAL_SOURCE_V[1-6]$/.test(marker)) templateSection = 'ETHICAL';
    else if (['KONIMEX_UNIT_REVENUE_V1','KONIMEX_UNIT_REVENUE_V2','KONIMEX_UNIT_REVENUE_V3'].includes(marker)) templateSection = 'UNIT & Revenue';
    else if (['KONIMEX_BIAYA_V1','KONIMEX_BIAYA_V2'].includes(marker)) templateSection = 'BIAYA';
    else if (marker === 'KONIMEX_TARGET_REVENUE_V1') templateSection = 'TARGET REVENUE';
    else if (marker === 'KONIMEX_BOD_KX_SELL_IN_V1') templateSection = 'BOD KX Sell In';
    const choices = [];
    const add = (section, label) => { if (!choices.some(c => c.section === section)) choices.push({ section, label: label || section }); };
    const ethicalSource = ['KONIMEX_ETHICAL_SOURCE_V1', 'KONIMEX_ETHICAL_SOURCE_V2', 'KONIMEX_ETHICAL_SOURCE_V3', 'KONIMEX_ETHICAL_SOURCE_V4', 'KONIMEX_ETHICAL_SOURCE_V5','KONIMEX_ETHICAL_SOURCE_V6'].includes(book.Sheets._TEMPLATE?.A1?.v) || (names.includes('PRODUK NAS') && /TOTAL EXISTING/.test(text) && /\bHNA\b/.test(text) && /\bUNIT\b/.test(text));
    if (ethicalSource) add('ETHICAL');
    if (['KONIMEX_UNIT_REVENUE_V1','KONIMEX_UNIT_REVENUE_V2','KONIMEX_UNIT_REVENUE_V3'].includes(book.Sheets._TEMPLATE?.A1?.v)) add('UNIT & Revenue');
    if (['KONIMEX_UNIT_SELL_OUT_V1','KONIMEX_UNIT_SELL_OUT_V2','KONIMEX_UNIT_SELL_OUT_V3','KONIMEX_UNIT_SELL_OUT_V4','KONIMEX_UNIT_SELL_OUT_V5','KONIMEX_UNIT_SELL_OUT_V6'].includes(book.Sheets._TEMPLATE?.A1?.v)) add('TARGET UNIT SELL OUT');
    if (['KONIMEX_BIAYA_V1','KONIMEX_BIAYA_V2'].includes(book.Sheets._TEMPLATE?.A1?.v)) add('BIAYA');
    if (names.includes('PRODUK NAS') && /TOTAL EXISTING/.test(text) && /\bHNA\b/.test(text)) add('ETHICAL');
    const ibReport = names.some(n => /YFR\s*-\s*IBFM|^YRU$|^IB FARMA$|^IB FOOD$|^IAP$/.test(n));
    if (!ibReport && names.some(n => ['HRU','GM IB'].includes(n)) && /SALES REVENUE.*\(UNIT\)/.test(text)) add('TARGET UNIT SELL OUT');
    if (ibReport) add('IB');
    if (!ethicalSource && names.includes('GMEB') && /EXISTING PRODUCT\s*\(UNIT\)/.test(text)) add('TARGET UNIT SELL OUT', 'Target unit Ethical');
    if (names.some(n => /^PRODUK\s+(NAS|PID|PE_1|PE_2)$/.test(n))) add('ETHICAL', 'Data produk Ethical');
    if (names.some(n => /TARGET.*GB\s*[1-6]/.test(n)) && /\bUNIT\b/.test(text) && /KATEGORI\s*[A-D]/.test(text)) add('TARGET UNIT SELL OUT', 'Target unit GB');
    if (/ROD UNIT TERKECIL DARI UNIT PESAN/.test(text) || /LAPORAN\s*PENJUALAN\s*BULANAN/.test(file)) add('BOD KX Sell In');
    if (/BIAYA PROMOSI MNJ|BIAYA NON PRODUCT/.test(text)) add('BOD MNJ');
    if (/BIAYA EXISTING/.test(text) && /BIAYA NEW PRODUCT/.test(text)) add('BIAYA');
    if (/INCREASE REVENUE/.test(text) || (/BUDGET SPENDING/.test(text) && /\bMTM\b/.test(text))) add('MTM');
    if (!choices.length) {
      if (/REKAP REVENUE PER PRODUCT TAHUN/.test(text)) {
        add('TARGET REVENUE'); add('REVENUE VERSI EDP MNJ Target');
      } else if (/REV TOTAL/.test(text)) {
        add('UNIT & Revenue'); add('REVENUE VERSI EDP MNJ');
      } else if (/REVENUE TAHUN/.test(text) && /EXIST(?:ING)?\s+GB/.test(text) && /NP\s+GB/.test(text)) add('REVENUE VERSI EDP MNJ Target');
    }
    if (templateSection) { choices.length = 0; add(templateSection); }
    // An appendix's left-hand year is authoritative, even with next year's block.
    const first = book.Sheets[book.SheetNames[0]];
    const appendix = choices.some(c => c.section === 'MTM') && /BUDGET SPENDING/.test(text) && normalize(first.A1 && first.A1.v).match(/^Y\s*(20\d{2})$/);
    const fileYears = [...new Set(file.match(/\b20\d{2}\b/g) || [])];
    const titleYears = [...new Set((labels.filter(l => /TAHUN|\bTH\.?\s|LAPORAN PENJUALAN|PERIODE/.test(l)).join(' ').match(/\b20\d{2}\b/g) || []))];
    const bodPeriod = ['KONIMEX_BOD_KX_SELL_IN_V1','KONIMEX_TARGET_REVENUE_V1','KONIMEX_UNIT_REVENUE_V3'].includes(marker) && String(meta?.A4?.v || '').match(/^(20\d{2})-(0[1-9]|1[0-2])$/);
    const year = bodPeriod ? Number(bodPeriod[1]) : appendix ? Number(appendix[1]) : fileYears.length === 1 ? Number(fileYears[0]) : titleYears.length === 1 ? Number(titleYears[0]) : null;
    const aliases = ['JANUARI|JANUARY|JAN','FEBRUARI|FEBRUARY|FEB','MARET|MARCH|MAR','APRIL|APR','MEI|MAY','JUNI|JUNE|JUN','JULI|JULY|JUL','AGUSTUS|AUGUST|AGT|AGS|AUG','SEPTEMBER|SEP','OKTOBER|OCTOBER|OKT|OCT','NOVEMBER|NOPEMBER|NOV|NOP','DESEMBER|DECEMBER|DES|DEC'];
    const monthsIn = input => aliases.flatMap((a,i) => new RegExp('\\b(?:'+a+')\\b').test(input) ? [i+1] : []);
    let months = bodPeriod ? [Number(bodPeriod[2])] : monthsIn(file);
    const isoPeriod = file.match(/\b(20\d{2})-(0[1-9]|1[0-2])(?!\d)/);
    if (!months.length && isoPeriod && Number(isoPeriod[1]) === year) months = [Number(isoPeriod[2])];
    const numericPeriod = file.match(/(?:^|[^\d])(0?[1-9]|1[0-2])[-/](20\d{2})(?!\d)/);
    if (!months.length && numericPeriod && Number(numericPeriod[2]) === year) months = [Number(numericPeriod[1])];
    if (!months.length) months = monthsIn(labels.filter(l => /^(?:BULAN|PERIODE)\s/.test(l) && !/S\s*\/\s*D/.test(l)).join(' '));
    return { choices, year, month: months.length === 1 ? months[0] : null };
  }
  root.detectUploadFile = detect;
  if (typeof module !== 'undefined') module.exports = detect;
})(typeof window === 'undefined' ? globalThis : window);
