"""Generate a synthetic ODP by evaluating download code with all I/O gateways removed.
No HTTP, API request, database or user workbook is used.
"""
import io,json,subprocess,zipfile,sys,xml.etree.ElementTree as ET
from pathlib import Path
root=Path(__file__).resolve().parent.parent
box={'x':123,'y':45,'width':600,'height':90,'size':26,'color':'#123456','align':'center','text':''}
parts=['cover','analysis','manufacturing-support','marketing-sales','closing']
design={'coverColor':'#ffffff','analysisColor':'#111111','sections':{p:{'page':0,'boxes':[dict(box) for _ in range(3)]} for p in parts}}
deleted='--deleted' in sys.argv
if deleted:
 for section in design['sections'].values():section['boxes'][1]['enabled']=False
slides=[{'type':p,'fields':['Synthetic title','Synthetic subtitle','Synthetic body'],'fontSizes':[26,26,26],'bodyImage':''} for p in parts]
# Tiny artificial PNG, used only as a background.
png='data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aX1sAAAAASUVORK5CYII='
dynamic='--analysis-slots' in sys.argv
for section in design['sections'].values():section['images']=[{'x':50,'y':100,'width':200,'height':120,'data':'' if dynamic else png}]
if dynamic:
 for slide in slides:slide['analysisImages']=[png]
fixture={'format':'odp','slides':slides}
php='''<?php
require $argv[1].'/includes/tm_bod_layout.php';
function enforceReportAccess($key){}
$_SERVER['REQUEST_METHOD']='POST';
$source=file_get_contents($argv[1].'/dashboard/tm_bod_download.php');
$source=preg_replace('/require_once\\s+[^;]+;/','',$source);
$source=str_replace('__DIR__',var_export($argv[1].'/dashboard',true),$source);
$source=preg_replace('/\\$input = json_decode[^;]+;/','$input=$GLOBALS["fixture"];',$source);
$source=str_replace('$backgrounds=null;$annualDesign=null;','$backgrounds=$GLOBALS["backgrounds"];$annualDesign=$GLOBALS["design"];',$source);
eval('?>'.$source);
'''
# Pass own fixtures as PHP literals via JSON decoding; never shell interpolation.
setup='$fixture=json_decode('+json.dumps(json.dumps(fixture))+',true);\n$design=json_decode('+json.dumps(json.dumps(design))+',true);\n$backgrounds=json_decode('+json.dumps(json.dumps({p:png for p in parts}))+',true);\n'
php=php.replace("$source=file_get_contents",setup+"$source=file_get_contents",1)
# PHP STDIN is code, not an endpoint call. argv carries only the repository directory.
result=subprocess.run(['php','--',str(root)],input=php.encode(),stdout=subprocess.PIPE,stderr=subprocess.PIPE)
if not result.stdout.startswith(b'PK'):raise AssertionError(result.stdout.decode(errors='replace')+result.stderr.decode())
doc=ET.fromstring(zipfile.ZipFile(io.BytesIO(result.stdout)).read('content.xml'))
ns={'d':'urn:oasis:names:tc:opendocument:xmlns:drawing:1.0','s':'urn:oasis:names:tc:opendocument:xmlns:svg-compatible:1.0','t':'urn:oasis:names:tc:opendocument:xmlns:text:1.0','f':'urn:oasis:names:tc:opendocument:xmlns:xsl-fo-compatible:1.0'}
pages=doc.findall('.//d:page',ns);assert len(pages)==5
for page in pages:
 frames=[f for f in page.findall('d:frame',ns) if f.find('d:text-box',ns) is not None]
 assert len(frames)==(2 if deleted else 3)
 images=[f for f in page.findall('d:frame',ns) if f.find('d:image',ns) is not None]
 assert len(images)==2
 assert abs(float(images[-1].attrib['{'+ns['s']+'}x'][:-2])-(90 if dynamic else 50)*25.4/960)<1e-8
 for f in frames:
  assert abs(float(f.attrib['{'+ns['s']+'}x'][:-2])-123*25.4/960)<1e-8
  assert abs(float(f.attrib['{'+ns['s']+'}width'][:-2])-600*25.4/960)<1e-8
assert len([e for e in doc.iter() if e.attrib.get('{'+ns['f']+'}color')=='#123456'])==(10 if deleted else 15)
assert len([e for e in doc.iter() if e.attrib.get('{'+ns['f']+'}text-align')=='center'])>=(10 if deleted else 15)
print('PASS actual ODP serialization of five synthetic parts: selected backgrounds, 15 text boxes, positions, widths, colors and alignment. No database/API calls.')
