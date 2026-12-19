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

// A single in-page request chain. Only committed progress can start the next slice.
(() => {
  const run=document.querySelector('[data-run-news]');
  const stop=document.querySelector('[data-stop-news]');
  const output=document.querySelector('[data-news-output]');
  if(!run||!run.form||!stop||!output||!window.fetch)return;
  let active=false, pending=false, timer, total=0;
  const show=(message,type='info')=>{
    output.hidden=false;
    output.className='alert alert-'+type;
    output.textContent=message;
  };
  const cancel=()=>{
    active=false;
    clearTimeout(timer);
    stop.hidden=true;
    run.disabled=pending;
  };
  const next=async()=>{
    if(!active||pending)return;
    pending=true;
    try{
      const data=new FormData(run.form);
      data.set('action','run-news');
      data.set('mode','background');
      const response=await fetch(run.form.action,{method:'POST',body:data,credentials:'same-origin',redirect:'error'});
      if(!response.ok)throw new Error();
      const result=await response.json();
      total+=result.count;
      for(const key of ['used','pending','usage']){
        const metric=document.querySelector('[data-news-'+key+']');
        if(metric)metric.textContent=result[key];
      }
      const more=active&&result.status==='continuing';
      const message=active?result.message:'Automatic continuation stopped. Saved progress is retained.';
      show(message+' New imports this run: '+total+'.',more?'info':result.status==='success'?'success':'warning');
      if(more)timer=setTimeout(next,2500);
      else cancel();
    }catch(error){
      cancel();
      show('Could not confirm the last request. Refresh Automation status before retrying.','warning');
    }finally{
      pending=false;
      run.disabled=active;
    }
  };
  run.form.addEventListener('submit',event=>{
    event.preventDefault();
    if(active||pending)return;
    active=true;
    total=0;
    run.disabled=true;
    stop.hidden=false;
    show('Importing news. You can browse the website in another tab.');
    next();
  });
  stop.addEventListener('click',()=>{
    cancel();
    show(pending?'Finishing the current request. No further requests will start.':'Automatic continuation stopped. Saved progress is retained.');
  });
  window.addEventListener('pagehide',cancel);
})();
