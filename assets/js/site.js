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
