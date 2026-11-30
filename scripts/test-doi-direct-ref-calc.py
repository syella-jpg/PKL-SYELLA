"""Integration check using generated /tmp dummy workbooks only; no user files or DB."""
import json,os,subprocess,time
import uno
from com.sun.star.beans import PropertyValue

def prop(name,value):
 p=PropertyValue();p.Name=name;p.Value=value;return p
pipe='near_ed_dummy_'+str(os.getpid())
profile='/tmp/lo-near-ed-uno-'+str(os.getpid())
process=subprocess.Popen(['libreoffice','-env:UserInstallation=file://'+profile,'--headless','--norestore','--nodefault','--accept=pipe,name='+pipe+';urp;StarOffice.ServiceManager'],stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
doc=None
try:
 local=uno.getComponentContext();resolver=local.ServiceManager.createInstanceWithContext('com.sun.star.bridge.UnoUrlResolver',local)
 for attempt in range(100):
  try:context=resolver.resolve('uno:pipe,name='+pipe+';urp;StarOffice.ComponentContext');break
  except Exception:
   if attempt==99:raise
   time.sleep(.1)
 desktop=context.ServiceManager.createInstanceWithContext('com.sun.star.frame.Desktop',context)
 doc=desktop.loadComponentFromURL(uno.systemPathToFileUrl('/tmp/dummy-doi-direct-ref.ods'),'_blank',0,(prop('Hidden',True),prop('UpdateDocMode',3)))
 doc.calculateAll()
 with open('/tmp/dummy-doi-direct-ref.json') as f:address=json.load(f)['cell']
 cell=doc.Sheets.getByName('LAPORAN').getCellRangeByName(address)
 assert cell.String=='69 – 75',(cell.String,cell.Formula)
 assert 'IF(' not in cell.Formula.upper(),cell.Formula
 assert 'DOI' in cell.Formula,cell.Formula
 print('PASS LibreOffice: STD shows 69 – 75 through a direct DOI reference, without IF or NAME error.')

finally:
 if doc:doc.close(True)
 process.terminate()
 try:process.wait(timeout=10)
 except subprocess.TimeoutExpired:process.kill()
