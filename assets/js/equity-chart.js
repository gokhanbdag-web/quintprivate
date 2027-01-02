(()=> {
 'use strict';
 const day=86400;
 const formatNumber=(value,currency)=>new Intl.NumberFormat(document.documentElement.lang||'en',{maximumFractionDigits:2}).format(value)+(currency?' '+currency:'');
 document.querySelectorAll('[data-equity-chart]').forEach(root=>{
  let series=[];
  try{series=JSON.parse(root.dataset.series||'[]');}catch(e){return;}
  if(!Array.isArray(series)||series.length<2)return;
  const canvas=root.querySelector('canvas'),ctx=canvas?.getContext('2d');
  if(!canvas||!ctx)return;
  const currency=root.dataset.currency||'';
  let period='3M';
  const visible=()=>{
   const last=series[series.length-1]?.time||0;
   const days=period==='1M'?31:period==='3M'?92:period==='6M'?183:period==='1Y'?366:Infinity;
   const cutoff=days===Infinity?0:last-days*day;
   const filtered=series.filter(x=>x&&Number.isFinite(x.time)&&x.time>=cutoff&&['open','high','low','close'].every(k=>Number.isFinite(Number(x[k]))));
   return filtered.length>=2?filtered:series;
  };
  const render=()=>{
   const width=Math.max(320,Math.floor(canvas.clientWidth||900));
   const height=440;
   const dpr=Math.max(1,Math.min(2,window.devicePixelRatio||1));
   canvas.width=Math.round(width*dpr);canvas.height=Math.round(height*dpr);
   canvas.style.width='100%';canvas.style.height='auto';
   ctx.setTransform(dpr,0,0,dpr,0,0);
   ctx.clearRect(0,0,width,height);
   const data=visible();
   const left=16,right=86,top=22,bottom=56,volumeHeight=72;
   const plotWidth=width-left-right,priceBottom=height-bottom-volumeHeight,plotHeight=priceBottom-top;
   if(plotWidth<=0||plotHeight<=0)return;
   const min=Math.min(...data.map(x=>Number(x.low)));
   const max=Math.max(...data.map(x=>Number(x.high)));
   const padding=Math.max((max-min)*.08,max*.002,0.0001);
   const lo=min-padding,hi=max+padding,range=hi-lo||1;
   const y=value=>top+(hi-Number(value))/range*plotHeight;
   ctx.fillStyle='#ffffff';ctx.fillRect(0,0,width,height);
   ctx.font='12px system-ui, sans-serif';
   ctx.textBaseline='middle';
   for(let n=0;n<=4;n++){
    const value=hi-(range*n/4),py=y(value);
    ctx.strokeStyle='#e8edf2';ctx.lineWidth=1;ctx.beginPath();ctx.moveTo(left,py);ctx.lineTo(width-right+4,py);ctx.stroke();
    ctx.fillStyle='#647386';ctx.textAlign='left';ctx.fillText(formatNumber(value,currency),width-right+12,py);
   }
   const maxVolume=Math.max(1,...data.map(x=>Number(x.volume)||0));
   const slot=plotWidth/data.length;
   const bodyWidth=Math.max(1.5,Math.min(12,slot*.62));
   data.forEach((candle,index)=>{
    const x=left+(index+.5)*slot;
    const open=Number(candle.open),close=Number(candle.close),high=Number(candle.high),low=Number(candle.low);
    const positive=close>=open,colour=positive?'#14866d':'#c14f50';
    ctx.strokeStyle=colour;ctx.lineWidth=1.25;ctx.beginPath();ctx.moveTo(x,y(high));ctx.lineTo(x,y(low));ctx.stroke();
    const bodyTop=Math.min(y(open),y(close)),bodyHeight=Math.max(1,y(open)-y(close));
    ctx.fillStyle=colour;ctx.fillRect(x-bodyWidth/2,bodyTop,bodyWidth,bodyHeight);
    const volume=Number(candle.volume)||0;
    if(volume>0){
     const vh=volume/maxVolume*(volumeHeight-12);
     ctx.globalAlpha=.42;ctx.fillRect(x-bodyWidth/2,height-24-vh,bodyWidth,vh);ctx.globalAlpha=1;
    }
   });
   ctx.strokeStyle='#d7dfe8';ctx.beginPath();ctx.moveTo(left,priceBottom+1);ctx.lineTo(width-right+4,priceBottom+1);ctx.stroke();
   const labels=[0,Math.floor((data.length-1)/2),data.length-1];
   ctx.fillStyle='#647386';ctx.textAlign='center';ctx.textBaseline='top';
   labels.forEach(index=>{
    const date=new Date(data[index].time*1000);
    ctx.fillText(new Intl.DateTimeFormat(document.documentElement.lang||'en',{day:'2-digit',month:'short',year:'2-digit',timeZone:'UTC'}).format(date),left+(index+.5)*slot,height-17);
   });
   const last=data[data.length-1],prior=data[data.length-2];
   canvas.title=new Intl.DateTimeFormat(document.documentElement.lang||'en',{dateStyle:'medium',timeZone:'UTC'}).format(new Date(last.time*1000))+' · '+formatNumber(Number(last.close),currency)+' · '+(Number(prior.close)>0?(((Number(last.close)/Number(prior.close))-1)*100).toFixed(2)+'%':'');
  };
  root.querySelectorAll('[data-equity-window]').forEach(button=>button.addEventListener('click',()=>{
   period=button.dataset.equityWindow||'3M';
   root.querySelectorAll('[data-equity-window]').forEach(item=>item.setAttribute('aria-pressed',item===button?'true':'false'));
   render();
  }));
  if('ResizeObserver' in window){new ResizeObserver(render).observe(root);}else{window.addEventListener('resize',render,{passive:true});}
  render();
 });
})();
