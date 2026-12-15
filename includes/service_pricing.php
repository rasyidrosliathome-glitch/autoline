<?php
function sp_rows($sql,$args=[]){$q=db()->prepare($sql);$q->execute($args);return $q->fetchAll();}
function sp_snapshot(int $appointment,array $ids):void{foreach($ids as $id){$q=db()->prepare('INSERT INTO appointment_labour_rates(appointment_id,service_id,service_name,labour) SELECT ?,s.service_id,s.service_name,r.labour FROM service_categories s LEFT JOIN service_rates r ON r.service_id=s.service_id WHERE s.service_id=?');$q->execute([$appointment,$id]);}}
function sp_draft(array $job):array{
 $rows=sp_rows('SELECT * FROM appointment_labour_rates WHERE appointment_id=? ORDER BY service_id',[$job['appointment_id']]);$legacy=!$rows;
 if($legacy){$names=explode(' | ',$job['service_name']);foreach($names as $name){$r=sp_rows('SELECT r.labour FROM service_categories s LEFT JOIN service_rates r ON r.service_id=s.service_id WHERE s.service_name=?',[$name])[0]??[];$rows[]=['service_name'=>$name,'labour'=>$r['labour']??null];}}
 $total=0;$review=$legacy||str_contains($job['service_name'],'Custom request:');foreach($rows as $r){if($r['labour']===null)$review=true;else $total+=bcents($r['labour']);}return ['rows'=>$rows,'total'=>$total,'review'=>$review,'legacy'=>$legacy];
}
