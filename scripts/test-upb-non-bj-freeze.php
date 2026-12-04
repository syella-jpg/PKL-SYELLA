<?php
require __DIR__.'/../includes/upb_non_bj_input_template.php';
$bytes=buildUpbNonBjInputTemplateOds('2026-11');$frozen=freezeUpbNonBjLabelColumns($bytes);
function viewEntries($bytes){$p=tempnam('/tmp','nonbj-test-');file_put_contents($p,$bytes);$z=new ZipArchive();$z->open($p);$out=[];for($i=0;$i<$z->numFiles;$i++){$name=$z->getNameIndex($i);$out[$name]=$z->getFromName($name);}$z->close();unlink($p);return $out;}
$before=viewEntries($bytes);$after=viewEntries($frozen);
foreach($before as $name=>$content)if($name!=='settings.xml'&&$after[$name]!==$content)throw new RuntimeException('Changed '.$name);
$d=upbBjXml($after['settings.xml']);$x=new DOMXPath($d);$x->registerNamespace('c','urn:oasis:names:tc:opendocument:xmlns:config:1.0');
foreach(['HorizontalSplitMode'=>'2','HorizontalSplitPosition'=>'3','PositionRight'=>'3','PositionLeft'=>'0'] as $key=>$value)if($x->evaluate('string(//c:config-item[@c:name="'.$key.'"])')!==$value)throw new RuntimeException($key);
if(viewEntries(freezeUpbNonBjLabelColumns($frozen))!==$after)throw new RuntimeException('Not idempotent');
echo "PASS freeze A-C; D onward scrolls; all content, formulas, styles and other ZIP entries unchanged; idempotent.\n";
