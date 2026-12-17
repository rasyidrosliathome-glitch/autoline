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
 $parts=p5rows('SELECT p.part_id,p.name,p.sku,p.stock,c.name category,ph.part_id photo_id,COALESCE(b.selling_price,ROUND(p.unit_cost*1.25,2)) price FROM parts p JOIN part_categories c USING(category_id) LEFT JOIN billing_prices b USING(part_id) LEFT JOIN part_photos ph USING(part_id) ORDER BY p.name');
 ?>
 <div class="qp-catalogue">
 <input type="hidden" name="labour_mode" value="fixed">
 <label>Work description<input name="description" maxlength="132" required placeholder="Describe the required repair"></label>
 <label>Labour charge (RM)<input name="labour_rate" type="number" min="0" max="99999999.99" step="0.01" inputmode="decimal" required></label>
 <h3>Spare parts</h3>
 <label>Find a material<input type="search" class="qc-search" placeholder="Search part name or SKU" autocomplete="off"></label>
 <div class="qc-results" hidden></div><p class="qc-message" role="status"></p>
 <div class="qc-detail" hidden></div>
 <h3>Selected materials</h3><div class="qc-selected"></div>
 <div class="qc-total">Estimated total <strong>RM 0.00</strong><small>Prices and stock are checked again when submitted.</small></div>
 <noscript><p>Enable JavaScript to select spare parts.</p></noscript>
 <script type="application/json"><?=json_encode($parts,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE)?></script>
 <script>
 (()=>{const root=document.currentScript.parentElement,parts=JSON.parse(document.currentScript.previousElementSibling.textContent),q=root.querySelector('.qc-search'),results=root.querySelector('.qc-results'),detail=root.querySelector('.qc-detail'),selected=root.querySelector('.qc-selected'),msg=root.querySelector('.qc-message'),chosen=new Map();
 const money=n=>'RM '+(n/100).toLocaleString('en-MY',{minimumFractionDigits:2,maximumFractionDigits:2}), cents=v=>Math.round(Number(v||0)*100);
 function el(tag,t,cls){const e=document.createElement(tag);if(t!==undefined)e.textContent=t;if(cls)e.className=cls;return e;}
 function button(t,fn,cls){const b=el('button',t,cls);b.type='button';b.addEventListener('click',fn);return b;}
 function photo(p){if(!p.photo_id)return el('div','No photo','qc-photo');const img=el('img',undefined,'qc-photo');img.src='/autoline/workshop.php?role=mechanic&image=part&pid='+encodeURIComponent(p.part_id);img.alt=p.name;img.loading='lazy';return img;}
 function search(){const term=q.value.trim().toLowerCase();results.replaceChildren();results.hidden=!term;msg.textContent='';if(!term)return;const matches=parts.filter(p=>(p.name+' '+p.sku+' '+p.category).toLowerCase().includes(term));msg.textContent=matches.length?matches.length+' matching materials'+(matches.length>20?' (showing first 20)':''):'No matching materials';matches.slice(0,20).forEach(p=>{const b=button('',()=>show(p),'qc-result');const info=el('span');info.append(el('strong',p.name),el('small',p.sku+' · '+p.category),el('small',money(cents(p.price))+' · '+(Number(p.stock)>0?p.stock+' in stock':'Out of stock')));b.append(photo(p),info,el('span','›'));results.append(b);});}
 function show(p){results.hidden=true;detail.hidden=false;detail.replaceChildren();const top=el('div',undefined,'qc-product');const info=el('div');info.append(el('h3',p.name),el('p',p.sku+' · '+p.category),el('strong',money(cents(p.price))+' / unit'),el('p',p.stock+' units available'));top.append(photo(p),info);detail.append(top);const limit=Math.min(10000,Number(p.stock)),qty=el('input');qty.type='number';qty.min=1;qty.max=limit;qty.value=chosen.get(String(p.part_id))?.qty||1;qty.setAttribute('aria-label','Quantity');qty.inputMode='numeric';const controls=el('div',undefined,'qc-controls');controls.append(button('−',()=>{qty.value=Math.max(1,Number(qty.value||1)-1);}),qty,button('+',()=>{qty.value=Math.min(limit,Number(qty.value||1)+1);}));const add=button(chosen.has(String(p.part_id))?'Update quantity':'Add to estimate',()=>{const n=Number(qty.value),id=String(p.part_id);if(!Number.isInteger(n)||n<1||n>limit){msg.textContent='Enter a valid quantity within available stock.';return;}if(!chosen.has(id)&&chosen.size>=8){msg.textContent='Maximum eight distinct materials.';return;}chosen.set(id,{p,qty:n});detail.hidden=true;q.value='';results.hidden=true;msg.textContent=p.name+' added to estimate.';render();},'qc-primary');add.disabled=limit<1;detail.append(controls,add,button('Close details',()=>{detail.hidden=true;search();}));}
 function total(){let n=cents(root.querySelector('[name=labour_rate]').value);chosen.forEach(x=>n+=cents(x.p.price)*x.qty);root.querySelector('.qc-total strong').textContent=money(n);}
 function render(){selected.replaceChildren();if(!chosen.size)selected.append(el('p','No materials added yet.'));chosen.forEach(({p,qty},id)=>{const row=el('div',undefined,'qc-line'),info=el('div');info.append(el('strong',p.name),el('small',p.sku+' · '+qty+' × '+money(cents(p.price))),el('strong',money(cents(p.price)*qty)));row.append(photo(p),info,button('Edit',()=>show(p)),button('Remove',()=>{chosen.delete(id);render();}));for(const [name,value] of [['quote_part[]',id],['quote_qty[]',qty]]){const h=el('input');h.type='hidden';h.name=name;h.value=value;row.append(h);}selected.append(row);});total();}
 q.addEventListener('input',()=>{detail.hidden=true;search();});q.addEventListener('keydown',e=>{if(e.key==='Enter')e.preventDefault();});root.querySelector('[name=labour_rate]').addEventListener('input',total);render();
 })();
 </script>
 </div>
 <style>
 .qp-catalogue{display:grid;gap:12px;min-width:0}.qp-catalogue [hidden]{display:none!important}.qp-catalogue label{display:grid;gap:8px}.qp-catalogue input{width:100%;box-sizing:border-box}.qp-catalogue button{min-height:48px}.qp-catalogue .qc-results{display:grid;gap:8px;max-height:360px;overflow:auto;padding:4px}.qp-catalogue .qc-result,.qp-catalogue .qc-line{display:flex;align-items:center;gap:12px;background:#fff!important;color:#182a3c!important;border:1px solid #dce3ea;border-radius:12px;padding:12px;text-align:left;white-space:normal}.qp-catalogue .qc-result{width:100%}.qp-catalogue .qc-result>span:nth-child(2),.qp-catalogue .qc-line>div{flex:1;min-width:0}.qp-catalogue small{display:block;color:#536477}.qp-catalogue .qc-photo{width:76px;height:76px;object-fit:contain;background:#edf1f5;border-radius:8px;flex-shrink:0;display:grid;place-items:center;font-size:12px}.qp-catalogue .qc-detail{display:grid;gap:12px;padding:18px;background:#f4f6f9;border:1px solid #dce3ea;border-radius:14px}.qp-catalogue .qc-product{display:flex;gap:18px;align-items:center;flex-wrap:wrap}.qp-catalogue .qc-product .qc-photo{width:160px;height:140px}.qp-catalogue .qc-controls{display:flex;gap:10px;align-items:center}.qp-catalogue .qc-controls input{max-width:100px;text-align:center}.qp-catalogue .qc-primary,.qp-catalogue .qc-total{background:#182a3c!important;color:white!important}.qp-catalogue .qc-total{display:grid;gap:6px;padding:20px;border-radius:12px}.qp-catalogue .qc-total strong{font-size:30px;color:#e9bb77}.qp-catalogue .qc-total small{color:#e0e7ef}.qp-catalogue .qc-selected{display:grid;gap:8px}.qp-catalogue .qc-line{flex-wrap:wrap}.qp-catalogue .qc-message{margin:0;color:#536477}
 </style>
<style>
html body .qp-catalogue .qc-results{display:flex!important;flex-direction:column!important;gap:10px!important;max-height:420px;overflow:auto}
html body .qp-catalogue .qc-results[hidden]{display:none!important}
html body .qp-catalogue button.qc-result{display:grid!important;grid-template-columns:76px minmax(0,1fr) 20px!important;align-items:center!important;gap:14px!important;height:auto!important;min-height:104px!important;max-height:none!important;flex:none!important;padding:12px!important;background:#fff!important;background-image:none!important;color:#182a3c!important;border:1px solid #dce3ea!important;box-shadow:none!important;text-align:left!important;white-space:normal!important;line-height:1.45!important}
html body .qp-catalogue button.qc-result:hover{background:#f8f4eb!important;border-color:#b48b48!important}
html body .qp-catalogue button.qc-result .qc-photo{width:76px!important;height:76px!important;max-height:76px!important;object-fit:contain!important}
html body .qp-catalogue button.qc-result strong,html body .qp-catalogue button.qc-result small{display:block!important;line-height:1.45!important;white-space:normal!important;text-transform:none!important;letter-spacing:normal!important}
html body .qp-catalogue button.qc-result small{font-size:13px!important;font-weight:500!important;color:#536477!important}
</style>
 <?php
}
