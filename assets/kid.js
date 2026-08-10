document.addEventListener('DOMContentLoaded', ()=>{
  const loginArea = document.getElementById('login-area');
  const dashboard = document.getElementById('kid-dashboard');
  const nameEl = document.getElementById('kid-name');
  const tokenInput = document.getElementById('token-input');
  const tokenBtn = document.getElementById('token-login');

  async function api(path, opts={}){
    const headers = Object.assign({'Content-Type':'application/json'}, (opts.headers||{}));
    if (window.csrfToken) headers['X-CSRF-Token'] = window.csrfToken;
    const res = await fetch('/consequences/api.php/api/'+path, Object.assign({}, opts, {headers}));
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
    modal.classList.add('show');
    modal.style.display = 'flex';
  }

  modalCancel.addEventListener('click', ()=>{ modal.style.display = 'none'; currentActionForModal = null; });

  async function markAction(action_id, status, level_id = null){
    const kid_id = localStorage.getItem('kid_id');
    await api('mark', {method:'POST', body:JSON.stringify({action_id, status, kid_id, level_id})});
    // update UI
    modal.classList.remove('show');
    setTimeout(()=> modal.style.display = 'none', 280);
    currentActionForModal = null;
    // reload
    loadKidActions(kid_id);
    loadStars(kid_id);
    if (status === 'passed') {
      playJingle();
      spawnConfetti(26);
      showCelebrate('You did it!');
      pulseStars();
    }
  }

  function showCelebrate(msg){
    const c = document.getElementById('celebrate');
    document.getElementById('celebrate-text').textContent = msg;
    c.style.display = 'block';
    setTimeout(()=> c.style.display = 'none', 3000);
  }

  // visual helpers
  function spawnConfetti(n){
    const colors = ['#FF6B6B','#FFD93D','#6BCB77','#4D96FF','#9B8CFF'];
    for(let i=0;i<n;i++){
      const el = document.createElement('div');
      el.className = 'confetti-piece';
      el.style.left = Math.random()*100 + 'vw';
      el.style.background = colors[Math.floor(Math.random()*colors.length)];
      el.style.width = (8+Math.random()*12)+'px';
      el.style.height = (10+Math.random()*18)+'px';
      el.style.transform = 'rotate('+ (Math.random()*360)+'deg)';
      document.body.appendChild(el);
      setTimeout(()=> el.remove(), 2200);
    }
  }

  function playJingle(){
    try{
      const ctx = new (window.AudioContext || window.webkitAudioContext)();
      const o = ctx.createOscillator();
      const g = ctx.createGain();
      o.type = 'sine';
      o.frequency.value = 880;
      o.connect(g); g.connect(ctx.destination);
      g.gain.value = 0.0001;
      const now = ctx.currentTime;
      g.gain.linearRampToValueAtTime(0.12, now + 0.02);
      o.frequency.setValueAtTime(660, now + 0);
      o.frequency.exponentialRampToValueAtTime(1320, now + 0.18);
      g.gain.exponentialRampToValueAtTime(0.0001, now + 0.6);
      o.start(now); o.stop(now + 0.65);
    }catch(e){/*audio not available*/}
  }

  function pulseStars(){
    const el = document.getElementById('star-count');
    el.classList.add('star-pulse');
    setTimeout(()=> el.classList.remove('star-pulse'), 900);
  }
});
