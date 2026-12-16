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

/* No external market connection until the visitor explicitly opts in. */
(()=>{
 const panel=document.getElementById('privacy-panel'),dialog=document.getElementById('privacy-dialog'),toggle=document.getElementById('privacy-external');
 if(!panel||!dialog||!toggle)return;
 const key='quint-privacy-choice',version=panel.dataset.policyVersion,ttl=180*24*60*60*1000;
 let choice=null;
 try{const saved=JSON.parse(localStorage.getItem(key)||'null');if(saved&&saved.version===version&&typeof saved.external==='boolean'&&Number.isFinite(saved.expires)&&saved.expires>Date.now())choice=saved;}catch(e){}
 const apply=()=>{
  const enabled=choice?.external===true;
  document.querySelectorAll('iframe[data-privacy-src]').forEach(frame=>{
   if(enabled){if(!frame.hasAttribute('src'))frame.setAttribute('src',frame.dataset.privacySrc);frame.hidden=false;}
   else{frame.removeAttribute('src');frame.hidden=true;}
   const placeholder=frame.previousElementSibling;if(placeholder)placeholder.hidden=enabled;
  });
  panel.hidden=choice!==null;toggle.checked=enabled;
 };
 const save=external=>{choice={version,external,expires:Date.now()+ttl};try{localStorage.setItem(key,JSON.stringify(choice));}catch(e){}if(dialog.open)dialog.close();apply();};
 document.querySelectorAll('[data-privacy-choice]').forEach(b=>b.addEventListener('click',()=>save(b.dataset.privacyChoice==='accept')));
 document.querySelectorAll('[data-privacy-open]').forEach(b=>b.addEventListener('click',()=>{toggle.checked=choice?.external===true;if(!dialog.open)dialog.showModal();}));
 document.querySelector('[data-privacy-close]')?.addEventListener('click',()=>dialog.close());
 document.querySelector('[data-privacy-save]')?.addEventListener('click',()=>save(toggle.checked));
 window.addEventListener('storage',e=>{if(e.key===key){try{const v=JSON.parse(e.newValue||'null');choice=v&&v.version===version&&typeof v.external==='boolean'&&Number.isFinite(v.expires)&&v.expires>Date.now()?v:null;}catch(err){choice=null;}apply();}});
 apply();
})();
