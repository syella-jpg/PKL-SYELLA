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
 doc=desktop.loadComponentFromURL(uno.systemPathToFileUrl('/tmp/dummy-branch-availability-report.ods'),'_blank',0,(prop('Hidden',True),prop('UpdateDocMode',3)))
 doc.calculateAll();report=doc.Sheets.getByName('LAPORAN');source=doc.Sheets.getByName('BRANCH AVAILABILITY')
 cell=report.getCellRangeByName('F38')
 assert cell.Error==0 and abs(cell.Value-.2)<.000001,(cell.Error,cell.Value,cell.Formula)
 source.getCellRangeByName('D4').Value=.8;doc.calculateAll()
 assert abs(cell.Value-.6)<.000001,cell.Value
 assert report.getCellRangeByName('B37').String=='NON PARETO'
 assert report.getCellRangeByName('B46').String=='PARETO'
 print('PASS LibreOffice: branch growth calculates and tracks source edits through direct links; sections positioned below DOI. Dummy only.')

finally:
 if doc:doc.close(True)
 process.terminate()
 try:process.wait(timeout=10)
 except subprocess.TimeoutExpired:process.kill()
