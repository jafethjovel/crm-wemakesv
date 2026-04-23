// CRM We Make Marketing - Main JS

// Confirm delete
document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', e => {
        if (!confirm(el.dataset.confirm || '¿Estás seguro?')) e.preventDefault();
    });
});

// Auto-dismiss alerts
setTimeout(() => {
    document.querySelectorAll('.alert').forEach(a => {
        a.style.transition = 'opacity .5s';
        a.style.opacity = '0';
        setTimeout(() => a.remove(), 500);
    });
}, 4000);

// Move topbar actions
const tbActions = document.getElementById('page-actions');
const tbTarget  = document.getElementById('topbar-actions');
if (tbActions && tbTarget) tbTarget.appendChild(tbActions);

// Items table calculator
function calcItems() {
    let subtotal = 0, iva = 0;
    document.querySelectorAll('.item-row').forEach(row => {
        const qty   = parseFloat(row.querySelector('.qty')?.value) || 0;
        const price = parseFloat(row.querySelector('.price')?.value) || 0;
        const hasIva = row.querySelector('.aplica-iva')?.checked;
        const base  = qty * price;
        const ivaAmt = hasIva ? base * 0.13 : 0;
        const sub = row.querySelector('.subtotal');
        if (sub) sub.textContent = '$' + (base + ivaAmt).toFixed(2);
        subtotal += base;
        iva      += ivaAmt;
    });
    const desc = parseFloat(document.getElementById('descuento')?.value) || 0;
    const total = subtotal + iva - desc;
    const el = s => document.getElementById(s);
    if (el('t-subtotal')) el('t-subtotal').textContent = '$' + subtotal.toFixed(2);
    if (el('t-iva'))      el('t-iva').textContent      = '$' + iva.toFixed(2);
    if (el('t-total'))    el('t-total').textContent    = '$' + total.toFixed(2);
}

function addItemRow() {
    const body = document.getElementById('items-body');
    const first = body.querySelector('.item-row');
    if (!first) return;
    const row = first.cloneNode(true);
    row.querySelectorAll('input:not([type=hidden]):not([type=checkbox])').forEach(i => {
        if (i.classList.contains('qty')) i.value = '1';
        else if (i.classList.contains('price')) i.value = '0';
        else i.value = '';
    });
    row.querySelectorAll('select').forEach(s => s.value = '');
    row.querySelector('.prod-id') && (row.querySelector('.prod-id').value = '');
    row.querySelector('.subtotal') && (row.querySelector('.subtotal').textContent = '$0.00');
    attachRowEvents(row);
    body.appendChild(row);
}

function removeItemRow(btn) {
    const rows = document.querySelectorAll('.item-row');
    if (rows.length > 1) { btn.closest('.item-row').remove(); calcItems(); }
}

function attachRowEvents(row) {
    row.querySelectorAll('.qty,.price,.aplica-iva').forEach(el => el.addEventListener('input', calcItems));
    const sel = row.querySelector('.prod-select');
    if (sel) {
        sel.addEventListener('change', function() {
            const opt = this.options[this.selectedIndex];
            if (opt.value) {
                row.querySelector('.desc-input') && (row.querySelector('.desc-input').value = opt.dataset.nombre || '');
                row.querySelector('.price') && (row.querySelector('.price').value = opt.dataset.precio || '0');
                row.querySelector('.costo-input') && (row.querySelector('.costo-input').value = opt.dataset.costo || '0');
                row.querySelector('.prod-id') && (row.querySelector('.prod-id').value = opt.value);
                if (row.querySelector('.aplica-iva')) row.querySelector('.aplica-iva').checked = opt.dataset.iva === '1';
                calcItems();
            }
        });
    }
}

document.querySelectorAll('.item-row').forEach(attachRowEvents);
document.getElementById('descuento')?.addEventListener('input', calcItems);
calcItems();
