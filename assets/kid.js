document.addEventListener('DOMContentLoaded', ()=>{
  const loginArea = document.getElementById('login-area');
  const dashboard = document.getElementById('kid-dashboard');
  const nameEl = document.getElementById('kid-name');
  const tokenInput = document.getElementById('token-input');
  const tokenBtn = document.getElementById('token-login');

  async function api(path, opts={}){
    const res = await fetch('/consequences/api.php/api/'+path, Object.assign({headers:{'Content-Type':'application/json'}}, opts));
    return res.json();
  }
  tokenBtn.addEventListener('click', async ()=>{
    const token = tokenInput.value.trim();
    if (!token) return;
    const kid = await api('kid_token', {method:'POST', body:JSON.stringify({token})});
    if (kid.error) { alert('Invalid token'); return; }
    localStorage.setItem('kid_token', token);
    localStorage.setItem('kid_id', kid.id);
    // set long-lived cookie (approx 12 months)
    const days = 365; const d = new Date(); d.setTime(d.getTime() + (days*24*60*60*1000));
    document.cookie = `kid_token=${token}; expires=${d.toUTCString()}; path=/`;
    showDashboard(kid);
  });

  function showDashboard(kid){
    loginArea.style.display = 'none';
    dashboard.style.display = 'block';
    nameEl.textContent = 'Hi ' + (kid.name || 'there') + '!';
    // celebratory animation when a parent passes/fails or stars change
    // For now simple DOM flash
    loadKidActions(kid.id);
    loadStars(kid.id);
  }

  // auto-login if token stored
  const urlParams = new URLSearchParams(window.location.search);
  const t = urlParams.get('t');
  const stored = t || localStorage.getItem('kid_token') || (document.cookie.match(/kid_token=([^;]+)/) || [])[1];
  if (stored) {
    (async ()=>{
      const kid = await api('kid_token', {method:'POST', body:JSON.stringify({token:stored})});
      if (!kid.error) showDashboard(kid);
    })();
  }

  // Kid-specific functionality
  async function loadKidActions(kid_id){
    const actions = await api('actions?kid_id=' + encodeURIComponent(kid_id));
    const el = document.getElementById('kid-actions');
    el.innerHTML = '';
    actions.forEach(a=>{
      if (a.status !== 'active') return; // only active actions
      const li = document.createElement('li');
      li.className = 'kid-action';
      li.innerHTML = `<div class="action-title">${a.title}</div><div class="action-expires">${a.end_date?('Expires: '+a.end_date):'Ongoing'}</div>`;
      const levels = a.levels || [];
      const lvlContainer = document.createElement('div');
      lvlContainer.className = 'action-levels';
      levels.forEach(l=>{
        const b = document.createElement('div');
        b.className = 'level-pill';
        b.textContent = l.label + (l.delta_stars ? (' (' + (l.delta_stars>0?'+':'')+l.delta_stars + ')') : '');
        lvlContainer.appendChild(b);
      });
      li.appendChild(lvlContainer);

      const btnPass = document.createElement('button'); btnPass.textContent = 'I passed';
      const btnFail = document.createElement('button'); btnFail.textContent = 'I failed';
      btnPass.addEventListener('click', ()=>openLevelModal(a));
      btnFail.addEventListener('click', ()=>markAction(a.id, 'failed'));
      li.appendChild(btnPass); li.appendChild(btnFail);
      el.appendChild(li);
    });
  }

  async function loadStars(kid_id){
    const res = await api('stars?kid_id=' + encodeURIComponent(kid_id));
    document.getElementById('star-count').textContent = res.total || 0;
  }

  // Modal handling
  const modal = document.getElementById('level-modal');
  const modalLevels = document.getElementById('modal-levels');
  const modalTitle = document.getElementById('modal-action-title');
  const modalCancel = document.getElementById('modal-cancel');
  let currentActionForModal = null;

  function openLevelModal(action){
    currentActionForModal = action;
    modalTitle.textContent = 'How well did you do for: ' + action.title;
    modalLevels.innerHTML = '';
    (action.levels || []).forEach(l=>{
      const btn = document.createElement('button');
      btn.textContent = l.label + (l.delta_stars?(' ('+(l.delta_stars>0?'+':'')+l.delta_stars+')'):'');
      btn.addEventListener('click', ()=>{
        markAction(action.id, 'passed', l.id);
      });
      modalLevels.appendChild(btn);
    });
    modal.style.display = 'block';
  }

  modalCancel.addEventListener('click', ()=>{ modal.style.display = 'none'; currentActionForModal = null; });

  async function markAction(action_id, status, level_id = null){
    const kid_id = localStorage.getItem('kid_id');
    await api('mark', {method:'POST', body:JSON.stringify({action_id, status, kid_id, level_id})});
    // update UI
    modal.style.display = 'none';
    currentActionForModal = null;
    // reload
    loadKidActions(kid_id);
    loadStars(kid_id);
    if (status === 'passed') showCelebrate('You did it!');
  }

  function showCelebrate(msg){
    const c = document.getElementById('celebrate');
    document.getElementById('celebrate-text').textContent = msg;
    c.style.display = 'block';
    setTimeout(()=> c.style.display = 'none', 3000);
  }
});
