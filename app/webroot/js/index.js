const input = document.getElementById('barcodeInput');
const tbody = document.getElementById('productBody');
const grandTotalEl = document.getElementById('grandTotal');
const suggestionsList = document.getElementById('suggestionsList');

let totalVenta = 0;
let typingTimer; // Para no saturar el servidor en cada tecla

// Mantenemos el foco (con cuidado de no bloquear las sugerencias)
document.addEventListener('click', (e) => {
    // Solo forzamos el foco si no están haciendo clic en una sugerencia o botón
    if (!e.target.closest('#suggestionsList') && !e.target.closest('.btn')) {
        input.focus();
    }
});

// --- LÓGICA DE AUTOCOMPLETADO ---
input.addEventListener('input', function() {
    clearTimeout(typingTimer);
    const query = this.value.trim();

    if (query.length < 3) {
        suggestionsList.classList.add('d-none');
        return;
    }

    typingTimer = setTimeout(() => {
        fetch(`products/buscarSugerencias?q=${encodeURIComponent(query)}`)
        .then(res => res.json())
        .then(data => {
            suggestionsList.innerHTML = '';
            if (data.length > 0) {
                data.forEach(prod => {
                    // 1. Usamos nuestra función limpiadora para obtener el string: 
                    // "carcasa silicon samsung a57"
                    const textoVisible = formatearNombreArticulo(prod);

                    const div = document.createElement('button');
                    div.className = 'list-group-item list-group-item-action py-2';
                    
                    // 2. IMPORTANTE: Aquí le estamos diciendo que muestre el textoVisible
                    // y no el código de barras.
                    div.innerHTML = `<span class="fw-bold">${textoVisible}</span>`;
                    
                    div.onmousedown = function(e) {
                        e.preventDefault();
                        input.value = '';
                        suggestionsList.classList.add('d-none');
                        // Al hacer clic, enviamos el código de barras al buscador principal
                        buscarEnBaseDeDatos(prod.barcode); 
                    };
                    suggestionsList.appendChild(div);
                });
                suggestionsList.classList.remove('d-none');
            } else {
                suggestionsList.classList.add('d-none');
            }
        });
    }, 300);
});

// Ocultar sugerencias si se presiona Escape
input.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        suggestionsList.classList.add('d-none');
    }
    if (e.key === 'Enter') {
        e.preventDefault();
        const code = this.value.trim();
        
        // Cuando das Enter, forzamos a buscar ÚNICAMENTE por código exacto
        // Esto ignora nombres y textos, es 100% preciso para el lector
        fetch('products/buscarProducto', {
            method: 'POST',
            body: new URLSearchParams({ 'barcode': code }) 
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                agregarFila(data.producto);
                this.value = '';
                suggestionsList.classList.add('d-none');
            } else {
                alert("Producto no encontrado con ese código exacto.");
            }
        });
    }
});

// --- LÓGICA DE BÚSQUEDA Y AGREGADO ---
function buscarEnBaseDeDatos(code) {
    const formData = new FormData();
    formData.append('barcode', code);

    fetch('products/buscarProducto', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            agregarFila(data.producto);
        } else {
            alert(data.message);
        }
    });
}

// ==========================================
// 2. AGREGAR FILA SEGURO CONTRA 'NaN'
// ==========================================
function agregarFila(producto) {
    const nombreArticulo = formatearNombreArticulo(producto);
    const precio = parseFloat(producto.sale_price) || 0; 
    const precioFormateado = "$ " + precio.toLocaleString('es-CO');
    
    const tbody = document.getElementById('productBody');
    const filaExistente = document.querySelector(`tr[data-barcode="${producto.barcode}"]`);
    
    if (filaExistente) {
        // Si existe, sumamos 1
        let inputCant = filaExistente.querySelector('.input-cant');
        inputCant.value = parseInt(inputCant.value) + 1;
    } else {
        const row = document.createElement('tr');
        row.setAttribute('data-barcode', producto.barcode);
        
        // CAMBIO: Quitamos el 'readonly' y agregamos el evento onchange="actualizarTotal()"
        row.innerHTML = `
            <td class="align-middle">
                <span class="fw-bold text-dark text-uppercase">${nombreArticulo}</span>
                <input type="hidden" class="prod-id" value="${producto.id}">
            </td>
            
            <td class="text-center align-middle" style="width: 100px;">
                <input type="number" class="form-control form-control-sm text-center input-cant fw-bold" 
                       value="1" min="1" onchange="actualizarTotal()" onkeyup="actualizarTotal()">
            </td>
            
            <td class="text-end align-middle price-cell" data-price="${precio}">
                ${precioFormateado}
            </td>
            
            <td class="text-center align-middle">
                <button class="btn btn-outline-danger btn-sm" onclick="borrarFila(this)">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        `;
        tbody.appendChild(row);
    }

    // Ejecutamos el recálculo total automático
    actualizarTotal();
    
    const container = tbody.closest('.table-wrapper') || tbody.parentElement.parentElement;
    if (container) container.scrollTop = container.scrollHeight;
}

function borrarFila(btn) {
    // Eliminamos la fila y mandamos a recalcular
    btn.closest('tr').remove();
    actualizarTotal();
}

// NUEVA FUNCIÓN DE CÁLCULO ROBUSTO
function actualizarTotal() {
    let granTotal = 0;
    
    // Seleccionamos todas las filas que estén actualmente en el carrito
    const filas = document.querySelectorAll('#productBody tr');
    
    filas.forEach(fila => {
        // Extraemos la cantidad escrita (si borran el número, asumimos 0)
        const cantidad = parseInt(fila.querySelector('.input-cant').value) || 0;
        // Extraemos el precio del atributo data-price
        const precioUnitario = parseFloat(fila.querySelector('.price-cell').getAttribute('data-price')) || 0;
        
        granTotal += (cantidad * precioUnitario);
    });

    // Actualizamos la interfaz
    const grandTotalEl = document.getElementById('grandTotal');
    if (grandTotalEl) {
        grandTotalEl.innerText = "$ " + granTotal.toLocaleString('es-CO', { minimumFractionDigits: 0 });
    }
}

// ==========================================
// 1. FORMATEADOR BLINDADO
// ==========================================
function formatearNombreArticulo(prod) {
    // Tomamos los valores o cadenas vacías si no existen
    let cat   = prod.category_name || '';
    let sub   = prod.subcategory_name || '';
    let brand = prod.brand_name || '';
    let model = prod.model_name || '';
    let name  = prod.name || '';
    
    let texto = `${cat} ${sub} ${brand} ${model} ${name}`;
    
    if (prod.gender && prod.gender.toUpperCase() !== 'N/A' && prod.gender.trim() !== '') {
        texto += ` ${prod.gender}`;
    }
    
    // Filtramos palabras indeseadas INCLUYENDO 'undefined' y 'null'
    texto = texto.replace(/(n\/a|sin categor[íi]a|sin subcategor[íi]a|sin marca|sin modelo|undefined|null)/gi, '');
    
    return texto.toLowerCase().replace(/\s+/g, ' ').trim();
}

function guardarVenta() {
    const filas = document.querySelectorAll('#productBody tr');
    if (filas.length === 0) return alert("El carrito está vacío");

    let detalles = [];
    filas.forEach(fila => {
        detalles.push({
            product_id: fila.querySelector('.prod-id').value,
            quantity: fila.querySelector('.input-cant').value,
            price: fila.querySelector('.price-cell').getAttribute('data-price')
        });
    });

    fetch('sales/guardar', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ detalles: detalles })
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            alert("Venta guardada con ID: " + data.sale_id);
            location.reload(); // Limpiamos todo
        } else {
            alert("Error: " + data.message);
        }
    });
}