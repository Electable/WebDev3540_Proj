<?php
require_once __DIR__.'/../includes/config.php';$uid=require_user();
$st=db()->prepare('SELECT id,total_cost,contents,record_datetime FROM orders WHERE attached_customer=? ORDER BY record_datetime DESC');$st->execute([$uid]);$rows=$st->fetchAll();$tickets=[];
foreach($rows as $o){$contents=json_decode($o['contents'],true)??[];$eventIds=[];$seatLabels=[];foreach($contents as $item){if(!empty($item['seat_num']))$seatLabels[]=$item['seat_num'];if(!empty($item['ticket_id'])){$q=db()->prepare('SELECT e.id,d.event_name,d.event_datetime FROM tickets t JOIN events e ON e.id=t.attached_event JOIN event_details d ON d.event_id=e.id WHERE t.id=?');$q->execute([(int)$item['ticket_id']]);$ev=$q->fetch();if($ev)$eventIds[$ev['id']]=$ev;}}
$event=$eventIds?reset($eventIds):['event_name'=>'Event','event_datetime'=>''];$tickets[]=['order_number'=>'EH-'.$o['id'],'total_cost'=>$o['total_cost'],'record_datetime'=>$o['record_datetime'],'event_name'=>$event['event_name'],'event_datetime'=>$event['event_datetime'],'venue'=>'','location'=>'','seats'=>implode(', ',$seatLabels)];}
respond(['tickets'=>$tickets]);
