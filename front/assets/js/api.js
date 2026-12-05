const SERVICES = { auth: '/parcial40/back/ms-auth/public', 
    conductores: '/parcial40/back/ms-conductores/public', 
    vehiculos: '/parcial40/back/ms-vehiculos/public', 
    rutas: '/parcial40/back/ms-rutas/public', 
    viajes: '/parcial40/back/ms-viajes/public' 
};

const Session = { 
    get token() { 
        return localStorage.getItem('logitrans_token') || '' 
    },

    get user() { 
        try {
            return JSON.parse(localStorage.getItem('logitrans_user') || '{}') 
        } catch { 
            return {} } 
    }, 
    
    save(data) { 
        localStorage.setItem('logitrans_token', data.token);
        localStorage.setItem('logitrans_user', JSON.stringify(data.usuario || {})) 
    }, 
    
    clear() { 
        localStorage.removeItem('logitrans_token'); 
        localStorage.removeItem('logitrans_user') 
    } 
};

async function apiRequest(service, path, {method = 'GET', body = null, auth = true } = {}) { 
    const headers = { 'Accept': 'application/json' };
    if (body !== null) headers['Content-Type'] = 'application/json';
    if (auth && Session.token) headers.Authorization = `Bearer ${Session.token}`;
    let response;

    try { 
        response = await fetch(`${SERVICES[service]}${path}`, { method, headers, ...(body !== null ? { body: JSON.stringify(body) } : {}) }) 
    } catch (e) { 
        throw new Error('No se pudo conectar con Apache. Comprueba que XAMPP esté activo.') 
    };
    const raw = await response.text();
    let data = null;

    try { 
        data = raw ? JSON.parse(raw) : null 
    } catch { } 
    
    if (!response.ok) {
        if (response.status === 401 && auth) { 
            Session.clear(); 
            if (!location.pathname.endsWith('/index.html')) location.href = 'index.html' 
        } throw new Error(data?.error || `Error HTTP ${response.status}`) 
    } return data 
}
const Api = { 
    login: (usuario, contrasena) => apiRequest('auth', '/login', { method: 'POST', body: { usuario, contrasena }, auth: false }),
    logout: () => apiRequest('auth', '/logout', { method: 'POST' }), 
    validarSesion: () => apiRequest('auth', '/validar-sesion'), 
    get: (s, p) => apiRequest(s, p), 
    post: (s, p, b) => apiRequest(s, p, { method: 'POST', body: b }), 
    put: (s, p, b) => apiRequest(s, p, { method: 'PUT', body: b }), 
    patch: (s, p, b) => apiRequest(s, p, { method: 'PATCH', body: b }), 
    delete: (s, p) => apiRequest(s, p, { method: 'DELETE' }) 
};

function esc(v) {
    return String(v ?? '').replace(/[&<>"']/g,
    c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c])) 
}
