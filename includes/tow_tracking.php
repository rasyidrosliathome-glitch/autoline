<?php
// Current-state tracking, using the existing Phase 9 tables.
function tow_stage(array $r): string {
 return ($r['outcome']??null)==='active' ? ($r['stage']??'dispatched') : ($r['outcome']??$r['status']);
}
function tow_label(string $s): string {
 return ['pending'=>'Request submitted','confirmed'=>'Confirmed / waiting for truck','dispatched'=>'Truck dispatched','assigned'=>'Driver assigned','en_route'=>'Driver on the way','arrived'=>'Driver arrived','collected'=>'Vehicle collected','delivered'=>'Delivered to workshop','cancelled'=>'Cancelled'][$s]??'Unknown status';
}
function tow_tracking_rows(int $uid): array {
 $q=db()->prepare('SELECT t.*,v.brand,v.model,v.plate_number,b.branch_name,d.outcome,d.dispatched_at,d.finished_at,j.stage,j.updated_at,tt.plate_number truck_plate,du.full_name driver_name FROM towing_requests t JOIN vehicles v ON v.vehicle_id=t.vehicle_id JOIN customers c ON c.customer_id=v.customer_id JOIN branches b ON b.branch_id=t.branch_id LEFT JOIN tow_dispatches d ON d.request_id=t.request_id LEFT JOIN tow_driver_jobs j ON j.request_id=d.request_id LEFT JOIN users du ON du.user_id=j.driver_id LEFT JOIN tow_trucks tt ON tt.truck_id=d.truck_id WHERE c.user_id=? ORDER BY t.request_id DESC');
 $q->execute([$uid]);return $q->fetchAll();
}
