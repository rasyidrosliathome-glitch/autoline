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
 $parts=p5rows('SELECT p.*,COALESCE(b.selling_price,ROUND(p.unit_cost*1.25,2)) price FROM parts p LEFT JOIN billing_prices b ON b.part_id=p.part_id ORDER BY p.name');
 ?>
 <div class="qp-touch">
 <input type="hidden" name="labour_mode" value="fixed">
 <label>Work description<input name="description" maxlength="132" placeholder="Describe the required repair" required></label>
 <label>Labour charge (RM)<input type="number" name="labour_rate" min="0" max="99999999.99" step="0.01" inputmode="decimal" placeholder="0.00" required></label>
 <h3>Spare parts</h3><p>Optional. Add only the parts required for this repair.</p>
 <?php for($i=0;$i<8;$i++):?>
 <div class="qp-row">
 <label>Search parts<input type="search" class="qp-search" placeholder="Part name or SKU"></label>
 <label>Part<select name="quote_part[]"><option value="">No part</option><?php foreach($parts as $p):?><option value="<?=(int)$p['part_id']?>" data-price="<?=h5((string)$p['price'])?>" data-stock="<?=(int)$p['stock']?>" <?=$p['stock']<=0?'disabled':''?>><?=h5($p['name'].' / '.$p['sku'].' / '.bmoney($p['price']).' / stock '.$p['stock'])?></option><?php endforeach;?></select></label>
 <div class="qp-quantity"><label>Quantity<input name="quote_qty[]" type="number" min="1" max="10000" value="1" required inputmode="numeric"></label><button type="button" data-delta="-1" aria-label="Decrease quantity">−</button><button type="button" data-delta="1" aria-label="Increase quantity">+</button><button type="button" class="qp-remove">Remove</button></div>
 <p class="qp-line-total" aria-live="polite"></p></div>
 <?php endfor;?>
 <button type="button" class="qp-add" hidden>+ Add spare part</button>
 <div class="qp-total" aria-live="polite"><span>Estimated total</span><strong>RM 0.00</strong><small>Final price is validated when submitted.</small></div>
 <p class="qp-warning" role="status"></p>
 <p>Prices are captured when the estimate is sent. Additional work requires separate approval.</p>
 </div>
 <style>
 .qp-touch{display:grid;gap:12px;min-width:0}.qp-touch label{display:grid;gap:6px;min-width:0}.qp-touch input,.qp-touch select{width:100%;box-sizing:border-box;min-width:0}.qp-touch .qp-row{display:grid;gap:12px;background:#f4f6f9;border:1px solid #dce3ea;border-radius:12px;padding:16px}.qp-touch [hidden]{display:none!important}.qp-touch .qp-quantity{display:flex;align-items:end;gap:8px;flex-wrap:wrap}.qp-touch .qp-quantity label{flex:1;min-width:90px}.qp-touch button{min-height:48px}.qp-touch .qp-total{display:grid;gap:6px;background:#182a3c;color:#fff;padding:20px;border-radius:12px}.qp-touch .qp-total strong{font-size:30px;color:#e9bb77}.qp-touch .qp-warning{color:#9b351d}.qp-touch .qp-line-total{margin:0;font-weight:700}
 </style>
 <script>
 (()=>{const root=document.currentScript.previousElementSibling.previousElementSibling;if(!root?.classList.contains('qp-touch'))return;
 const rows=[...root.querySelectorAll('.qp-row')],add=root.querySelector('.qp-add'),form=root.closest('form'),money=n=>'RM '+(n/100).toLocaleString('en-MY',{minimumFractionDigits:2,maximumFractionDigits:2});
 const cents=v=>Math.round(Number(v||0)*100);
 function refresh(){let total=cents(root.querySelector('[name=labour_rate]').value),seen=new Set(),issues=[];
 rows.forEach(row=>{const sel=row.querySelector('select'),qty=row.querySelector('[name="quote_qty[]"]'),opt=sel.selectedOptions[0],n=Number(qty.value),stock=Number(opt?.dataset.stock||0),price=cents(opt?.dataset.price);let line=0;sel.setCustomValidity('');qty.setCustomValidity('');
 if(sel.value){if(seen.has(sel.value)){sel.setCustomValidity('Select each part only once.');issues.push('Duplicate part selected.');}seen.add(sel.value);if(n>stock){qty.setCustomValidity('Quantity exceeds available stock.');issues.push('Quantity exceeds available stock.');}line=price*n;total+=line;}
 row.querySelector('.qp-line-total').textContent=sel.value?'Subtotal: '+money(line):'';});
 root.querySelector('.qp-total strong').textContent=money(total);root.querySelector('.qp-warning').textContent=[...new Set(issues)].join(' ');add.hidden=rows.every(r=>!r.hidden);}
 rows.forEach(row=>{row.hidden=true;const sel=row.querySelector('select'),qty=row.querySelector('[name="quote_qty[]"]'),search=row.querySelector('.qp-search');search.addEventListener('input',()=>{const q=search.value.toLowerCase().trim();[...sel.options].forEach(o=>o.hidden=!!o.value&&!o.selected&&!o.textContent.toLowerCase().includes(q));});row.querySelectorAll('[data-delta]').forEach(b=>b.addEventListener('click',()=>{qty.value=Math.max(1,Math.min(10000,Number(qty.value||1)+Number(b.dataset.delta)));refresh();}));row.querySelector('.qp-remove').addEventListener('click',()=>{sel.value='';qty.value=1;search.value='';[...sel.options].forEach(o=>o.hidden=false);row.hidden=true;refresh();});});
 add.addEventListener('click',()=>{const row=rows.find(r=>r.hidden);if(row){row.hidden=false;row.querySelector('.qp-search').focus();}refresh();});root.addEventListener('input',refresh);root.addEventListener('change',refresh);refresh();
 })();
 </script>
 <?php
}
