<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require_once __DIR__.'/../includes/experience.php';
echo "Add demo feedback? Type SEED: ";if(trim(fgets(STDIN))!=='SEED')exit;
$q=db()->prepare('INSERT IGNORE INTO service_feedback(appointment_id,rating,comment) VALUES (?,?,?)');$n=0;db()->beginTransaction();try{foreach(xrows("SELECT a.appointment_id FROM appointments a JOIN vehicles v USING(vehicle_id) JOIN customers c USING(customer_id) JOIN users u USING(user_id) WHERE a.status='completed' AND u.email LIKE 'customer%@demo.autoline.test' ORDER BY a.appointment_id LIMIT 25") as $i=>$r){$q->execute([$r['appointment_id'],[5,4,5,4,3][$i%5],['Helpful staff and clear updates.','Good service and friendly team.','Vehicle runs smoothly after servicing.','Satisfied with the repair.','Service was fine; waiting time could improve.'][$i%5]]);$n+=$q->rowCount();}db()->commit();echo "$n demo reviews added.\n";}catch(Throwable $e){db()->rollBack();fwrite(STDERR,"Seed failed.\n");exit(1);}
