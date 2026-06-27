/* ============================================================
   TMS - app.js  —  JavaScript global del sistema v5
   ============================================================ */

// ─── SIDEBAR MÓVIL ───────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const btnHamb = document.getElementById('btnHamburger');
    if (btnHamb) {
        btnHamb.addEventListener('click', () => {
            sidebar.classList.toggle('open');
            overlay.classList.toggle('open');
        });
    }
    if (overlay) {
        overlay.addEventListener('click', () => {
            sidebar.classList.remove('open');
            overlay.classList.remove('open');
        });
    }
    // Marcar enlace activo — compara data-module exacto del body
    const activeModule = document.body.dataset.module || '';
    document.querySelectorAll('.nav-link[data-module]').forEach(link => {
        link.classList.toggle('active', link.dataset.module === activeModule);
    });
});

// ─── TEMA (Theme Settings) ────────────────────────────────────
const TMS_TEMA_KEY = 'tms_theme';
const TMS_TEMAS_VALIDOS = ['default', 'dark', 'green', 'orange', 'neptune'];

// Aplica un tema y lo recuerda en localStorage (sin recargar la página)
function aplicarTema(tema) {
    if (!TMS_TEMAS_VALIDOS.includes(tema)) tema = 'default';
    if (tema === 'default') {
        document.documentElement.removeAttribute('data-theme');
    } else {
        document.documentElement.setAttribute('data-theme', tema);
    }
    try { localStorage.setItem(TMS_TEMA_KEY, tema); } catch (e) {}
}

// Lee el tema guardado (o 'default' si no hay nada válido guardado)
function obtenerTema() {
    try {
        const t = localStorage.getItem(TMS_TEMA_KEY);
        return TMS_TEMAS_VALIDOS.includes(t) ? t : 'default';
    } catch (e) {
        return 'default';
    }
}

// ─── AJAX HELPERS ────────────────────────────────────────────
// GET al api.php del módulo actual
async function apiGet(params = {}) {
    try {
        const qs  = new URLSearchParams(params).toString();
        const res = await fetch('api.php?' + qs);
        if (!res.ok) throw new Error('HTTP ' + res.status);
        return await res.json();
    } catch(e) {
        return { success: false, message: 'Error de conexión.' };
    }
}

// POST al api.php del módulo actual
async function apiPost(params = {}) {
    try {
        const fd = params instanceof FormData ? params : (() => {
            const f = new FormData();
            Object.entries(params).forEach(([k,v]) => f.append(k,v));
            return f;
        })();
        const res = await fetch('api.php', { method: 'POST', body: fd });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        return await res.json();
    } catch(e) {
        return { success: false, message: 'Error de conexión.' };
    }
}

// ─── OPERACIONES CRUD ESTÁNDAR ───────────────────────────────
// Eliminar con confirmación — anima la fila y llama callback
async function eliminarRegistro(id, nombre, onSuccess) {
    if (!confirm(`¿Eliminar "${nombre}"?\n\nPodrás recuperarlo desde "Ver eliminados".`)) return;
    setBtnLoading(true);
    const data = await apiPost({ action: 'delete', id });
    setBtnLoading(false);
    showToast(data.message, data.success ? 'success' : 'danger');
    if (data.success) {
        const fila = document.getElementById('fila-' + id);
        if (fila) {
            fila.style.transition = 'opacity .3s, transform .3s';
            fila.style.opacity    = '0';
            fila.style.transform  = 'translateX(20px)';
            setTimeout(() => { fila.remove(); if (onSuccess) onSuccess(); }, 330);
        } else if (onSuccess) onSuccess();
    }
}

// Restaurar registro eliminado
async function restaurarRegistro(id, nombre, onSuccess) {
    if (!confirm(`¿Restaurar "${nombre}"?`)) return;
    const data = await apiPost({ action: 'restaurar', id });
    showToast(data.message, data.success ? 'success' : 'danger');
    if (data.success && onSuccess) onSuccess();
}

// Cambiar status de cualquier registro
async function cambiarStatus(id, nuevoStatus, onSuccess) {
    const data = await apiPost({ action: 'cambio_status', id, status: nuevoStatus });
    showToast(data.message, data.success ? 'success' : 'danger');
    if (data.success && onSuccess) onSuccess();
}

// ─── TOAST NOTIFICATIONS ─────────────────────────────────────
function showToast(message, type = 'info', duration = 3800) {
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        document.body.appendChild(container);
    }
    const toast  = document.createElement('div');
    const icon   = { success:'✓', danger:'✗', info:'ℹ', warning:'⚠' }[type] || 'ℹ';
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `<span style="font-size:15px;margin-right:8px;">${icon}</span>${escHtml(message)}`;
    container.appendChild(toast);
    setTimeout(() => {
        toast.style.transition = 'opacity .3s, transform .3s';
        toast.style.opacity    = '0';
        toast.style.transform  = 'translateX(100%)';
        setTimeout(() => toast.remove(), 330);
    }, duration);
}

// ─── MODAL ───────────────────────────────────────────────────
function openModal(id) {
    const m = document.getElementById(id);
    if (m) { m.classList.add('open'); m.scrollTop = 0; }
}
function closeModal(id) {
    const m = document.getElementById(id);
    if (m) m.classList.remove('open');
}
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-backdrop')) e.target.classList.remove('open');
});

// ─── CONFIRMACIÓN ELIMINAR GLOBAL ─────────────────────────────
// Para módulos que aún usan el modal global de confirmación
function confirmarEliminar(id, modulo, nombre) {
    const el = document.getElementById('confirm-nombre');
    const btn = document.getElementById('confirm-btn');
    if (el) el.textContent = nombre || 'este registro';
    if (btn) btn.onclick = () => {
        fetch(`/TMS/modulos/${modulo}/delete.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `id=${id}`
        })
        .then(r => r.json())
        .then(data => {
            closeModal('modalConfirm');
            if (data.success) {
                showToast(data.message || 'Eliminado.', 'success');
                const row = document.getElementById(`row-${id}`);
                if (row) { row.style.opacity = '0'; setTimeout(() => row.remove(), 320); }
            } else {
                showToast(data.message || 'Error.', 'danger');
            }
        })
        .catch(() => showToast('Error de conexión.', 'danger'));
    };
    openModal('modalConfirm');
}

// ─── HELPERS DE FORMATO ───────────────────────────────────────
function escHtml(str) {
    if (str == null) return '';
    return String(str)
        .replace(/&/g,'&amp;')
        .replace(/</g,'&lt;')
        .replace(/>/g,'&gt;')
        .replace(/"/g,'&quot;');
}

function fmtFecha(str) {
    if (!str) return '—';
    const d = new Date(str + (str.includes('T') ? '' : 'T00:00:00'));
    return d.toLocaleDateString('es-MX', { day:'2-digit', month:'2-digit', year:'2-digit' });
}

function fmtMoneda(val) {
    return new Intl.NumberFormat('en-US',{style:'currency',currency:'USD'}).format(parseFloat(val)||0);
}

// ─── BADGES DE STATUS COMPARTIDOS ────────────────────────────
const BADGE_STATUS_MOV = {
    asignado:   '<span class="badge badge-asignado">Asignado</span>',
    en_proceso: '<span class="badge badge-proceso">En Proceso</span>',
    finalizado: '<span class="badge badge-finalizado">Finalizado</span>',
    cancelado:  '<span class="badge badge-cancelado">Cancelado</span>',
};
const BADGE_STATUS_FAC = {
    borrador:   '<span class="badge badge-secondary">Borrador</span>',
    asignada:   '<span class="badge badge-info">Asignada</span>',
    en_proceso: '<span class="badge badge-warning">En Proceso</span>',
    pagada:     '<span class="badge badge-success">Pagada</span>',
    cancelada:  '<span class="badge badge-danger">Cancelada</span>',
};
const BADGE_STATUS_UNI = {
    activa:        '<span class="badge badge-success">Activa</span>',
    mantenimiento: '<span class="badge badge-warning">Mantenimiento</span>',
    inactiva:      '<span class="badge badge-danger">Inactiva</span>',
};
const BADGE_TIPO_FAC = {
    individual: '<span class="badge badge-info">Individual</span>',
    grupal:     '<span class="badge badge-warning">Grupal</span>',
    factoraje:  '<span class="badge badge-secondary">Factoraje</span>',
};

// ─── LOADING STATE EN BOTÓN ──────────────────────────────────
function setBtnLoading(on, btnId = 'btn-guardar') {
    const btn = document.getElementById(btnId);
    if (!btn) return;
    btn.disabled    = on;
    btn.dataset.orig = btn.dataset.orig || btn.innerHTML;
    btn.innerHTML   = on ? '…' : btn.dataset.orig;
}

// ─── BÚSQUEDA CON DEBOUNCE ────────────────────────────────────
function crearDebounce(fn, ms = 280) {
    let t; return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), ms); };
}

// ─── PREVIEW IMAGEN ──────────────────────────────────────────
function previewImagen(inputId, imgId) {
    const input = document.getElementById(inputId);
    const img   = document.getElementById(imgId);
    if (!input || !img) return;
    input.addEventListener('change', function () {
        if (this.files && this.files[0]) {
            const reader = new FileReader();
            reader.onload = e => { img.src = e.target.result; img.style.display = 'block'; };
            reader.readAsDataURL(this.files[0]);
        }
    });
}
