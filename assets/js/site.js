const menu=document.querySelector('.mobile-nav');
if(menu){
 const narrow=window.matchMedia('(max-width:900px)');
 const sync=()=>{menu.open=!narrow.matches;};
 sync();narrow.addEventListener('change',sync);
}

document.querySelectorAll('img.brand-mark').forEach(img=>{
  const hideBroken=()=>{img.hidden=true;};
  img.addEventListener('error',hideBroken);
  if(img.complete&&img.naturalWidth===0)hideBroken();
});

/* Cookie preferences are independent of cookie-free market displays. */
(()=>{
 const panel=document.getElementById('privacy-panel'),dialog=document.getElementById('privacy-dialog'),toggle=document.getElementById('privacy-external');
 if(!panel||!dialog||!toggle)return;
 const key='quint-privacy-choice',version=panel.dataset.policyVersion;
 let choice=null,busy=false;
 const valid=v=>v&&v.version===version&&typeof v.external==='boolean'&&/^[a-f0-9]{64}$/.test(v.receipt||'')&&Number.isFinite(v.expires)&&v.expires>Date.now();
 try{const saved=JSON.parse(localStorage.getItem(key)||'null');if(valid(saved))choice=saved;}catch(e){}
 const reserve=()=>{const shown=dialog.open?dialog:(!panel.hidden?panel:null);document.body.style.setProperty('--privacy-reserve',shown?Math.ceil(shown.getBoundingClientRect().height)+'px':'0px');};
 const apply=()=>{
  const enabled=choice?.external===true;
  panel.hidden=choice!==null||dialog.open;toggle.checked=enabled;reserve();
 };
 const save=async external=>{
  if(busy)return;busy=true;
  const previous=choice?.receipt||'';
  const error=document.getElementById('privacy-save-error');
  if(error)error.hidden=true;
  // Clear the existing preference on withdrawal; market displays are unaffected.
  if(!external){choice=null;try{localStorage.removeItem(key);}catch(e){}apply();}
  document.querySelectorAll('[data-privacy-choice],[data-privacy-save]').forEach(b=>b.disabled=true);
  try{
   const body=new URLSearchParams({csrf:panel.dataset.csrf,locale:panel.dataset.locale,version,external:external?'1':'0',previous});
   const response=await fetch('/privacy-preference',{method:'POST',credentials:'same-origin',body});
   if(!response.ok)throw Error('receipt');
   const result=await response.json();
   if(!valid(result)||result.external!==external)throw Error('invalid receipt');
   choice=result;try{localStorage.setItem(key,JSON.stringify(choice));}catch(e){}
  }catch(e){choice=null;try{localStorage.removeItem(key);}catch(err){}if(error){error.textContent=panel.dataset.error;error.hidden=false;}}
  finally{busy=false;document.querySelectorAll('[data-privacy-choice],[data-privacy-save]').forEach(b=>b.disabled=false);if(dialog.open)dialog.close();apply();}
 };
 document.querySelectorAll('[data-privacy-choice]').forEach(b=>b.addEventListener('click',()=>save(b.dataset.privacyChoice==='accept')));
 document.querySelectorAll('[data-privacy-open]').forEach(b=>b.addEventListener('click',()=>{toggle.checked=choice?.external===true;if(!dialog.open){dialog.show();apply();}}));
 document.querySelector('[data-privacy-close]')?.addEventListener('click',()=>{dialog.close();apply();});
 document.querySelector('[data-privacy-save]')?.addEventListener('click',()=>save(toggle.checked));
 window.addEventListener('storage',e=>{if(e.key===key){try{const v=JSON.parse(e.newValue||'null');choice=valid(v)?v:null;}catch(err){choice=null;}apply();}});
 dialog.addEventListener('close',apply);
 if(typeof ResizeObserver!=='undefined'){const observer=new ResizeObserver(reserve);observer.observe(panel);observer.observe(dialog);}
 window.addEventListener('resize',reserve);
 apply();
})();

(()=>{
 const button=document.querySelector('.qp-top');
 if(!button)return;
 const ring=button.querySelector('.qp-progress');
 const star=button.querySelector('.qp-star');
 const reduced=window.matchMedia('(prefers-reduced-motion: reduce)');
 let pending=false;
 function update(){
  pending=false;
  const distance=document.documentElement.scrollHeight-window.innerHeight;
  const y=window.scrollY;
  button.hidden=distance<=0||y<Math.min(420,window.innerHeight*.55,distance*.75);
  if(button.hidden)return;
  const progress=Math.min(1,y/distance);
  ring.setAttribute('stroke-dashoffset',100*(1-progress));
  star.setAttribute('transform','rotate('+360*progress+' 32 32)');
 }
 function schedule(){
  if(!pending){pending=true;requestAnimationFrame(update);}
 }
 window.addEventListener('scroll',schedule,{passive:true});
 window.addEventListener('resize',schedule);
 window.addEventListener('pageshow',schedule);
 if(typeof ResizeObserver!=='undefined')new ResizeObserver(schedule).observe(document.body);
 button.addEventListener('click',event=>{
  if(event.detail===0)document.querySelector('.skip-site')?.focus({preventScroll:true});
  window.scrollTo({top:0,behavior:reduced.matches?'instant':'smooth'});
 });
 update();
})();
