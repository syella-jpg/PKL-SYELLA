<?php
require __DIR__.'/../includes/portal_users.php';
if(!defined('MYSQLI_ASSOC'))define('MYSQLI_ASSOC',1);
function createCheck($ok,$why){if(!$ok)throw new RuntimeException($why);}
class NewUserDb {
 public array $users=[],$credentials=[],$events=[],$backup=[];public bool $failAudit=false;
 function begin_transaction(){$this->backup=[$this->users,$this->credentials,$this->events];}function commit(){}function rollback(){[$this->users,$this->credentials,$this->events]=$this->backup;}
 function prepare($sql){return new class($this,$sql){private array $args=[],$rows=[];function __construct(private $db,private $sql){}function bind_param($types,&...$args){$this->args=$args;}function close(){}function execute(){[$name]=$this->args;$db=$this->db;
 if(str_starts_with($this->sql,'INSERT INTO portal_users')){$db->users[$name]=['username'=>$name,'role'=>'Pengguna','permissions'=>$this->args[1],'revision'=>1,'deleted_at'=>null];}
 elseif(str_starts_with($this->sql,'INSERT INTO portal_user_credentials'))$db->credentials[$name]=['display_name'=>$this->args[1],'password_hash'=>$this->args[2]];
 elseif(str_starts_with($this->sql,'INSERT INTO portal_user_events')){if($db->failAudit)throw new RuntimeException('Audit failed');$db->events[]=$this->args;}
 elseif(str_starts_with($this->sql,'SELECT password_hash'))$this->rows=isset($db->credentials[$name])?[$db->credentials[$name]]:[];
 elseif(str_starts_with($this->sql,'SELECT username,role'))$this->rows=isset($db->users[$name])?[$db->users[$name]]:[];
 else throw new RuntimeException('Unexpected SQL');}
 function get_result(){return new class($this->rows){function __construct(private $rows){}function fetch_assoc(){return $this->rows[0]??null;}};}
 };}
}
$GLOBALS['reportAccessUser']='admin 2';$GLOBALS['reportUserPermissions']=portalUserMaximum('admin 2');$db=new NewUserDb();$input=['username'=>' New.User@example.com ','name'=>'New User','password'=>'dummy-password-123','confirmation'=>'dummy-password-123','permissions'=>['account:login','dashboard:selling-out']];
$username=portalCreateUser($db,'admin 2',$input);createCheck($username==='new.user@example.com','Normalize username');createCheck($db->credentials[$username]['password_hash']!==$input['password'],'Password not plaintext');createCheck(portalCredentialValid($db,$username,$input['password'])&&!portalCredentialValid($db,$username,'wrong'),'Credential verification');$user=portalLoadUser($db,$username);portalAssertActive($user);createCheck($user['permissions']===['account:login','dashboard:selling-out'],'Only selected grants');createCheck(count($db->events)===1,'Audit creation');
foreach([['username'=>'admin 2'],['username'=>'bad@email'],['confirmation'=>'wrong'],['password'=>'short','confirmation'=>'short'],['permissions'=>['account:login','unknown']]] as $change){try{portalCreateUser($db,'admin 2',array_merge($input,$change));throw new RuntimeException('Invalid creation accepted');}catch(InvalidArgumentException $e){}}
$db->failAudit=true;$before=$db->users;try{portalCreateUser($db,'admin 2',array_merge($input,['username'=>'second']));throw new RuntimeException('Failed audit accepted');}catch(RuntimeException $e){}createCheck($db->users===$before&&!isset($db->credentials['second']),'Atomic rollback');
echo "PASS new username/email account, hash authentication, scoped grants, validation, reserved names, audit and transaction rollback. Mock DB only.\n";
