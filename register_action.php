<?php require_once 'config.php';require_once 'totp.php';if($_SERVER['REQUEST_METHOD']!=='POST')redirect('register.php');verify_csrf();$name=trim($_POST['full_name']??'');$username=trim($_POST['username']??'');$email=strtolower(trim($_POST['email']??''));$fb=trim($_POST['facebook']??'');$pass=$_POST['password']??'';$confirm=$_POST['confirm_password']??'';if(!$name||!preg_match('/^[A-Za-z0-9_.-]{3,60}$/',$username)||!filter_var($email,FILTER_VALIDATE_EMAIL)){flash('error','Please enter valid registration details.');redirect('register.php');}[$score,$tips]=password_score($pass);if($score<5||$pass!==$confirm){flash('error',$pass!==$confirm?'Passwords do not match.':'Choose a stronger password: '.implode(' ',$tips));redirect('register.php');}$st=$conn->prepare('SELECT id FROM users WHERE username=? OR email=?');$st->bind_param('ss',$username,$email);$st->execute();if($st->get_result()->num_rows){flash('error','That username or email is already registered.');redirect('register.php');}$hash=password_hash($pass,PASSWORD_DEFAULT);$ins=$conn->prepare('INSERT INTO users(full_name,username,email,facebook,password_hash) VALUES(?,?,?,?,?)');$ins->bind_param('sssss',$name,$username,$email,$fb,$hash);$ins->execute();$id=$conn->insert_id;
/*
 * Two-step verification is ALWAYS required.
 * Do NOT log the new customer in yet: clear any old login/2FA state, mark the
 * new account as "pending", and send them to twofa.php to set up their
 * authenticator app. They are logged in only after confirming a valid code.
 */
unset($_SESSION['user'], $_SESSION['pending_2fa'], $_SESSION['twofa_setup_secret']);
session_regenerate_id(true);
twofa_start('user',(int)$id);
flash('success','Account created! One last step: turn on two-step verification to finish.');
redirect('twofa.php');