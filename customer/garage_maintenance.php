<?php
function garage_due(array $v, ?array $r, DateTimeImmutable $today): array {
 if (!$r) return ['label'=>'Service history needed','tone'=>'unknown','detail'=>'Record your last oil and filter replacement to activate reminders.','progress'=>0];
 $next=(int)$r['last_km']+(int)$r['interval_km'];
 $left=$next-(int)$v['mileage'];
 $start=new DateTimeImmutable($r['last_date'],$today->getTimezone());
 $target=$start->modify('first day of this month')->modify('+'.(int)$r['interval_months'].' months');
 $due=$target->setDate((int)$target->format('Y'),(int)$target->format('m'),min((int)$start->format('d'),(int)$target->format('t')));
 $days=(int)$today->diff($due)->format('%r%a');
 $tone=$left<=0||$days<=0?'due':($left<=500||$days<=14?'soon':($left<=1000||$days<=30?'approaching':'good'));
 $labels=['due'=>'Service required','soon'=>'Service due soon','approaching'=>'Service approaching','good'=>'Not due yet'];
 $progress=max(0,min(100,max(100*(1-$left/(int)$r['interval_km']),100*(1-$days/max(1,(int)$start->diff($due)->days)))));
 return ['label'=>$labels[$tone],'tone'=>$tone,'detail'=>($left<0?number_format(-$left).' km overdue':number_format($left).' km remaining').' · '.($days<0?abs($days).' days overdue':$days.' days remaining'),'progress'=>$progress,'next'=>$next,'date'=>$due->format('d M Y')];
}
