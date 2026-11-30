<?php
require_once __DIR__.'/../includes/config.php';
if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));
$user=null;
if(!empty($_SESSION[EVENTHUB_SESSION_USER_KEY]))$user=['id'=>(int)$_SESSION[EVENTHUB_SESSION_USER_KEY],'name'=>$_SESSION['user_name']??'Account','email'=>$_SESSION['user_email']??'','role'=>$_SESSION['user_role']??'customer'];
respond(['csrf'=>$_SESSION['csrf'],'user'=>$user]);
