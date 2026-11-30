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
 doc=desktop.loadComponentFromURL(uno.systemPathToFileUrl('/tmp/dummy-ods-formula-references.ods'),'_blank',0,(prop('Hidden',True),prop('UpdateDocMode',3)))
 doc.calculateAll();sheet=doc.Sheets.getByName('LAPORAN')
 for address,expected in [('C43',100),('D43',30),('F43',9)]:
  cell=sheet.getCellRangeByName(address)
  assert cell.Error==0 and cell.Value==expected,(address,cell.Error,cell.Value,cell.Formula)
 text=sheet.getCellRangeByName('E43');assert text.String=='69 – 75',(text.String,text.Formula)
 assert 'ETHICAL' in sheet.getCellRangeByName('C43').Formula
 doc.Sheets.getByName('ETHICAL').getCellRangeByName('C17').Value=200000
 doc.calculateAll();assert sheet.getCellRangeByName('C43').Value==200,'Reference did not follow source sheet'
 assert sheet.getCellRangeByName('C17').Value==7,'Local cell changed'
 print('PASS Calc: ETHICAL source resolves and recalculates, quoted sheet ranges, local references and text DOI; no NULL/NAME errors. Dummy file only.')

finally:
 if doc:doc.close(True)
 process.terminate()
 try:process.wait(timeout=10)
 except subprocess.TimeoutExpired:process.kill()
