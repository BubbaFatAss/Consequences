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
});
