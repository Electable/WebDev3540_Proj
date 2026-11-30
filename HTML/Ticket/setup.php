<?php
require_once __DIR__.'/includes/config.php';
// This module does not create Users or any other team's tables.
// Set EVENTHUB_SEED_USER_ID below to a real Users.id.
const EVENTHUB_SEED_USER_ID = 1;
$creator=EVENTHUB_SEED_USER_ID;
$check=db()->prepare('SELECT COUNT(*) FROM events');$check->execute();
if((int)$check->fetchColumn()>0){exit('EventHub already contains event records. Remove this setup file after setup.');}
$pdo=db();$pdo->beginTransaction();
try{
$seed=[
 ['Summer Stage','Outdoor live music and local performers.','2027-06-14 19:00:00','Concert',35,64],
 ['Cup Final','Experience the excitement of the cup final.','2027-06-21 18:30:00','Sport',28,64],
 ['Open Mic Club','Comedy and live performances from local talent.','2027-06-28 20:00:00','Theatre',15,64]
];
foreach($seed as $x){
 $pdo->prepare('INSERT INTO events(attached_event,category,created_by) VALUES(?,?,?)')->execute([$x[0],$x[3],$creator]);$eventId=(int)$pdo->lastInsertId();
 $pdo->prepare('INSERT INTO event_details(event_id,event_name,details,event_datetime,tickets,seats,income,created_by) VALUES(?,?,?,?,?,?,0,?)')->execute([$eventId,$x[0],$x[1],$x[2],$x[5],$x[5],$creator]);
 $pdo->prepare('INSERT INTO tickets(name,price,attached_event,description,created_by) VALUES(?,?,?,?,?)')->execute(['General Admission',$x[4],$eventId,'Standard event ticket',$creator]);$ticketId=(int)$pdo->lastInsertId();
 for($r=0;$r<8;$r++)for($c=1;$c<=8;$c++){$seat=chr(65+$r).$c;$status=in_array($seat,['A3','B6','C2','D7','E4','F1','G5','H8'],true)?'unavailable':'available';$pdo->prepare('INSERT INTO seats(section_id,availability,ticket_id,seat_num,created_by) VALUES(?,?,?,?,?)')->execute(['Main',$status,$ticketId,$seat,$creator]);}
}
$pdo->commit();echo 'Sample events created. Confirm the creator ID is valid in the shared Users table, then delete setup.php.';
}catch(Throwable $e){$pdo->rollBack();http_response_code(500);echo 'Setup failed: '.htmlspecialchars($e->getMessage());}
