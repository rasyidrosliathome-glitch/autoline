(() => {
  'use strict';
  const key = 'autoline:pending-scroll:v1';
  const route = url => { const u = new URL(url, location.href); return u.pathname + '|' + (u.searchParams.get('page') || '') + '|' + (u.searchParams.get('role') || '') + '|' + (u.searchParams.get('job') || ''); };
  const current = route(location.href);
  const normalized = s => s.replace(/\|overview\|/, '||');
  document.addEventListener('submit', event => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || form.method.toLowerCase() !== 'post') return;
    const action = new URL(event.submitter?.getAttribute('formaction') || form.action, location.href);
    if (action.origin !== location.origin || action.pathname !== location.pathname || /logout|signout/i.test(action.pathname)) return;
    queueMicrotask(() => {
      if (event.defaultPrevented) return;
      try { sessionStorage.setItem(key, JSON.stringify({route:current,y:window.scrollY,at:Date.now()})); } catch (_) {}
    });
  });
  let saved;
  try { saved = JSON.parse(sessionStorage.getItem(key) || 'null'); sessionStorage.removeItem(key); } catch (_) { return; }
  if (!saved || normalized(saved.route) !== normalized(current) || Date.now()-saved.at > 120000 || !Number.isFinite(saved.y)) return;
  let cancelled = false;
  for (const type of ['wheel','touchstart','pointerdown','keydown']) window.addEventListener(type, () => { cancelled = true; }, {once:true,passive:true});
  const restore = () => { if (!cancelled) window.scrollTo({top:saved.y,behavior:'instant'}); };
  const ready = () => { restore(); requestAnimationFrame(restore); };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',ready,{once:true}); else ready();
  if (document.readyState !== 'complete') window.addEventListener('load',restore,{once:true});
})();
