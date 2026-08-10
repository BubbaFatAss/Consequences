let csrfToken = null;
async function api(path, opts={}){
  const headers = Object.assign({'Content-Type':'application/json'}, (opts.headers||{}));
  if (csrfToken) headers['X-CSRF-Token'] = csrfToken;
  const res = await fetch('/consequences/api.php/api/'+path, Object.assign({}, opts, {headers}));
  return res.json();
}

document.addEventListener('DOMContentLoaded', ()=>{
  // authentication UI (used by admin.php and carer.php)
  const loginForm = document.getElementById('login-form');
  const whoamiEl = document.getElementById('whoami');
  async function refreshWhoami(){
    if (!whoamiEl) return;
    const r = await api('auth/whoami');
    if (r.carer) {
      csrfToken = r.csrf_token || r.csrfToken || csrfToken;
      window.csrfToken = csrfToken;
      whoamiEl.innerHTML = `<div>Signed in as <strong>${r.carer.name||r.carer.email}</strong> ${r.carer.is_primary?'<em>(Primary)</em>':''} <button id="logout">Logout</button></div>`;
      document.getElementById('logout').addEventListener('click', async ()=>{ await api('auth/logout',{method:'POST'}); refreshWhoami(); });
    } else {
      whoamiEl.innerHTML = '';
    }
  }
  refreshWhoami();
  if (loginForm) loginForm.addEventListener('submit', async e=>{
    e.preventDefault();
    const fd = new FormData(loginForm);
    const obj = { email: fd.get('email'), password: fd.get('password') };
    const res = await api('auth/login', {method:'POST', body:JSON.stringify(obj)});
    if (res.error) { alert('Login failed: ' + res.error); return; }
    refreshWhoami();
  });

  const addKid = document.getElementById('add-kid');
  if (addKid) addKid.addEventListener('submit', async e=>{
    e.preventDefault();
    const data = {name: addKid.name.value};
    const r = await api('kids', {method:'POST', body:JSON.stringify(data)});
    document.getElementById('kid-result').innerText = 'Created kid ID ' + r.id + ' token: ' + r.token;
    loadKids();
  });

  async function loadKids(){
    const kids = await api('kids');
    const el = document.getElementById('kids-list');
    if (!el) return;
    el.innerHTML = '';
    kids.forEach(k=>{
      const li = document.createElement('li');
      li.innerHTML = `<strong>${k.id}: ${k.name}</strong> <small>(${k.token})</small>`;
      const btn = document.createElement('button');
      btn.textContent = 'Invite / QR';
      btn.addEventListener('click', ()=>{
        const base = window.location.origin + '/consequences'; // assumption: installed at /consequences
        const invite = base + '/kid.php?t=' + encodeURIComponent(k.token);
        const qr = 'https://chart.googleapis.com/chart?chs=200x200&cht=qr&chl=' + encodeURIComponent(invite);
        const area = document.getElementById('invite-area');
        area.innerHTML = `<p>Invite URL: <a href="${invite}" target="_blank">${invite}</a></p><p><img src="${qr}" alt="QR"></p>`;
      });
      li.appendChild(btn);
      el.appendChild(li);
    });
  }
  loadKids();

  const createAction = document.getElementById('create-action');
  if (createAction) createAction.addEventListener('submit', async e=>{
    e.preventDefault();
    const fd = new FormData(createAction);
    const obj = {};
    fd.forEach((v,k)=> obj[k]=v);
    obj.ongoing = createAction.ongoing.checked ? 1 : 0;
    obj.auto_result = fd.get('auto_result') || 'none';
    // collect levels from UI
    const levels = [];
    document.querySelectorAll('#levels-list .level-row').forEach((row, idx)=>{
      const label = row.querySelector('[name="level_label"]').value;
      const ds = parseInt(row.querySelector('[name="level_delta"]').value || '0', 10);
      const desc = row.querySelector('[name="level_desc"]').value;
      if (label) levels.push({label, delta_stars: ds, description: desc, position: idx});
    });
    if (levels.length) obj.levels = levels;
    const r = await api('actions',{method:'POST', body:JSON.stringify(obj)});
    alert('Created action '+ r.id);
    loadActions();
  });

  async function loadActions(){
    const el = document.getElementById('actions-list');
    if (!el) return;
    const actions = await api('actions');
    el.innerHTML = '';
    actions.forEach(a=>{
      const li = document.createElement('li');
      li.innerHTML = `<strong>[${a.status}] (${a.kid_id}) ${a.title}</strong><div>${a.positive ? '<em>+ ' + a.positive + '</em> ' : ''}${a.negative ? '<em>- ' + a.negative + '</em>' : ''}</div>`;
      if (a.levels && a.levels.length){
        const ul = document.createElement('ol');
        a.levels.forEach(l=>{
          const li2 = document.createElement('li');
          li2.innerHTML = `<strong>${l.label}</strong> (${l.delta_stars >= 0 ? '+'+l.delta_stars : l.delta_stars} stars) <div>${l.description || ''}</div>`;
          ul.appendChild(li2);
        });
        li.appendChild(ul);
      }
      el.appendChild(li);
    });
  }
  loadActions();

});
