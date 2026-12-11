const assert=require('node:assert/strict');require('../upload/file-manager-groups.js');
const rows=[{section:'UNIT & Revenue · GB 1',uploaded:true,filename:'jan.xlsx',uploaded_by:'gb 1'},{section:'UNIT & Revenue · GB 2',uploaded:false},{section:'TARGET REVENUE · GB 1',uploaded:true,annual:true},{section:'complaint - Accident',uploaded:false}];
const groups=FileManagerGroups.groups(rows);assert.equal(groups.length,2);assert.equal(groups[0].name,'Realisasi selling out');assert.equal(groups[0].items.length,2);assert.equal(groups[0].uploaded,1);assert.equal(groups[0].items[1].index,1);assert.equal(groups[0].items[1].detail,'GB 2');assert.equal(groups[1].items[0].detail,'Umum');
assert.equal(FileManagerGroups.groups(rows,'selling out').length,1);assert.equal(FileManagerGroups.groups(rows,'GB 2')[0].items.length,2);assert.equal(FileManagerGroups.groups(rows,'JAN.XLSX').length,1);assert.equal(FileManagerGroups.groups(rows,'tidak ada').length,0);assert.equal(FileManagerGroups.groups(rows,'belum diunggah').length,2);assert.equal(rows[0].section,'UNIT & Revenue · GB 1');
console.log('PASS grouping, renamed labels, uploaded/missing counts, search, original lock indexes and source identifiers preserved. Dummy data only.');

assert.equal(FileManagerGroups.groups([{section:'REVENUE VERSI EDP MNJ Target',uploaded:false},{section:'REVENUE VERSI EDP MNJ Target · GB 1',uploaded:false},{section:'TARGET REVENUE',uploaded:true},{section:'TARGET UNIT SELL OUT',uploaded:true}]).length,0);

assert.equal(FileManagerGroups.groups([{section:'TOP 10 NEAR ED',uploaded:false},{section:'Revenue Konimex Selling Out',uploaded:false},{section:'NEAR ED',uploaded:true}]).length,1);
const combined=FileManagerGroups.groups([{section:'BIAYA',uploaded:true},...Array.from({length:6},(_,i)=>({section:'BIAYA · GB '+(i+1),uploaded:i<4}))])[0];
assert.equal(combined.items.length,6);assert.equal(combined.uploaded,4);assert.equal(combined.state,'partial');assert.equal(combined.common.section,'BIAYA');assert.equal(combined.items[0].index,1);
assert.equal(FileManagerGroups.groups([{section:'MTM',uploaded:false}])[0].state,'empty');assert.equal(FileManagerGroups.groups([{section:'MNJ',uploaded:true}])[0].state,'complete');
console.log('PASS six-GB denominator, common admin lock record retained, complete/partial/empty status.');
