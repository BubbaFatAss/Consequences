async function api(path, opts={}){
  const headers = Object.assign({'Content-Type':'application/json'}, (opts.headers||{}));
  if (window.csrfToken) headers['X-CSRF-Token'] = window.csrfToken;
  const res = await fetch('/consequences/api.php/api/'+path, Object.assign({}, opts, {headers}));
  return res.json();
}

document.addEventListener('DOMContentLoaded', ()=>{
  const registerForm = document.getElementById('register-form');
  if (registerForm) registerForm.addEventListener('submit', async e=>{
    e.preventDefault();
    const fd = new FormData(registerForm);
    const obj = {name: fd.get('name'), email: fd.get('email'), password: fd.get('password')};
    const r = await api('auth/register',{method:'POST', body:JSON.stringify(obj)});
    document.getElementById('register-result').innerText = r.error ? ('Error: '+r.error) : 'Registered';
  });

  const resetRequestForm = document.getElementById('reset-request-form');
  if (resetRequestForm) resetRequestForm.addEventListener('submit', async e=>{
    e.preventDefault();
    const fd = new FormData(resetRequestForm);
    const obj = {email: fd.get('email')};
    const r = await api('auth/request_reset',{method:'POST', body:JSON.stringify(obj)});
    const el = document.getElementById('reset-request-result');
    if (r.reset_url) el.innerHTML = 'Reset URL (for testing): <a href="'+r.reset_url+'">Open reset</a>';
    else el.innerText = 'If that email exists you will receive a reset link.';
  });

  const resetForm = document.getElementById('reset-form');
  if (resetForm) resetForm.addEventListener('submit', async e=>{
    e.preventDefault();
    const fd = new FormData(resetForm);
    const obj = {token: fd.get('token'), password: fd.get('password')};
    const r = await api('auth/reset',{method:'POST', body:JSON.stringify(obj)});
    document.getElementById('reset-result').innerText = r.error ? ('Error: '+r.error) : 'Password updated';
  });
  // fetch whoami to populate CSRF token for protected requests
  api('auth/whoami').then(who=>{ if (who && who.csrf_token) window.csrfToken = who.csrf_token; }).catch(()=>{});
});
