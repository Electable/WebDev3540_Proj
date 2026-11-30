<?php
require_once __DIR__.'/../includes/config.php';
$sql="SELECT e.id,e.attached_event,e.category,d.event_name AS name,d.details AS description,d.event_datetime,d.tickets AS ticket_count,d.seats AS seat_count,d.income,MIN(t.price) AS price,MIN(t.id) AS ticket_id FROM events e JOIN event_details d ON d.event_id=e.id LEFT JOIN tickets t ON t.attached_event=e.id GROUP BY e.id,e.attached_event,e.category,d.event_name,d.details,d.event_datetime,d.tickets,d.seats,d.income ORDER BY d.event_datetime";
$rows=db()->query($sql)->fetchAll();
foreach($rows as &$r){$r['id']=(int)$r['id'];$r['price']=(float)($r['price']??0);$r['ticket_id']=(int)($r['ticket_id']??0);$r['date']=date('d M · g:i A',strtotime($r['event_datetime']));$r['venue']='';$r['location']='';$r['art']=str_contains(strtolower($r['category']),'sport')?'cup':(str_contains(strtolower($r['category']),'theatre')?'comedy':'stage');}
respond(['events'=>$rows]);
