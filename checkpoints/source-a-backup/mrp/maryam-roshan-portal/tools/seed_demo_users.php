<?php
require dirname(__DIR__).'/bootstrap_cli.php';
use App\Core\Database;
use App\Services\AuthService;
$db=Database::instance();
function ensureUser($db,$fn,$ln,$mob,$email,$role){
  $id=$db->scalar('SELECT id FROM users WHERE mobile=:m',['m'=>$mob]);
  if(!$id){
    $id=$db->insert('users',['first_name'=>$fn,'last_name'=>$ln,'mobile'=>$mob,'email'=>$email,
      'password_hash'=>AuthService::hash('Test@1234'),'status'=>'ACTIVE','branch_id'=>1]);
  }
  $rid=$db->scalar('SELECT id FROM roles WHERE slug=:s',['s'=>$role]);
  $db->execute('INSERT IGNORE INTO user_roles (user_id,role_id) VALUES (:u,:r)',['u'=>$id,'r'=>$rid]);
  echo "$role => $mob (id=$id)\n";
  return (int)$id;
}
ensureUser($db,'مدیر','ارشد','09120000001','super@maryamroshan.ir','SUPER_ADMIN');
ensureUser($db,'مدیر','سالن','09120000002','admin@maryamroshan.ir','ADMIN');
$sid=ensureUser($db,'سارا','احمدی','09120000003','sara@maryamroshan.ir','SPECIALIST');
$has=$db->scalar('SELECT id FROM staff WHERE user_id=:u',['u'=>$sid]);
if(!$has){
  $db->execute("INSERT INTO staff (user_id,code,first_name,last_name,mobile,email,branch_id,job_title,employment_type,hire_date,base_salary,commission_type,commission_percent,status)
                VALUES (:u,'EMP-001','سارا','احمدی','09120000003','sara@maryamroshan.ir',1,'متخصص مو','FULL_TIME',CURDATE(),0,'PERCENT',40,'ACTIVE')",['u'=>$sid]);
  echo "staff row created\n";
}
echo "رمز همه: Test@1234\n";
