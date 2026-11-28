document.addEventListener("DOMContentLoaded",function(){
 const sidebar=document.getElementById("sidebar"),toggle=document.getElementById("menuToggle");
 if(toggle) toggle.addEventListener("click",()=>sidebar.classList.toggle("show"));
 document.addEventListener("click",e=>{if(window.innerWidth<992 && sidebar && sidebar.classList.contains("show") && !sidebar.contains(e.target) && e.target!==toggle) sidebar.classList.remove("show");});
 document.querySelectorAll("[data-confirm]").forEach(el=>el.addEventListener("click",e=>{if(!confirm(el.dataset.confirm||"Bạn có chắc chắn muốn thực hiện?"))e.preventDefault();}));
});
