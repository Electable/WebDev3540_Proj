<?php
require_once __DIR__.'/../includes/config.php';require_post();$uid=require_user();$in=json_input();$event=(int)($in['event_id']??0);$seatIds=array_values(array_unique(array_filter(array_map('intval',$in['seat_ids']??[]))));
if(!$event||!$seatIds)respond(['error'=>'Choose at least one seat.'],422);
$pdo=db();try{$pdo->beginTransaction();$marks=implode(',',array_fill(0,count($seatIds),'?'));
$st=$pdo->prepare("SELECT s.id,s.seat_num,s.availability,t.id AS ticket_id,t.price FROM seats s JOIN tickets t ON t.id=s.ticket_id WHERE t.attached_event=? AND s.id IN ($marks) FOR UPDATE");$st->execute(array_merge([$event],$seatIds));$chosen=$st->fetchAll();
if(count($chosen)!==count($seatIds))throw new RuntimeException('One or more selected seats are invalid.');foreach($chosen as $s)if($s['availability']!=='available')throw new RuntimeException('A selected seat is no longer available.');
$total=0;$contents=[];foreach($chosen as $s){$total+=(float)$s['price'];$contents[]=['ticket_id'=>(int)$s['ticket_id'],'seat_id'=>(int)$s['id'],'seat_num'=>$s['seat_num'],'quantity'=>1,'unit_price'=>(float)$s['price']];}
$st=$pdo->prepare('INSERT INTO orders(total_cost,contents,attached_customer,created_by) VALUES(?,?,?,?)');$st->execute([$total,json_encode($contents,JSON_THROW_ON_ERROR),$uid,$uid]);
$upd=$pdo->prepare("UPDATE seats SET availability='sold' WHERE id=? AND availability='available'");foreach($chosen as $s){$upd->execute([$s['id']]);if($upd->rowCount()!==1)throw new RuntimeException('A seat was just purchased by another customer.');}
$pdo->commit();respond(['ok'=>true,'order'=>['id'=>(int)$pdo->lastInsertId(),'event_id'=>$event,'total'=>$total,'seats'=>array_column($chosen,'seat_num')]]);
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();respond(['error'=>$e instanceof RuntimeException?$e->getMessage():'Could not create order.'],422);}
