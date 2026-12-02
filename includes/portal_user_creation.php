<?php
function portalNewUserInput(array $data): array {
 $name=trim((string)($data['name']??''));$username=strtolower(trim((string)($data['username']??'')));$password=$data['password']??null;
 if($name===''||mb_strlen($name)>100)throw new InvalidArgumentException('Isi nama maksimal 100 karakter.');
 if(strlen($username)<3||strlen($username)>150||!preg_match('/^[a-z0-9][a-z0-9 ._@+\-]*$/D',$username)||str_contains($username,'  '))throw new InvalidArgumentException('Isi username/email 3–150 karakter dengan huruf, angka, spasi, titik, @, atau tanda hubung.');
 if(str_contains($username,'@')&&!filter_var($username,FILTER_VALIDATE_EMAIL))throw new InvalidArgumentException('Format email tidak valid.');
 if(!is_string($password)||strlen($password)<8||strlen($password)>128)throw new InvalidArgumentException('Kata sandi harus 8–128 karakter.');
 if(!is_string($data['confirmation']??null)||!hash_equals($password,$data['confirmation']))throw new InvalidArgumentException('Konfirmasi kata sandi tidak sama.');
 if(!is_array($data['permissions']??null)||!array_is_list($data['permissions']))throw new InvalidArgumentException('Daftar hak akses tidak valid.');
 $permissions=portalValidateGrants($username,$data['permissions']);
 if(!in_array('account:login',$permissions,true))throw new InvalidArgumentException('Aktifkan akses Login untuk user baru.');
 return ['username'=>$username,'name'=>$name,'password'=>$password,'permissions'=>$permissions];
}
function portalCreateUser($db,string $actor,array $data): string {
 portalAssertManager($actor);$input=portalNewUserInput($data);$username=$input['username'];
 if(in_array($username,portalUserNames(),true))throw new InvalidArgumentException('Username sudah digunakan.');
 $hash=password_hash($input['password'],PASSWORD_DEFAULT);$permissions=json_encode($input['permissions'],JSON_THROW_ON_ERROR);
 $db->begin_transaction();try{
  $q=portalUserQuery($db,"INSERT INTO portal_users(username,role,permissions) VALUES (?,'Pengguna',?)",'ss',[$username,$permissions]);$q->close();
  $q=portalUserQuery($db,'INSERT INTO portal_user_credentials(username,display_name,password_hash) VALUES (?,?,?)','sss',[$username,$input['name'],$hash]);$q->close();
  $q=portalUserQuery($db,"INSERT INTO portal_user_events(username,actor,action,permissions) VALUES (?,?,'create',?)",'sss',[$username,$actor,$permissions]);$q->close();$db->commit();return $username;
 }catch(Throwable $e){$db->rollback();if((int)$e->getCode()===1062)throw new RuntimeException('Username/email sudah digunakan, termasuk akun yang pernah dihapus.',409);throw $e;}
}
function portalCredentialValid($db,string $username,string $password): bool {
 try{$q=portalUserQuery($db,'SELECT password_hash FROM portal_user_credentials WHERE username=?','s',[$username]);$row=$q->get_result()->fetch_assoc();$q->close();return $row&&password_verify($password,$row['password_hash']);}
 catch(mysqli_sql_exception $e){if((int)$e->getCode()===1146)return false;throw $e;}
}
