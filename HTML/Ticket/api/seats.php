<?php
require_once __DIR__.'/../includes/config.php';
$event=(int)($_GET['event_id']??0);
$st=db()->prepare("SELECT s.id,s.seat_num,s.availability,s.section_id,t.attached_event AS event_id,t.price,t.id AS ticket_id FROM seats s JOIN tickets t ON t.id=s.ticket_id WHERE t.attached_event=? ORDER BY s.section_id,s.seat_num");
$st->execute([$event]);respond(['seats'=>$st->fetchAll()]);
