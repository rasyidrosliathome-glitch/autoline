<?php
require_once __DIR__.'/billing.php';
function qp_lines(int $id):array{return p5rows('SELECT * FROM quote_lines WHERE request_id=? ORDER BY line_id',[$id]);}
function qp_create(int $a,string $desc):void{
 $mode=$_POST['labour_mode']??'';p5need(in_array($mode,['fixed','hourly'],true),'Invalid labour mode.');
 $rate=bcents($_POST['labour_rate']??'');$minutes=$mode==='hourly'?filter_var($_POST['minutes']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>60000]]):60;p5need($minutes!==false,'Enter valid billable minutes.');
 $lab=intdiv($rate*$minutes+30,60);$lines=[['Labour ('.$mode.($mode==='hourly'?', '.$minutes.' min at RM '.bdec($rate).'/hour':'').')',null,1,$lab]];$total=$lab;$seen=[];
 foreach((array)($_POST['quote_part']??[]) as $i=>$raw){if($raw==='')continue;$pid=filter_var($raw,FILTER_VALIDATE_INT);$qty=filter_var($_POST['quote_qty'][$i]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>10000]]);p5need($pid&&$qty&&!isset($seen[$pid]),'Select distinct parts and valid quantities.');$seen[$pid]=true;$r=p5rows('SELECT p.*,COALESCE(b.selling_price,ROUND(p.unit_cost*1.25,2)) price FROM parts p LEFT JOIN billing_prices b ON b.part_id=p.part_id WHERE p.part_id=?',[$pid])[0]??null;p5need($r&&$r['stock'] >= $qty,'Insufficient stock for quotation.');$price=bcents($r['price']);$lines[]=[$r['name'],$pid,$qty,$price];$total+=$qty*$price;}
 p5need($total>0&&$total<=9999999999,'Invalid quotation total.');p5run('INSERT INTO repair_requests(appointment_id,description,price) VALUES(?,?,?)',[$a,$desc,bdec($total)]);$id=(int)db()->lastInsertId();foreach($lines as [$name,$pid,$qty,$price])p5run('INSERT INTO quote_lines(request_id,description,part_id,quantity,unit_price) VALUES(?,?,?,?,?)',[$id,$name,$pid,$qty,bdec($price)]);
}
function qp_show(int $id):void{$lines=qp_lines($id);if(!$lines)return;echo '<div class="qp-lines">';foreach($lines as $l)echo '<p>'.h5($l['description']).' × '.(int)$l['quantity'].' <strong>'.bmoney($l['quantity']*$l['unit_price']).'</strong></p>';echo '</div>';}

function qp_fixed_form():void {
 echo '<input type="hidden" name="labour_mode" value="fixed"><label>Work description<input name="description" maxlength="132" required></label><label>Labour charge (RM)<input type="number" name="labour_rate" min="0" max="99999999.99" step="0.01" required></label>';
 $parts=p5rows('SELECT p.*,COALESCE(b.selling_price,ROUND(p.unit_cost*1.25,2)) price FROM parts p LEFT JOIN billing_prices b ON b.part_id=p.part_id ORDER BY p.name');
 for($i=0;$i<8;$i++){echo '<div style="display:flex;gap:12px;align-items:end;flex-wrap:wrap"><label>Part '.($i+1).' (optional)<select name="quote_part[]"><option value="">No part</option>';foreach($parts as $p)echo '<option value="'.(int)$p['part_id'].'" '.($p['stock']<=0?'disabled':'').'>'.h5($p['name'].' / '.$p['sku'].' / '.bmoney($p['price']).' / stock '.$p['stock']).'</option>';echo '</select></label><label>Quantity<input name="quote_qty[]" type="number" min="1" max="10000" value="1" required></label></div>';}
 echo '<p>Prices are captured when the estimate is sent. Additional work requires separate approval.</p>';
}
