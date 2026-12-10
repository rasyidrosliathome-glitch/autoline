// Progressive enhancement: content remains visible without JavaScript.
if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches && 'IntersectionObserver' in window) {
  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => { if (entry.isIntersecting) { entry.target.classList.add('premium-enter'); observer.unobserve(entry.target); } });
  }, {threshold: 0.12});
  document.querySelectorAll('.hero-content,.hero-visual,.page-hero > *, .section-heading,.service-card,.service-row,.values-grid article,.journey-copy,.about-copy,.team-roles article,.auth-panel,.contact-form,.application-form,.customer-premium main > header,.customer-premium main article,.garage-add,.dash main > h1,.dash-grid article').forEach(el => observer.observe(el));
}
const nav = document.querySelector('.home-v2 .site-header');
if(nav){const sync=()=>nav.classList.toggle('scrolled',window.scrollY>40);window.addEventListener('scroll',sync,{passive:true});sync();}
if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches && 'IntersectionObserver' in window) {const io=new IntersectionObserver(entries=>entries.forEach(e=>{if(e.isIntersecting){e.target.classList.add('premium-enter');io.unobserve(e.target);}}),{threshold:.12});document.querySelectorAll('.editorial h2,.experience-grid article,.feature-split>div,.closing a').forEach(el=>io.observe(el));}
