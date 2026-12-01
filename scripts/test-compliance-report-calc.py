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
 addresses=json.load(open('/tmp/dummy-compliance-addresses.json'))
 for suffix in ['', '-zero']:
  doc=desktop.loadComponentFromURL(uno.systemPathToFileUrl('/tmp/dummy-compliance-report'+suffix+'.ods'),'_blank',0,(prop('Hidden',True),prop('UpdateDocMode',3)))
  doc.calculateAll();report=doc.Sheets.getByName('LAPORAN');source=doc.Sheets.getByName('complaint - Accident')
  for key,expected in [('farmasi',60),('total',70),('accident',3)]:
   cell=report.getCellRangeByName(addresses[key]);assert cell.Error==0 and cell.Value==expected,(key,cell.Error,cell.Value)
  growth=report.getCellRangeByName(addresses['growth']);accidentGrowth=report.getCellRangeByName(addresses['accidentGrowth'])
  assert growth.Error==0 and accidentGrowth.Error==0
  if suffix:
   assert growth.String=='' and accidentGrowth.String=='',(growth.String,accidentGrowth.String)
  else:
   assert abs(growth.Value-.5)<1e-10 and growth.String=='50.00%',(growth.Value,growth.String)
   source.getCellRangeByName('B9').Value=80;doc.calculateAll()
   assert report.getCellRangeByName(addresses['farmasi']).Value==80
   assert report.getCellRangeByName(addresses['total']).Value==90
   assert abs(growth.Value-1)<1e-10
  doc.close(True);doc=None
 print('PASS LibreOffice Compliance: source links update counts/totals/growth, percent formatting correct; zero denominator shows blank without formula errors. Dummy only.')

finally:
 if doc:doc.close(True)
 process.terminate()
 try:process.wait(timeout=10)
 except subprocess.TimeoutExpired:process.kill()
