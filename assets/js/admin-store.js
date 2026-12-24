(() => {
    const form = document.getElementById('wizard');
    if (!form) return;
    const message = document.getElementById('message');
    const field = name => form.elements.namedItem(name);
    const search = (input, output, type, select) => {
        const box = document.getElementById(input);
        if (!box) return;
        const results = document.getElementById(output);
        let timer;
        box.addEventListener('input', () => {
            clearTimeout(timer);
            results.replaceChildren();
            const q = box.value.trim();
            if (q.length < 3) return;
            timer = setTimeout(async () => {
                try {
                    const response = await fetch('index.php?route=admin/create-store&lookup='+type+'&q='+encodeURIComponent(q));
                    const rows = await response.json();
                    if (q !== box.value.trim()) return;
                    if (!response.ok) throw Error();
                    if (!rows.length) results.textContent = 'No matches.';
                    for (const row of rows) {
                        const button = document.createElement('button');
                        button.type = 'button';
                        button.textContent = [row.name,row.email,row.phone,row.address].filter(Boolean).join(' · ');
                        button.onclick = () => select(row);
                        results.append(button);
                    }
                } catch { results.textContent = 'Search unavailable. Try again or use manual setup.'; }
            },400);
        });
    };
    if (field('owner_mode')) {
        const toggle = () => document.getElementById('owner_search').hidden = field('owner_mode').value !== 'existing';
        field('owner_mode').onchange = toggle;
        toggle();
        search('owners','owner_results','owners',row=>{
            field('owner_name').value=row.name;
            field('email').value=row.email;
            field('phone').value=row.phone || '';
        });
    }
    if (field('mode')) {
        const toggle = () => {
            const google = field('mode').value === 'google';
            document.getElementById('google_search').hidden = !google;
            for (const key of ['name','address','review_url']) field(key).readOnly=google;
        };
        field('mode').onchange = toggle;
        toggle();
        search('places','place_results','places',row=>{
            field('place_id').value = row.place_id;
            form.requestSubmit(form.querySelector('[value=load_place]'));
        });
    }
    for (const input of document.querySelectorAll('.tag-input')) {
        const chips=document.getElementById(input.name+'_tags');
        const count=document.getElementById(input.name+'_count');
        const render=()=>{
            const values=input.value.split(',').map(s=>s.trim()).filter(Boolean);
            const unique=[...new Set(values.map(s=>s.toLowerCase()))];
            input.setCustomValidity(values.length>5?'Use up to five tags.':unique.length!==values.length?'Remove duplicate tags.':'');
            count.textContent=values.length+'/5';
            chips.replaceChildren();
            values.forEach((tag,index)=>{
                const button=document.createElement('button');
                button.type='button';
                button.textContent=tag+' ×';
                button.setAttribute('aria-label','Remove '+tag);
                button.onclick=()=>{
                    values.splice(index,1);
                    input.value=values.join(', ');
                    render();
                };
                chips.append(button);
            });
        };
        input.addEventListener('input',render);
        render();
    }
    if (field('plan')) {
        const plans=JSON.parse(document.getElementById('plans').textContent);
        const update=()=>{
            const plan=plans[field('plan').value];
            const method=field('method').value;
            document.getElementById('offline').hidden=!['cash','transfer'].includes(method);
            if (!plan) return;
            const remaining=method==='complimentary'?0:plan.price-Number(field('discount').value);
            const total=field('coupon').value?'Recalculate to check coupon':('₹'+remaining.toFixed(2));
            document.getElementById('price').textContent='Original ₹'+(plan.original_price||plan.price)+' · '+plan.period_label+' · Payable '+total;
        };
        form.addEventListener('input',update);
        update();
    }
    form.addEventListener('submit',event=>{
        if (form.dataset.sending) {event.preventDefault();return;}
        form.dataset.sending='1';
        message.textContent='Saving…';
    });
    window.addEventListener('pageshow',()=>delete form.dataset.sending);
})();
