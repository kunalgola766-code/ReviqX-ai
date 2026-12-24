(() => {
  const plan = document.getElementById('ob-plan');
  if (plan) {
    const update = () => {
      const option = plan.selectedOptions[0];
      if (!option) return;
      const price = '₹' + Number(option.dataset.price).toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2});
      document.querySelectorAll('[data-ob-period]').forEach(el => el.textContent = option.dataset.period);
      document.querySelectorAll('[data-ob-price],[data-ob-total]').forEach(el => el.textContent = price);
    };
    plan.addEventListener('change', update); update();
  }
  const form = document.getElementById('ob-form');
  if (!form) return;
  let dirty = false;
  form.addEventListener('input', () => { dirty = true; });
  form.addEventListener('change', () => { dirty = true; });
  form.addEventListener('submit', () => { dirty = false; });
  window.addEventListener('beforeunload', e => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  const link=form.querySelector('[name="review_url"]'), verify=document.getElementById('ob-verify-link');
  if (link && verify) {
    link.addEventListener('input', () => {
      try { const u=new URL(link.value); const allowed=['google.com','www.google.com','google.co.in','www.google.co.in','maps.google.com','maps.google.co.in','maps.app.goo.gl','g.page','goo.gl','search.google.com'];
        verify.hidden=!(u.protocol==='https:' && !u.username && !u.password && !u.port && allowed.includes(u.hostname));
        if(!verify.hidden) verify.href=u.href;
      } catch { verify.hidden=true; }
    });
    link.dispatchEvent(new Event('input'));
  }
  form.querySelectorAll('[data-tags]').forEach(box => {
    const field=box.dataset.tags, input=box.querySelector('input:not([type=hidden])'), hidden=box.querySelector('[type=hidden]'), list=box.querySelector('.ob-tag-list');
    const counter=document.getElementById('ob-'+field+'-count');
    let tags=hidden.value.split(',').map(x=>x.trim()).filter(Boolean).slice(0,5);
    function render(){
      list.replaceChildren(); hidden.value=tags.join(', '); counter.textContent=tags.length+'/5';
      tags.forEach((tag,i)=>{ const item=document.createElement('span'); item.className='ob-tag'; item.append(document.createTextNode(tag));
        const b=document.createElement('button'); b.type='button'; b.textContent='×'; b.setAttribute('aria-label','Remove '+tag);
        b.addEventListener('click',()=>{ tags.splice(i,1); render(); dirty=true; }); item.append(b); list.append(item); });
    }
    function add(){ const value=input.value.trim(); if(!value) return;
      if(tags.length>=5 || tags.some(t=>t.toLocaleLowerCase()===value.toLocaleLowerCase()) || value.length>80) {
        input.setCustomValidity('Use up to five unique tags of 80 characters or fewer.'); input.reportValidity(); return;
      }
      tags.push(value); input.value=''; input.setCustomValidity(''); render(); dirty=true;
    }
    input.addEventListener('input',()=>{ input.setCustomValidity(''); if(input.value.includes(',')) { const parts=input.value.split(','); input.value=parts.shift(); add(); parts.forEach(p=>{input.value=p; add();}); } });
    input.addEventListener('keydown',e=>{if(e.key==='Enter' || e.key===','){e.preventDefault(); add();}});
    form.addEventListener('submit',()=>{ if(input.value.trim()) add(); });
    render();
  });
})();