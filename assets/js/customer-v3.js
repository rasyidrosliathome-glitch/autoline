document.addEventListener('DOMContentLoaded',()=>{
 const f=document.getElementById('cv3-book');if(!f)return;
 const label=n=>f.querySelector(`[name="${n}"]`).closest('label');
 const workshop=f.querySelector('[name="branch"]').previousElementSibling;
 const submit=f.querySelector('button[type=submit]');
 const groups=[[label('vehicle')],[f.querySelector('.multi-services')],[workshop,label('date'),label('time'),document.getElementById('schedule-info'),label('notes')],[]];
 if(workshop)workshop.style.gridColumn='1/-1';
 label('notes').style.gridColumn='1/-1';
 const names=['Vehicle','Services','Schedule','Review'];let step=0;
 const nav=document.createElement('div');nav.className='cv3-steps';
 const panels=groups.map((nodes,i)=>{const p=document.createElement('section');p.className='cv3-step';const h=document.createElement('h3');h.textContent=names[i];p.append(h,...nodes.filter(Boolean));f.insertBefore(p,submit);return p;});
 const vehicle=f.elements.vehicle, original=vehicle.closest('label');
 const cards=document.createElement('div');cards.className='cv3-vehicles';
 for(const opt of vehicle.options){const b=document.createElement('button');b.type='button';b.className='cv3-vehicle';b.dataset.value=opt.value;if(opt.dataset.photo){const img=document.createElement('img');img.src=opt.dataset.photo;img.alt='';b.append(img);}const name=document.createElement('strong');name.textContent=opt.dataset.brand||opt.textContent;const plate=document.createElement('span');plate.textContent=opt.dataset.plate||'';b.append(name,plate);b.onclick=()=>{vehicle.value=opt.value;syncVehicles();};cards.append(b);}
 const syncVehicles=()=>{for(const b of cards.children)b.setAttribute('aria-pressed',String(b.dataset.value===vehicle.value));};
 if(cards.children.length){original.hidden=true;panels[0].append(cards);syncVehicles();}
 const review=document.createElement('div');review.className='cv3-review';panels[3].append(review);
 const controls=document.createElement('div');controls.className='cv3-controls';
 const back=document.createElement('button'),next=document.createElement('button');back.type=next.type='button';back.textContent='Back';next.textContent='Continue';back.className='secondary';controls.append(back,next,submit);f.append(controls);f.prepend(nav);
 const show=()=>{panels.forEach((p,i)=>p.hidden=i!==step);nav.replaceChildren(...names.map((n,i)=>{const x=document.createElement('span');x.textContent=`${i+1}. ${n}`;if(i===step)x.setAttribute('aria-current','step');return x;}));back.hidden=step===0;next.hidden=step===3;submit.hidden=step!==3;if(step===3){review.replaceChildren();const values=[['Vehicle',f.vehicle.selectedOptions[0]?.textContent],['Services',[...f.querySelectorAll('[name="services[]"]:checked')].map(x=>x.closest('label').textContent.trim()).join(', ')],['Custom request',f.custom_service.value],['Workshop',workshop?.querySelector('input')?.value || 'Autoline Service Centre, Shah Alam'],['Date',f.date.value],['Time',f.time.selectedOptions[0]?.textContent],['Notes',f.notes.value]];for(const [k,v] of values){const p=document.createElement('p');p.textContent=k+': '+(v||'Not specified');review.append(p);}}};
 next.onclick=()=>{for(const x of panels[step].querySelectorAll('input,select,textarea'))if(!x.reportValidity())return;if(step===1&&!f.querySelector('[name="services[]"]:checked')&&!f.custom_service.value.trim()){alert('Select a service or enter a custom request.');return;}if(step===2&&(f.time.disabled||!f.time.value)){alert('Select an available arrival time.');return;}step++;show();};back.onclick=()=>{step--;show();};f.addEventListener('submit',e=>{if(step!==3){e.preventDefault();next.click();}});f.addEventListener('invalid',e=>{const i=panels.findIndex(p=>p.contains(e.target));if(i>=0){step=i;show();}},true);show();
});
