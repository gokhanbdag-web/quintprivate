(()=>{
 const read=(k)=>{try{const v=JSON.parse(localStorage.getItem(k)||'null');return Array.isArray(v)?v:[];}catch(e){return[];}};
 const write=(k,v)=>{try{localStorage.setItem(k,JSON.stringify(v));return true;}catch(e){return false;}};
 const watchKey='quintprivate-watchlist-v1',watchRoot=document.getElementById('qp-watchlist');
 let watch=read(watchKey).filter(x=>x&&typeof x.symbol==='string'&&typeof x.name==='string');
 const renderWatch=()=>{if(!watchRoot)return;watchRoot.replaceChildren();if(!watch.length){const li=document.createElement('li');li.textContent=watchRoot.dataset.empty||'No shares saved';watchRoot.append(li);return;}watch.forEach(x=>{const li=document.createElement('li'),a=document.createElement('a');a.href=(watchRoot.dataset.analysisUrl||'/stock-analysis')+'?symbol='+encodeURIComponent(x.symbol);a.textContent=x.name+' · '+x.symbol;li.append(a);watchRoot.append(li);});};
 document.querySelectorAll('[data-watch-symbol]').forEach(btn=>{btn.addEventListener('click',()=>{const symbol=btn.dataset.watchSymbol||'',name=btn.dataset.watchName||symbol;if(!symbol)return;if(watch.some(x=>x.symbol===symbol)){watch=watch.filter(x=>x.symbol!==symbol);btn.setAttribute('aria-pressed','false');}else{watch.push({symbol,name});btn.setAttribute('aria-pressed','true');}write(watchKey,watch);renderWatch();});if(watch.some(x=>x.symbol===btn.dataset.watchSymbol))btn.setAttribute('aria-pressed','true');});
 renderWatch();
 const orderRoot=document.getElementById('qp-virtual-orders');
 if(orderRoot){
  const orderForm=document.getElementById('qp-virtual-order-form'),orderRows=document.getElementById('qp-virtual-order-rows');
  const orderKey='quintprivate-virtual-orders-v1',symbol=orderRoot.dataset.symbol||'';
  const allOrders=read(orderKey).filter(o=>o&&typeof o.id==='string'&&typeof o.symbol==='string'&&['buy','sell'].includes(o.side)&&Number.isFinite(o.quantity)&&o.quantity>0&&Number.isFinite(o.price)&&o.price>0);
  let orders=allOrders.filter(o=>o.symbol===symbol);
  const fmtOrder=n=>new Intl.NumberFormat(undefined,{maximumFractionDigits:6}).format(n);
  const renderOrders=()=>{
   orderRows.replaceChildren();
   if(!orders.length){const tr=document.createElement('tr'),td=document.createElement('td');td.colSpan=4;td.textContent=orderRoot.dataset.empty||'No virtual orders';tr.append(td);orderRows.append(tr);return;}
   orders.slice().sort((a,b)=>a.side.localeCompare(b.side)||(a.side==='buy'?b.price-a.price:a.price-b.price)||a.created-b.created).forEach(o=>{
    const tr=document.createElement('tr');
    [o.side==='buy'?(orderRoot.dataset.buy||'Buy'):(orderRoot.dataset.sell||'Sell'),fmtOrder(o.quantity),fmtOrder(o.price)].forEach(value=>{const td=document.createElement('td');td.textContent=value;tr.append(td);});
    const td=document.createElement('td'),button=document.createElement('button');button.type='button';button.className='investor-watch-button';button.textContent=orderRoot.dataset.cancel||'Cancel';button.addEventListener('click',()=>{orders=orders.filter(x=>x.id!==o.id);write(orderKey,allOrders.filter(x=>x.symbol!==symbol).concat(orders));renderOrders();});td.append(button);tr.append(td);orderRows.append(tr);
   });
  };
  orderForm.addEventListener('submit',event=>{
   event.preventDefault();const side=orderForm.elements.side.value,quantity=Number(orderForm.elements.quantity.value),price=Number(orderForm.elements.price.value);
   if(!symbol||!['buy','sell'].includes(side)||!Number.isFinite(quantity)||quantity<=0||!Number.isFinite(price)||price<=0)return;
   orders.push({id:Date.now().toString(36)+'-'+Math.random().toString(36).slice(2),symbol,side,quantity,price,created:Date.now()});
   const saved=write(orderKey,allOrders.filter(o=>o.symbol!==symbol).concat(orders));
   if(!saved){orders.pop();return;}orderForm.reset();renderOrders();
  });
  renderOrders();
 }
 const root=document.getElementById('qp-portfolio');if(!root)return;
 const form=document.getElementById('qp-portfolio-form'),body=document.getElementById('qp-portfolio-rows'),total=document.getElementById('qp-portfolio-total'),key='quintprivate-virtual-portfolio-v1';
 const labels={remove:root.dataset.labelRemove||'Remove',market:root.dataset.labelMarket||'Market value',ret:root.dataset.labelReturn||'P/L',basis:root.dataset.labelBasis||'Cost basis',unavailable:root.dataset.labelUnavailable||'Live quote unavailable',mismatch:root.dataset.labelCurrencyMismatch||'Currency mismatch'};
 let positions=read(key).filter(p=>p&&typeof p.symbol==='string'&&typeof p.currency==='string'&&/^[A-Z]{3}$/.test(p.currency)&&Number.isFinite(p.quantity)&&p.quantity>0&&Number.isFinite(p.cost)&&p.cost>0);
 const fmt=n=>new Intl.NumberFormat(undefined,{maximumFractionDigits:2}).format(n);
 const options=()=>Array.from(form.elements.symbol.options);
 const render=()=>{body.replaceChildren();const totals=new Map();if(!positions.length){const tr=document.createElement('tr'),td=document.createElement('td');td.colSpan=6;td.textContent='—';tr.append(td);body.append(tr);}
 positions.forEach(p=>{const option=options().find(o=>o.value===p.symbol);if(!option)return;const quote=Number(option.dataset.price),quoteCurrency=option.dataset.currency||'',basis=p.quantity*p.cost;totals.set(p.currency,(totals.get(p.currency)||0)+basis);const hasQuote=option.dataset.price!==''&&Number.isFinite(quote)&&quote>0;const matching=hasQuote&&quoteCurrency===p.currency;const tr=document.createElement('tr');[p.symbol,fmt(p.quantity),fmt(basis)+' '+p.currency,matching?fmt(p.quantity*quote)+' '+quoteCurrency:(hasQuote?labels.mismatch:labels.unavailable),matching?fmt((quote-p.cost)*p.quantity)+' '+quoteCurrency:(hasQuote?labels.mismatch:labels.unavailable)].forEach(v=>{const td=document.createElement('td');td.textContent=v;tr.append(td);});const td=document.createElement('td'),btn=document.createElement('button');btn.type='button';btn.className='investor-watch-button';btn.textContent=labels.remove;btn.addEventListener('click',()=>{positions=positions.filter(x=>!(x.symbol===p.symbol&&x.currency===p.currency));write(key,positions);render();});td.append(btn);tr.append(td);body.append(tr);});
 total.textContent=labels.basis+': '+Array.from(totals,([currency,value])=>currency+' '+fmt(value)).join(' · ');
 };
 form.elements.symbol.addEventListener('change',()=>{const option=options().find(o=>o.value===form.elements.symbol.value);form.elements.currency.value=option&&option.dataset.currency?option.dataset.currency:'';});
 form.addEventListener('submit',e=>{e.preventDefault();const symbol=form.elements.symbol.value,quantity=Number(form.elements.quantity.value),cost=Number(form.elements.cost.value),currency=form.elements.currency.value.trim().toUpperCase();if(!symbol||!/^[A-Z]{3}$/.test(currency)||!Number.isFinite(quantity)||quantity<=0||!Number.isFinite(cost)||cost<=0)return;const old=positions.find(p=>p.symbol===symbol&&p.currency===currency);if(old){const n=old.quantity+quantity;old.cost=(old.quantity*old.cost+quantity*cost)/n;old.quantity=n;}else positions.push({symbol,quantity,cost,currency});write(key,positions);form.reset();render();});render();
})();