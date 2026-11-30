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
 doc=desktop.loadComponentFromURL(uno.systemPathToFileUrl('/tmp/dummy-ratio-upb-report.ods'),'_blank',0,(prop('Hidden',True),prop('UpdateDocMode',3)))
 doc.calculateAll();sheet=doc.Sheets.getByName('RATIO UPB')
 for address,expected in [('I4',.00015),('H9',.00045),('J16',.01),('H25',.01)]:
  cell=sheet.getCellRangeByName(address);assert cell.Error==0 and abs(cell.Value-expected)<1e-10,(address,cell.Error,cell.Value,cell.Formula)
 assert sheet.getCellRangeByName('E4').CellBackColor==0xE2E2E2
 assert sheet.getCellRangeByName('B4').TopBorder.LineWidth>0
 assert sheet.getCellRangeByName('H24').String=='0.80%'
 assert sheet.getCellRangeByName('I24').String=='0.05%'
 assert sheet.getCellRangeByName('J24').String=='0.15%'
 for row in range(25):
  for col in range(10):
   cell=sheet.getCellByPosition(col,row);assert cell.Error==0,(cell.AbsoluteName,cell.Error,cell.Formula)
 doc.Sheets.getByName('BOD KX SELL IN').getCellRangeByName('C23').Value=4000000;doc.calculateAll()
 assert abs(sheet.getCellRangeByName('I4').Value-.000075)<1e-10
 assert abs(sheet.getCellRangeByName('H9').Value-.000225)<1e-10
 print('PASS LibreOffice RATIO UPB: direct source links calculate and update, percentages show two decimals, table borders/grey cells preserved, no formula errors. Dummy only.')

finally:
 if doc:doc.close(True)
 process.terminate()
 try:process.wait(timeout=10)
 except subprocess.TimeoutExpired:process.kill()
