<?php
/** Stored credentials take precedence over initial built-in account passwords. */
function portalLoginPasswordValid($db,string $username,string $password): bool {
 try{$q=portalUserQuery($db,'SELECT password_hash FROM portal_user_credentials WHERE username=?','s',[$username]);$row=$q->get_result()->fetch_assoc();$q->close();}
 catch(mysqli_sql_exception $e){if((int)$e->getCode()!==1146)throw $e;$row=null;}
 return $row?password_verify($password,$row['password_hash']):reportLoginValid($username,$password);
}
function portalPasswordInput(array $data): array {
 foreach(['current','password','confirmation'] as $key)if(!is_string($data[$key]??null))throw new InvalidArgumentException('Lengkapi semua isian kata sandi.');
 if(strlen($data['password'])<8||strlen($data['password'])>128)throw new InvalidArgumentException('Kata sandi baru harus 8–128 karakter.');
 if(!hash_equals($data['password'],$data['confirmation']))throw new InvalidArgumentException('Konfirmasi kata sandi baru tidak sama.');
 if(hash_equals($data['current'],$data['password']))throw new InvalidArgumentException('Kata sandi baru harus berbeda dari kata sandi lama.');
 return $data;
}
function portalChangePassword($db,string $username,array $data): void {
 $data=portalPasswordInput($data);$db->begin_transaction();
 try{
  $user=portalLoadUser($db,$username,true);portalAssertActive($user);
  if(!portalLoginPasswordValid($db,$username,$data['current']))throw new InvalidArgumentException('Kata sandi lama tidak benar.');
  $hash=password_hash($data['password'],PASSWORD_DEFAULT);
  $q=portalUserQuery($db,'INSERT INTO portal_user_credentials(username,display_name,password_hash) VALUES (?,?,?) ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash)','sss',[$username,$username,$hash]);$q->close();
  $q=portalUserQuery($db,'DELETE FROM report_upload_sessions WHERE username=?','s',[$username]);$q->close();
  try{$q=portalUserQuery($db,'DELETE FROM tm_bod_transfer_sessions WHERE username=?','s',[$username]);$q->close();}catch(mysqli_sql_exception $e){if((int)$e->getCode()!==1146)throw $e;}
  $db->commit();
 }catch(Throwable $e){$db->rollback();throw $e;}
}
