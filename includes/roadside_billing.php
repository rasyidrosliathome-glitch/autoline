<?php
require_once __DIR__.'/billing.php';
const RSA_TYPES=['battery'=>'Battery jump-start','tyre'=>'Spare tyre replacement','fuel'=>'Emergency fuel delivery','troubleshooting'=>'Minor roadside troubleshooting'];
function rsa_rows(?int $owner=null):array{return p5rows('SELECT r.*,u.full_name,c.user_id AS owner_id,v.brand,v.model,v.plate_number,i.invoice_id FROM roadside_requests r JOIN vehicles v ON v.vehicle_id=r.vehicle_id JOIN customers c ON c.customer_id=v.customer_id JOIN users u ON u.user_id=c.user_id LEFT JOIN billing_invoices i ON i.roadside_request_id=r.request_id '.($owner===null?'':'WHERE c.user_id=? ').'ORDER BY r.request_id DESC',$owner===null?[]:[$owner]);}
function rsa_quote(int $id):?array{return p5rows('SELECT * FROM roadside_quotes WHERE request_id=? ORDER BY quote_id DESC LIMIT 1',[$id])[0]??null;}
function rsa_lock(int $id):array{$r=p5rows('SELECT * FROM roadside_requests WHERE request_id=? FOR UPDATE',[$id])[0]??null;p5need($r!==null,'Request unavailable.');return $r;}
function rsa_audit(int $uid,string $action,int $id):void{p5run('INSERT INTO audit_logs(actor_id,action,target) VALUES(?,?,?)',[$uid,$action,'RSA-'.$id]);}
