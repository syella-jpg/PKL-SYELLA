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
 doc=desktop.loadComponentFromURL(uno.systemPathToFileUrl('/tmp/dummy-cost-report.ods'),'_blank',0,(prop('Hidden',True),prop('UpdateDocMode',3)))
 doc.calculateAll();report=doc.Sheets.getByName('LAPORAN');source=doc.Sheets.getByName('COST SAVING')
 for address,value in [('C52',300),('D52',150),('E45',.5),('F45',1/3),('F52',1)]:
  cell=report.getCellRangeByName(address);assert cell.Error==0 and abs(cell.Value-value)<1e-8,(address,cell.Error,cell.Value,cell.Formula)
 caption=report.getCellRangeByName('B43');assert caption.String=='COST SAVING YTD JAN 2026' and caption.CharColor==0xC00000 and caption.CharWeight>=150,(caption.String,caption.CharColor,caption.CharWeight)
 source.getCellRangeByName('C3').Value=75;doc.calculateAll();assert report.getCellRangeByName('E45').Value==.75
 source.getCellRangeByName('B3').Value=0;doc.calculateAll();assert report.getCellRangeByName('E45').String==''
 print('PASS LibreOffice COST SAVING: formulas recalculate, total/contribution values, red bold original-period caption and zero denominator blank. Dummy only.')

finally:
 if doc:doc.close(True)
 process.terminate()
 try:process.wait(timeout=10)
 except subprocess.TimeoutExpired:process.kill()
