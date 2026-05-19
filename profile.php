<?php
require_once __DIR__.'/includes/layout.php';
require_once __DIR__.'/includes/db.php';
require_once __DIR__.'/includes/functions.php';
layout_head('My Profile');
global $_user;
$csrf=csrfToken();
$msg=null;
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!verifyCsrf($_POST['_csrf']??''))$msg=['type'=>'danger','text'=>'Invalid request'];
    else{
        $n=trim($_POST['name']??'');$p=$_POST['password']??'';$p2=$_POST['password2']??'';
        if(!$n)$msg=['type'=>'danger','text'=>'Name required'];
        else{
            db()->run("UPDATE users SET name=? WHERE id=?",[$n,$_user['id']]);
            $_SESSION['uname']=$n;
            if($p){if($p!==$p2)$msg=['type'=>'danger','text'=>'Passwords do not match'];elseif(strlen($p)<6)$msg=['type'=>'danger','text'=>'Min 6 chars'];else{db()->run("UPDATE users SET password=? WHERE id=?",[password_hash($p,PASSWORD_DEFAULT),$_user['id']]);}}
            if(!$msg)$msg=['type'=>'success','text'=>'Profile updated!'];
        }
    }
}
$me=db()->row("SELECT * FROM users WHERE id=?",[$_user['id']]);
?>
<div class="page-hdr"><div class="page-title">My Profile</div></div>
<?php if($msg):?><div class="alert alert-<?=$msg['type']?>"><i class="fas fa-<?=$msg['type']==='success'?'check':'exclamation'?>-circle"></i><?=$msg['text']?></div><?php endif;?>
<div class="card" style="max-width:500px">
  <div class="card-body">
    <form method="POST">
      <input type="hidden" name="_csrf" value="<?=$csrf?>">
      <div class="form-group"><label class="label">Full Name</label><input type="text" name="name" class="input" value="<?=clean($me['name']??'')?>" required></div>
      <div class="form-group"><label class="label">Email</label><input type="email" class="input" value="<?=clean($me['email']??'')?>" disabled></div>
      <div class="form-group"><label class="label">Role</label><input type="text" class="input" value="<?=clean($me['role']??'')?>" disabled></div>
      <hr style="border-color:var(--border);margin:16px 0">
      <div class="form-group"><label class="label">New Password (leave blank to keep)</label><input type="password" name="password" class="input" minlength="6"></div>
      <div class="form-group"><label class="label">Confirm Password</label><input type="password" name="password2" class="input"></div>
      <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i>Save Profile</button>
    </form>
  </div>
</div>
<?php layout_foot();?>
