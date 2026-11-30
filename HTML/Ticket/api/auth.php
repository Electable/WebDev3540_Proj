<?php
require_once __DIR__.'/../includes/config.php';
// Authentication belongs to the shared group Users module, not this five-table feature.
require_post();
$in=json_input();
if(($in['action']??'')==='logout'){
  // This clears the shared PHP session; use the group's own logout endpoint if it has additional cleanup.
  $_SESSION=[];session_regenerate_id(true);respond(['ok'=>true]);
}
respond(['error'=>'Sign in or register using the main group website. EventHub ticketing reads that shared login session.'],409);
