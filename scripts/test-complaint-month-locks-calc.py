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
 for month in [1,2,12]:
  doc=desktop.loadComponentFromURL(uno.systemPathToFileUrl('/tmp/dummy-complaint-lock-%02d.xlsx'%month),'_blank',0,(prop('Hidden',True),))
  sheet=doc.Sheets.getByName('complaint - Accident')
  assert sheet.isProtected()
  for first in [35,48]:
   for offset in range(12):
    address='B'+str(first+offset)
    assert sheet.getCellRangeByName(address).CellProtection.IsLocked==(offset+1!=month),(month,address)
  doc.close(True);doc=None
 print('PASS LibreOffice January, February, December: BOTH monthly writing fields unlocked; other months locked. Dummy only.')

finally:
 if doc:doc.close(True)
 process.terminate()
 try:process.wait(timeout=10)
 except subprocess.TimeoutExpired:process.kill()
