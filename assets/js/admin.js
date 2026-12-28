document.querySelectorAll('[data-locale-tabs]').forEach(nav=>{
  const tabs=Array.from(nav.querySelectorAll('[role=tab]'));
  const select=(tab,focus=false)=>{
    for(const item of tabs){
      const active=item===tab;
      item.setAttribute('aria-selected',String(active));
      item.tabIndex=active?0:-1;
      const panel=document.getElementById(item.getAttribute('aria-controls'));
      if(panel)panel.hidden=!active;
    }
    if(focus)tab.focus();
  };
  tabs.forEach((tab,i)=>{
    tab.addEventListener('click',e=>{e.preventDefault();select(tab,true);});
    tab.addEventListener('keydown',e=>{
      let next;
      if(e.key==='ArrowRight')next=(i+1)%tabs.length;
      else if(e.key==='ArrowLeft')next=(i+tabs.length-1)%tabs.length;
      else if(e.key==='Home')next=0;
      else if(e.key==='End')next=tabs.length-1;
      else return;
      e.preventDefault();select(tabs[next],true);
    });
  });
  if(tabs.length)select(tabs[0]);
});

const workspace=document.querySelector('[data-workspace-menu]');
if(workspace){
  const narrow=window.matchMedia('(max-width:760px)');
  const sync=()=>{workspace.open=!narrow.matches;};
  sync();
  narrow.addEventListener('change',sync);
}
document.querySelectorAll('.panel-card .table-responsive').forEach(wrapper=>{
  const table=wrapper.querySelector('table');
  if(!table||!table.tHead||table.tHead.rows.length!==1||!table.tBodies.length)return;
  const labels=Array.from(table.tHead.rows[0].cells,cell=>cell.textContent.trim());
  for(const body of table.tBodies){
    for(const row of body.rows){
      if(row.cells.length!==labels.length||Array.from(row.cells).some(cell=>cell.colSpan!==1))continue;
      row.classList.add('panel-data-row');
      Array.from(row.cells).forEach((cell,i)=>{cell.dataset.label=labels[i];});
    }
  }
  if(table.querySelector('.panel-data-row'))wrapper.classList.add('panel-table-adaptive');
});

document.querySelectorAll('form').forEach(form=>{
  const provider=form.querySelector('select[name="data[provider]"]');
  const groups=Array.from(form.querySelectorAll('[data-translation-provider]'));
  if(!provider||!groups.length)return;
  const sync=()=>{
    for(const group of groups){
      const active=group.dataset.translationProvider===provider.value;
      group.hidden=!active;
      group.disabled=!active;
    }
  };
  provider.addEventListener('change',sync);
  sync();
});

// Continue only after the server committed translation progress in the previous request.
(() => {
  const stop=document.querySelector('[data-stop-news]');
  const run=document.querySelector('[data-run-news]');
  if(!stop||!run||!run.form||!run.form.requestSubmit)return;
  stop.hidden=false;
  const timer=setTimeout(()=>run.form.requestSubmit(run),2500);
  const cancel=()=>{clearTimeout(timer);stop.hidden=true;};
  stop.addEventListener('click',()=>{
    cancel();
    const status=stop.previousElementSibling;
    if(status)status.textContent='Automatic continuation stopped. Saved progress is retained.';
  });
  run.form.addEventListener('submit',cancel);
  window.addEventListener('pagehide',cancel,{once:true});
})();


const evidenceHelper=document.querySelector('[data-research-evidence-helper]');
if(evidenceHelper){
  const symbol=document.querySelector('[name="data[symbol]"]');
  const publisher=document.querySelector('[name="data[source_name]"]');
  const issuer=evidenceHelper.querySelector('[data-evidence-issuer]');
  const portal=evidenceHelper.querySelector('[data-evidence-portal]');
  const finder=evidenceHelper.querySelector('[data-evidence-fetch]');
  const search=evidenceHelper.querySelector('[data-evidence-search]');
  let portals={};
  try{portals=JSON.parse(evidenceHelper.dataset.officialPortals||'{}');}catch(_error){portals={};}
  const selectedName=()=>symbol&&symbol.selectedOptions.length?symbol.selectedOptions[0].textContent.trim():'';
  if(publisher&&publisher.value===selectedName())publisher.dataset.autofilled='1';
  const refreshEvidence=()=>{
    if(!symbol)return;
    const name=selectedName();
    const key=symbol.value;
    if(issuer)issuer.textContent=name||'Choose a listed company to find its official investor-relations sources.';
    if(publisher&&name&&(publisher.value===''||publisher.dataset.autofilled==='1')){
      publisher.value=name;
      publisher.dataset.autofilled='1';
    }
    if(portal){
      const url=portals[key]||'';
      if(url){portal.href=url;portal.hidden=false;}
      else{portal.removeAttribute('href');portal.hidden=true;}
      if(finder)finder.hidden=!url;
    }
    if(search){
      search.href='https://www.google.com/search?q='+encodeURIComponent(name+' investor relations annual report financial results official');
      search.hidden=!name;
    }
  };
  if(publisher)publisher.addEventListener('input',()=>{publisher.dataset.autofilled='0';});
  if(symbol)symbol.addEventListener('change',refreshEvidence);
  refreshEvidence();
}


document.querySelectorAll('[data-use-evidence-url]').forEach(button=>{
  button.addEventListener('click',()=>{
    const url=document.querySelector('[name="data[source_url]"]');
    const publisher=document.querySelector('[name="data[source_name]"]');
    const title=document.querySelector('[name="data[source_title]"]');
    const date=document.querySelector('[name="data[source_date]"]');
    if(url){url.value=button.dataset.useEvidenceUrl||'';url.dispatchEvent(new Event('input',{bubbles:true}));}
    if(publisher){publisher.value=button.dataset.evidencePublisher||publisher.value;publisher.dataset.autofilled='1';}
    if(title){title.value=button.dataset.evidenceTitle||'';}
    if(date&&button.dataset.evidenceDate){date.value=button.dataset.evidenceDate;}
    if(url){url.focus();url.scrollIntoView({behavior:'smooth',block:'center'});}
  });
});
