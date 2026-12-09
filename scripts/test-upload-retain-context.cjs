const fs = require('node:fs');
const assert = require('node:assert/strict');
const html = fs.readFileSync(require('node:path').join(__dirname, '../upload/page.html'), 'utf8');
const submit = html.slice(html.indexOf('  form.addEventListener("submit"'), html.indexOf('  window.initIbRateField'));
assert.match(submit, /e\.preventDefault\(\)/);
assert.doesNotMatch(submit, /sectionSelect\.value\s*=\s*["']{2}|periodSelect\.value\s*=\s*["']{2}|location\.(?:reload|assign|replace)|form\.reset\(/);
assert.doesNotMatch(submit, /\$\("ibRate"\)\.value\s*=\s*["']{2}/);
assert.match(submit, /clearFile\(\)/);
console.log('PASS upload preserves section, period and exchange rate; no navigation or form reset on submit.');
