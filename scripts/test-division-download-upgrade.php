<?php
// In-memory account fixtures only. No database connection or API calls.
require __DIR__.'/../includes/portal_users.php';
function upgradeCheck($ok,$why){if(!$ok)throw new RuntimeException($why);}
class UpgradeDb {
 public array $users=[],$events=[],$backup=[];public bool $failAudit=false;
 function begin_transaction(){$this->backup=[$this->users,$this->events];}
 function commit(){}
 function rollback(){[$this->users,$this->events]=$this->backup;}
 function prepare($sql){return new class($this,$sql){
  private array $args=[],$rows=[];
  function __construct(private $db,private $sql){}
  function bind_param($types,&...$args){$this->args=$args;}
  function execute(){
   $db=$this->db;$sql=$this->sql;[$a,$b]=array_pad($this->args,2,null);
   if(str_starts_with($sql,'SELECT username,role,permissions'))$this->rows=isset($db->users[$a])?[$db->users[$a]]:[];
   elseif(str_starts_with($sql,'SELECT id FROM portal_user_events'))$this->rows=isset($db->events[$a])?[['id'=>1]]:[];
   elseif(str_starts_with($sql,'UPDATE portal_users SET permissions')){$db->users[$b]['permissions']=$a;$db->users[$b]['revision']++;}
   elseif(str_starts_with($sql,'INSERT INTO portal_user_events')){if($db->failAudit)throw new RuntimeException('Synthetic audit error');$db->events[$a]=$b;}
   else throw new RuntimeException('Unexpected query');
  }
  function close(){}
  function get_result(){return new class($this->rows){function __construct(private $rows){}function fetch_assoc(){return $this->rows[0]??null;}};}
 };}
}
$db=new UpgradeDb();
foreach(['pharma','hce','food'] as $name){
 $old=['account:login','dashboard:selling-out'];
 $db->users[$name]=['username'=>$name,'role'=>$name,'permissions'=>json_encode($old),'revision'=>5,'deleted_at'=>null];
 portalUpgradeDivisionDownload($db,$name);
 $user=portalLoadUser($db,$name);
 upgradeCheck($user['permissions']===array_merge($old,['action:download'])&&$user['revision']===6,'Upgrade preserves existing grants and increments revision');
 portalUpgradeDivisionDownload($db,$name);upgradeCheck($db->users[$name]['revision']===6,'Repeated login is idempotent');
 $db->users[$name]['permissions']=json_encode($old);$db->users[$name]['revision']++;
 portalUpgradeDivisionDownload($db,$name);upgradeCheck(!in_array('action:download',portalLoadUser($db,$name)['permissions'],true),'Later manager revocation stays revoked');
}
unset($db->events['pharma']);$before=$db->users;$db->failAudit=true;
try{portalUpgradeDivisionDownload($db,'pharma');throw new LogicException('Expected audit failure');}catch(RuntimeException $e){}
upgradeCheck($db->users===$before,'Failed audit rolls back grant');
$stored=portalLoadUser($db,'pharma');
upgradeCheck(portalTryUpgradeDivisionDownload($db,'pharma')===false,'Optional upgrade failure must not escape into login');
portalAssertActive($stored);upgradeCheck(portalLoadUser($db,'pharma')['permissions']===$stored['permissions'],'Failed upgrade retains persisted permissions');
$db->failAudit=false;
$db->users['pharma']['deleted_at']='2026-12-11';portalUpgradeDivisionDownload($db,'pharma');upgradeCheck(!isset($db->events['pharma']),'Deleted accounts stay untouched');
$before=$db->users;portalUpgradeDivisionDownload($db,'gb 1');upgradeCheck($before===$db->users,'Other accounts untouched');
echo "PASS existing division grants upgrade once, later revocation, audit rollback, deleted accounts and unrelated accounts. Mock DB only.\n";
