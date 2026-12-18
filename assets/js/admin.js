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
