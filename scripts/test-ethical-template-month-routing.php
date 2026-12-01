<?php
// Exercise the actual route predicates without connecting to a database.
$code=file_get_contents(__DIR__.'/../dashboard/report_input_template.php');
preg_match('/\$rebuildFromHistory = ([^;]+);/',$code,$rebuild);
preg_match('/    if \((\$section === \'MTM\'.+)\) \{/',$code,$route);
if(!$rebuild||!$route)throw new RuntimeException('Template route conditions not found');
foreach(['2025','2026','2027'] as $year)for($month=1;$month<=12;$month++){
 $section='ETHICAL';$period=sprintf('%s-%02d',$year,$month);
 $needsHistory=eval('return '.$rebuild[1].';');$entersBuilder=eval('return '.$route[1].';');
 if(!$needsHistory||!$entersBuilder)throw new RuntimeException('ETHICAL builder skipped for '.$period);
}
echo "PASS ETHICAL January–December routing, 2025–2027: deferred template always enters its history builder. No database or user files.\n";
