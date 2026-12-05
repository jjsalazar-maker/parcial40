document.getElementById('login-form').addEventListener(
    'submit',
    async e => {
        e.preventDefault(); const form = e.currentTarget,
        msg = document.getElementById('login-message'),
        btn = form.querySelector('button');
        msg.textContent = '';
        btn.disabled = true;
        btn.textContent = 'Ingresando…';
        try { 
            const data = await Api.login(form.usuario.value.trim(), form.contrasena.value);
            Session.save(data);
            location.href = 'app.html' 
        } catch (error) {
            msg.textContent = error.message 
        } finally {
            btn.disabled = false;
            btn.textContent = 'Ingresar' 
        } 
    }
);
if (Session.token) location.replace('app.html');
