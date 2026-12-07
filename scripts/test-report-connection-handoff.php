<?php
// Execute only the connection handoff at the start of the real factory.
// Database configuration, environment values and network are never loaded.
$source=file_get_contents(__DIR__.'/../includes/database.php');
if(!preg_match('/if \(isset\(\$GLOBALS\[\'reportAuthenticatedConnection\'\]\)\) \{[^}]+\}/s',$source,$match))throw new RuntimeException('Handoff missing');
$take=eval('return function(){'.$match[0].'return null;};');
$connection=new class { public bool $closed=false; public function close(){ $this->closed=true; } };
$GLOBALS['reportAuthenticatedConnection']=$connection;
if($take()!==$connection)throw new RuntimeException('Verified connection not reused');
if(isset($GLOBALS['reportAuthenticatedConnection']))throw new RuntimeException('Handoff must be consumed once');
$connection->close();
if($take()!==null)throw new RuntimeException('Closed connection reused');
$second=new stdClass();$GLOBALS['reportAuthenticatedConnection']=$second;
if($take()!==$second)throw new RuntimeException('Later authenticated request mixed up');
if($take()!==null)throw new RuntimeException('Fresh connection fallback skipped');
echo "PASS authenticated connection handed off once, endpoint owns closing, no reuse after close, independent later handoff, normal connection fallback. No database access.\n";
