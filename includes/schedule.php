<?php
function schedule_now(){return new DateTimeImmutable('now',new DateTimeZone('Asia/Kuala_Lumpur'));}
function schedule_date($date){$d=DateTimeImmutable::createFromFormat('!Y-m-d',$date);return $d && $d->format('Y-m-d')===$date && $date>=schedule_now()->format('Y-m-d');}
function schedule_slots(){return array_map(fn($h)=>sprintf('%02d:00',$h),range(8,18));}
function schedule_label($time){return $time?date('g:i A',strtotime($time)):'Time not specified';}
function schedule_query($sql,$args=[]){$q=db()->prepare($sql);$q->execute($args);return $q->fetchAll();}
function schedule_check($branch,$date,$time){if(!schedule_date($date)||!in_array($time,schedule_slots(),true)||$date.' '.$time<=schedule_now()->format('Y-m-d H:i'))throw new InvalidArgumentException('Choose a future arrival time between 8 AM and 6 PM.');if(!schedule_query("SELECT branch_id FROM branches WHERE branch_id=? AND branch_status='active' FOR UPDATE",[$branch]))throw new InvalidArgumentException('Workshop unavailable.');if(schedule_query('SELECT reason FROM workshop_closures WHERE branch_id=? AND closure_date=?',[$branch,$date]))throw new InvalidArgumentException('Workshop is closed on this date. Choose another date.');}
