// Kairos client-side enhancements
(function(){
  // Dark mode toggle
  const t = document.getElementById('darkToggle');
  if(t){
    t.addEventListener('click',()=>{
      document.body.classList.toggle('dark');
      const v = document.body.classList.contains('dark') ? '1' : '0';
      document.cookie = 'kairos_dark='+v+';path=/;max-age=31536000';
    });
  }

  // Daily quote
  const quotes = [
    "Small steps every day.",
    "Progress, not perfection.",
    "You are 1% better today.",
    "Bloom where you are planted.",
    "Kairos: the right moment is now.",
    "A calm mind achieves more.",
    "Plant seeds today, harvest joy tomorrow.",
  ];
  const q = document.getElementById('dailyQuote');
  if(q){ q.textContent = '— ' + quotes[new Date().getDate() % quotes.length]; }

  // Task checkbox AJAX
  document.querySelectorAll('[data-toggle-task]').forEach(el=>{
    el.addEventListener('click',async()=>{
      const id = el.dataset.toggleTask;
      const row = el.closest('.task');
      row.classList.toggle('done');
      el.classList.toggle('checked');
      try{
        await fetch('/kairos/pages/tasks.php?toggle='+id,{method:'POST',headers:{'X-Requested-With':'fetch'}});
      }catch(e){}
    });
  });

  // Animate progress bars on load
  document.querySelectorAll('.progress > span').forEach(b=>{
    const w = b.style.width;
    b.style.width = '0';
    requestAnimationFrame(()=>{ setTimeout(()=>{b.style.width=w;},80); });
  });
})();
