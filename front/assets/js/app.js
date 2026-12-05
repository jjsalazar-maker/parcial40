const $ = s => document.querySelector(s);
const view = $('#view-container');
let currentView = 'resumen';
let editId = null;
const config = {
    conductores: { title: 'Conductores', service: 'conductores', path: '/conductores', fields: [['nombres', 'Nombres', 'text'], ['apellidos', 'Apellidos', 'text'], ['documento', 'Documento', 'text'], ['telefono', 'Teléfono', 'text'], ['correo', 'Correo', 'email'], ['numero_licencia', 'Número de licencia', 'text'], ['categoria_licencia', 'Categoría de licencia', 'text'], ['fecha_vencimiento_licencia', 'Vencimiento de licencia', 'date']], columns: [['id', 'ID'], ['nombres', 'Nombres'], ['apellidos', 'Apellidos'], ['documento', 'Documento'], ['numero_licencia', 'Licencia'], ['estado', 'Estado']] },
    vehiculos: { title: 'Vehículos', service: 'vehiculos', path: '/vehiculos', fields: [['placa', 'Placa', 'text'], ['tipo_vehiculo', 'Tipo de vehículo', 'text'], ['capacidad_carga', 'Capacidad de carga', 'number'], ['modelo', 'Modelo', 'text'], ['marca', 'Marca', 'text']], columns: [['id', 'ID'], ['placa', 'Placa'], ['tipo_vehiculo', 'Tipo'], ['capacidad_carga', 'Capacidad'], ['marca', 'Marca'], ['estado', 'Estado']] },
    rutas: { title: 'Rutas', service: 'rutas', path: '/rutas', fields: [['ciudad_origen', 'Ciudad de origen', 'text'], ['ciudad_destino', 'Ciudad de destino', 'text'], ['distancia', 'Distancia (km)', 'number'], ['tiempo_estimado', 'Tiempo estimado (ej. 8 horas)', 'text'], ['observaciones', 'Observaciones', 'textarea']], columns: [['id', 'ID'], ['ciudad_origen', 'Origen'], ['ciudad_destino', 'Destino'], ['distancia', 'Distancia (km)'], ['tiempo_estimado', 'Tiempo estimado']] },
    programaciones: { title: 'Programaciones', service: 'rutas', path: '/programaciones', fields: [['conductor_id', 'ID del conductor', 'number'], ['vehiculo_id', 'ID del vehículo', 'number'], ['ruta_id', 'ID de la ruta', 'number'], ['fecha_salida', 'Fecha de salida', 'date'], ['hora_salida', 'Hora de salida', 'time'], ['fecha_estimada_llegada', 'Fecha estimada de llegada', 'date'], ['observaciones', 'Observaciones', 'textarea']], columns: [['id', 'ID'], ['conductor_id', 'Conductor'], ['vehiculo_id', 'Vehículo'], ['ruta_id', 'Ruta'], ['fecha_salida', 'Salida'], ['hora_salida', 'Hora'], ['estado', 'Estado']] }
};
function alertMsg(message, type = 'ok') {
    const el = $('#alert-area');
    el.innerHTML = `<div class="alert ${type}">${esc(message)}</div>`;
    setTimeout(() => { el.innerHTML = '' }, 5000) 
}
function statusTag(v) {
    let cls = ['disponible', 'programado', 'finalizado'].includes(v) ? 'green' : ['retrasado', 'mantenimiento'].includes(v) ? 'orange' : '';
    return `<span class="tag ${cls}">${esc(v || '—')}</span>`
}
function setNav(name) {
    currentView = name; 
    document.querySelectorAll('.nav-link').forEach(b => b.classList.toggle('active', b.dataset.view === name));
    $('#page-title').textContent = name === 'resumen' ? 'Resumen' : name === 'viajes' ? 'Seguimiento de viajes' : config[name]?.title || name; 
}
async function loadView(name) {
    setNav(name);
    try { if (name === 'resumen') return await renderSummary();
    if (name === 'viajes') return await renderTrips();
    return await renderCrud(name) } catch (e) {
        view.innerHTML = 
        `<div class="panel">
            <p class="message">${esc(e.message)}</p>
            <button class="secondary" id="retry">Reintentar</button>
        </div>`; $('#retry').onclick = () => loadView(name) } 
}

async function renderSummary() {
    const [c, v, r, p, s] = await Promise.all([Api.get('conductores', '/conductores'),
        Api.get('vehiculos', '/vehiculos'), 
        Api.get('rutas', '/rutas'), 
        Api.get('rutas', '/programaciones'), 
        Api.get('viajes', '/seguimientos')]);
        view.innerHTML = 
            `<div class="stats">
                <article class="stat">
                    <span>Conductores</span>
                    <strong>${c.length}</strong>
                </article>

                <article class="stat">
                    <span>Vehículos</span>
                    <strong>${v.length}</strong>
                </article>
                
                <article class="stat">
                    <span>Rutas registradas</span>
                    <strong>${r.length}</strong>
                </article>

                <article class="stat">
                    <span>Programaciones</span>
                    <strong>${p.length}</strong>
                </article>
            </div>
            
            <section class="panel">
                <div class="panel-head">
                    <h2>Accesos rápidos</h2>
                </div>
                <div class="quick-actions">
                    <button class="primary" data-go="programaciones">Programar viaje</button>
                    <button class="secondary" data-go="conductores">Ver conductores</button>
                    <button class="secondary" data-go="vehiculos">Ver vehículos</button>
                    <button class="secondary" data-go="viajes">Seguimiento de viajes</button>
                </div>
            </section>
            
            <section class="panel">
                <div class="panel-head">
                    <h2>Actividad reciente</h2>
                    <span class="tag">${s.length} seguimientos</span>
                </div><p class="muted">Los servicios respondieron correctamente. Utiliza el menú para administrar los registros.</p>
            </section>`;
        view.querySelectorAll('[data-go]').forEach(b => b.onclick = () => loadView(b.dataset.go)) 
}

async function renderCrud(name) {
    const c = config[name], rows = await Api.get(c.service, c.path);
    view.innerHTML = 
    `<section class="panel">
        <div class="panel-head">
            <h2>${c.title} registrados</h2>
            <div class="toolbar">
                <input id="table-search" class="search" placeholder="Buscar…">
                <button class="primary" id="add-record">+ Nuevo registro</button>
            </div>
        </div>
            
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>${c.columns.map(x => `<th>${x[1]}</th>`).join('')}
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>${rows.map(row => `<tr>${c.columns.map(([key]) => `<td>${key === 'estado' ? statusTag(row[key]) : esc(row[key])}</td>`).join('')}<td>
                    <div class="table-actions">
                        <button class="secondary" data-edit="${row.id}">Editar</button>
                        <button class="danger" data-delete="${row.id}">Eliminar</button>
                    </div>

                    </td>
                        </tr>`).join('') || `<tr>
                    <td colspan="${c.columns.length + 1}" class="empty">No hay registros todavía.
                    </td>
                    </tr>`}</tbody></table></div></section>`; 
                    $('#add-record').onclick = () => openForm(name); 
                    view.querySelectorAll('[data-edit]').forEach(b => b.onclick = () => openForm(name, rows.find(x => String(x.id) === b.dataset.edit))); 
                    view.querySelectorAll('[data-delete]').forEach(b => b.onclick = () => deleteRecord(name, b.dataset.delete)); 
                    $('#table-search').oninput = e => { const q = e.target.value.toLowerCase(); 
                    view.querySelectorAll('tbody tr').forEach(tr => tr.hidden = !tr.textContent.toLowerCase().includes(q)) 
                } 
}

function fieldHtml([key, label, type], value = '') {
    if (type === 'textarea') return 
        `<div class="field full">
            <label>${label}</label>
            <textarea name="${key}">${esc(value)}</textarea>
        </div>`; 
        return `<div class="field">
                    <label>${label}</label>
                    <input name="${key}" type="${type}" value="${esc(value)}" ${['number'].includes(type) ? 'step="any"' : ''} required>
                </div>` 
}

function openForm(name, row = null) {
    const c = config[name]; editId = row?.id ?? null; 
    $('#dialog-title').textContent = (row ? 'Editar ' : 'Registrar ') + c.title.toLowerCase().replace(/s$/, ''); 
    $('#form-fields').innerHTML = c.fields.map(f => fieldHtml(f, row?.[f[0]] ?? '')).join('') + (name === 'conductores' ? 
        `<div class="field">
            <label>Estado</label>
            <select name="estado">
                <option value="disponible">Disponible</option>
                <option value="en_ruta">En ruta</option>
                <option value="inactivo">Inactivo</option>
            </select>
        </div>` : name === 'vehiculos' ?

        `<div class="field">
            <label>Estado</label>
            <select name="estado">
                <option value="disponible">Disponible</option>
                <option value="en_ruta">En ruta</option>
                <option value="mantenimiento">Mantenimiento</option>
                <option value="inactivo">Inactivo</option>
            </select></div>` : ''); if (row?.estado) { const sel = $('#form-fields select[name="estado"]'); 
        if (sel) sel.value = row.estado } $('#form-error').textContent = ''; 
        $('#form-dialog').showModal(); 
}

$('#entity-form').addEventListener('submit', async e => { e.preventDefault(); 
const name = currentView, c = config[name], data = Object.fromEntries(new FormData(e.currentTarget).entries()); 
for (const f of c.fields) {
    if (f[2] === 'number' && data[f[0]] !== '') data[f[0]] = Number(data[f[0]]) 
    } 
try { 
    await (editId ? Api.put(c.service, `${c.path}/${editId}`, data) : Api.post(c.service, c.path, data)); 
    $('#form-dialog').close(); 
    alertMsg('Registro guardado correctamente.'); 
    await loadView(name) 
} catch (err) {
    $('#form-error').textContent = err.message 
}});

async function deleteRecord(name, id) {
    if (!confirm('¿Seguro que deseas eliminar este registro?')) return; 
    const c = config[name]; 
    try { 
        await Api.delete(c.service, `${c.path}/${id}`); 
        alertMsg('Registro eliminado.'); 
        loadView(name)
     
    } catch (e) { 
        alertMsg(e.message, 'error') 
    } 
}

async function renderTrips() {
    const [rows, programaciones] = await Promise.all([Api.get('viajes', '/seguimientos'), Api.get('rutas', '/programaciones')]); 
    view.innerHTML = 
    `<section class="panel">
        <div class="panel-head">
            <h2>Operaciones de viaje</h2>
            <button class="secondary" id="refresh-trips">Actualizar</button>
        </div>
        <div class="notice">
            Selecciona una programación para consultar su historial o registrar una operación. Las acciones modifican estados reales en las bases de datos.
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID programación</th>
                        <th>Conductor</th>
                        <th>Vehículo</th>
                        <th>Ruta</th>
                        <th>Salida</th>
                        <th>Estado</th>
                        <th>Operaciones</th>
                    </tr>
                </thead>
                <tbody>${programaciones.map(p => 
                    `<tr>
                        <td>${p.id}</td>
                        <td>${esc(p.conductor_id)}</td>
                        <td>${esc(p.vehiculo_id)}</td>
                        <td>${esc(p.ruta_id)}</td>
                        <td>${esc(p.fecha_salida)} ${esc(p.hora_salida)}</td>
                        <td>${statusTag(p.estado)}</td>
                        <td>
                            <div class="journey-actions">
                                <button class="secondary" data-history="${p.id}">Historial</button>${p.estado === 'programado' ?
                                `<button class="primary" data-start="${p.id}">Iniciar</button>` : ''}${['en_transito', 'retrasado'].includes(p.estado) ? `<button class="secondary" data-novelty="${p.id}">Novedad</button>
                                <button class="primary" data-finish="${p.id}">Finalizar</button>` : ''}
                            </div>
                        </td>
                    </tr>`).join('') || 
                    '<tr><td colspan="7" class="empty">No hay programaciones.</td></tr>'}
                </tbody>
            </table>
        </div>
    </section>
    <section class="panel">
        <div class="panel-head">
            <h2>Últimos registros de seguimiento</h2>
            <span class="tag">${rows.length} registros</span>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Programación</th>
                        <th>Fecha</th><th>Hora</th>
                        <th>Estado</th><th>Novedad</th>
                        </tr>
                </thead>
                <tbody>${rows.slice(-8).reverse().map(x => 
                    `<tr>
                        <td>${x.id}</td>
                        <td>${x.programacion_viaje_id}</td>
                        <td>${esc(x.fecha)}</td>
                        <td>${esc(x.hora)}</td>
                        <td>${statusTag(x.estado)}</td>
                        <td>${esc(x.novedad)}</td>
                    </tr>`).join('')}
                </tbody>
            </table>
        </div>
    </section>`;
    $('#refresh-trips').onclick = () => loadView('viajes'); 
    view.querySelectorAll('[data-history]').forEach(b => b.onclick = () => tripAction('history', b.dataset.history)); 
    view.querySelectorAll('[data-start]').forEach(b => b.onclick = () => tripAction('start', b.dataset.start)); 
    view.querySelectorAll('[data-finish]').forEach(b => b.onclick = () => tripAction('finish', b.dataset.finish)); 
    view.querySelectorAll('[data-novelty]').forEach(b => b.onclick = () => tripAction('novelty', b.dataset.novelty)) 
}

async function tripAction(action, id) {
    try { 
        if (action === 'history') { 
            const d = await Api.get('viajes', `/viajes/${id}/seguimiento`); 
            alert(JSON.stringify(d, null, 2)); 
            return } let payload = {}; 
            if (action === 'novelty') { 
                const novedad = prompt('Describe la novedad:'); 
                if (!novedad) return; 
                payload = { tipo_novedad: 'observacion', novedad } 
            } 
            if (action === 'start') { 
                const novedad = prompt('Observación inicial (opcional):') || ''; 
                if (novedad) payload.novedad = novedad 
            } 
            if (action === 'finish') { 
                const novedad = prompt('Observación de finalización (opcional):') || ''; 
                if (novedad) payload.novedad = novedad 
            } await (action === 'start' ? Api.post('viajes', `/viajes/${id}/iniciar`, payload) : action === 'finish' ? Api.post('viajes', `/viajes/${id}/finalizar`, payload) : Api.post('viajes', `/viajes/${id}/novedades`, payload)); 
            alertMsg('Operación de viaje registrada correctamente.'); 
            loadView('viajes') } catch (e) { alertMsg(e.message, 'error') } 
}
document.querySelectorAll('.nav-link').forEach(b => b.addEventListener('click', () => loadView(b.dataset.view))); 
$('#close-dialog').onclick = $('#cancel-dialog').onclick = () => $('#form-dialog').close(); 
$('#logout-button').onclick = async () => { try { await Api.logout() } catch (e) { } Session.clear(); location.href = 'index.html' };
(async () => {
    if (!Session.token) { 
        location.replace('index.html'); 
        return 
    } try { 
        const d = await Api.validarSesion(); 
        $('#user-name').textContent = d.usuario?.nombre || d.usuario?.usuario || 'Usuario'; 
        await loadView('resumen') 
    } catch (e) { Session.clear(); 
        location.replace('index.html') 
    } })();
