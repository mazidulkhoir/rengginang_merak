const buttons=document.querySelectorAll(".btn");

buttons.forEach(button=>{

button.addEventListener("mouseenter",()=>{

button.style.transform="translateY(-5px) scale(1.02)";

});

button.addEventListener("mouseleave",()=>{

button.style.transform="translateY(0)";

});

});