const menu=document.querySelector('.mobile-nav');
if(menu){
 const narrow=window.matchMedia('(max-width:900px)');
 const sync=()=>{menu.open=!narrow.matches;};
 sync();narrow.addEventListener('change',sync);
}
