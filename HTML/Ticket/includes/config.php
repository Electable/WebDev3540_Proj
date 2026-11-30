<?php
declare(strict_types=1);
// Database connection. Point DB_NAME to the shared group database when integrating.
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'eventhub');
define('DB_USER', 'root');
define('DB_PASS', '');

// Shared authentication integration:
// The group's login/registration code should set $_SESSION['user_id'] to its Users.id.
// Optionally set user_name, user_email and user_role in that same PHP session.
// Keep the same session cookie name/domain/path across the group's PHP applications.
define('EVENTHUB_SESSION_USER_KEY', 'user_id');

$secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$secure,'httponly'=>true,'samesite'=>'Lax']);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

function db(): PDO {
    static $pdo=null;
    if ($pdo===null) $pdo=new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
    return $pdo;
}
function json_input(): array { return json_decode(file_get_contents('php://input'),true) ?? []; }
function respond(array $data,int $status=200): never { http_response_code($status);header('Content-Type: application/json; charset=utf-8');echo json_encode($data);exit; }
function require_user(): int { $key=EVENTHUB_SESSION_USER_KEY;if(empty($_SESSION[$key]))respond(['error'=>'Please sign in through the main group website first.'],401);return (int)$_SESSION[$key]; }
function require_post(): void { if($_SERVER['REQUEST_METHOD']!=='POST')respond(['error'=>'POST method required.'],405);$token=$_SERVER['HTTP_X_CSRF_TOKEN']??'';if(empty($_SESSION['csrf'])||!hash_equals($_SESSION['csrf'],$token))respond(['error'=>'Invalid security token. Refresh and try again.'],403); }
