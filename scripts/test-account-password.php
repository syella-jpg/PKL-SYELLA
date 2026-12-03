<?php
require __DIR__.'/../includes/account_password.php';
function reportLoginValid($u,$p){return $u==='gb 1'&&$p==='test';}
function portalUserQuery($db,$sql,$types,$values){return new class($db,$sql,$values){function __construct(private $db,private $sql,private $v){if(str_starts_with($sql,'INSERT INTO portal_user_credentials'))$db->hash=$v[2];if(str_starts_with($sql,'DELETE'))$db->deleted[]=$sql;}function get_result(){return $this;}function fetch_assoc(){return $this->db->hash?['password_hash'=>$this->db->hash]:null;}function close(){}};}
function portalLoadUser($db,$u,$lock=false){return ['username'=>$u];}function portalAssertActive($u){}
$db=new class{public $hash=null,$deleted=[],$commits=0,$rollbacks=0;function begin_transaction(){}function commit(){$this->commits++;}function rollback(){$this->rollbacks++;}};
function check($v){if(!$v)throw new RuntimeException('Assertion failed');}
check(portalLoginPasswordValid($db,'gb 1','test'));
foreach([['current'=>'test','password'=>'newpass88','confirmation'=>'different'],['current'=>'test','password'=>'short','confirmation'=>'short']] as $data){try{portalPasswordInput($data);throw new RuntimeException('Invalid input accepted');}catch(InvalidArgumentException $e){}}
try{portalChangePassword($db,'gb 1',['current'=>'wrong','password'=>'newpass88','confirmation'=>'newpass88']);throw new RuntimeException('Wrong password accepted');}catch(InvalidArgumentException $e){}
check($db->hash===null);
portalChangePassword($db,'gb 1',['current'=>'test','password'=>'newpass88','confirmation'=>'newpass88']);check($db->commits===1);check(count($db->deleted)===2);check(portalLoginPasswordValid($db,'gb 1','newpass88'));check(!portalLoginPasswordValid($db,'gb 1','test'));check($db->hash!=='newpass88');
echo "PASS confirmation/length validation, old-password rejection, hashed update, session revocation and initial password disabled. Mock storage only.\n";
