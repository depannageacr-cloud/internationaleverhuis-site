(() => {
  'use strict';
  if (navigator.webdriver || navigator.globalPrivacyControl || navigator.doNotTrack === '1') return;
  const channels = {
    'chatgpt.com':'ChatGPT','chat.openai.com':'ChatGPT','perplexity.ai':'Perplexity',
    'copilot.microsoft.com':'Copilot','copilot.cloud.microsoft':'Copilot','gemini.google.com':'Gemini',
    'claude.ai':'Claude','grok.com':'Grok','chat.mistral.ai':'Le Chat','chat.deepseek.com':'DeepSeek',
    'you.com':'You.com','meta.ai':'Meta AI','leo.brave.com':'Brave Leo','phind.com':'Phind','kimi.com':'Kimi'
  };
  const names = Object.values(channels);
  const channel = h => channels[Object.keys(channels).find(k=>h===k || h.endsWith('.'+k))];
  const here = new URL(location.href);
  let ref;
  try {ref = new URL(document.referrer)} catch {}
  const tag = (here.searchParams.get('utm_source') || '').toLowerCase();
  const prior = here.searchParams.get('acr_via');
  const internal = ref && ref.origin===here.origin;
  const via = internal ? (names.includes(prior) && prior) : (channel(ref?.hostname||'') || channel(tag) || names.find(n=>n.toLowerCase()===tag));
  if (prior) {
    here.searchParams.delete('acr_via');
    try {history.replaceState(history.state,'',here)} catch {}
  }
  if (!via) return;
  const record = kind => fetch('/acr-count.php',{method:'POST',credentials:'omit',referrerPolicy:'origin',
    headers:{'X-ACR-Count':'1'},body:new URLSearchParams({kind,via}),keepalive:true}).catch(()=>{});
  if (!internal && performance.getEntriesByType('navigation')[0]?.type!=='reload') {
    if (document.prerendering) document.addEventListener('prerenderingchange',()=>record('visit'),{once:true});
    else record('visit');
  }
  document.addEventListener('formdata',e=>{
    if (e.target.method==='post' && new URL(e.target.action).origin===location.origin) e.formData.set('acr_via',via);
  },true);
  function contact(e){
    if (!e.isTrusted || (e.type==='auxclick' && e.button!==1)) return;
    const a=e.target.closest?.('a[href]');
    if (!a || a.hasAttribute('download')) return;
    const u=new URL(a.href,location.href);
    if(u.protocol==='tel:') return record('tel');
    if(u.protocol==='mailto:') return record('email');
    if(u.protocol==='whatsapp:' || ['wa.me','api.whatsapp.com','web.whatsapp.com','whatsapp.com'].includes(u.hostname)) return record('wa');
    if(u.origin!==location.origin || u.pathname===location.pathname || !u.pathname.endsWith('/')) return;
    const old=a.getAttribute('href');
    u.searchParams.set('acr_via',via);
    a.href=u.href;
    setTimeout(()=>a.setAttribute('href',old),100);
  }
  for(const name of ['click','auxclick']) document.addEventListener(name,contact,true);
})();