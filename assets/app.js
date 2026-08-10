async function api(path, opts={}){
  const res = await fetch('/consequences/api.php/api/'+path, Object.assign({headers:{'Content-Type':'application/json'}}, opts));
  return res.json();
}

document.addEventListener('DOMContentLoaded', ()=>{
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
      li.textContent = `[${a.status}] (${a.kid_id}) ${a.title} - +${a.positive} / -${a.negative}`;
      el.appendChild(li);
    });
  }
  loadActions();

});
