const productoModal = document.getElementById('productoModal');
let modalInstance;

// =====================================================================
// A. FUNCIONES INDEPENDIENTES DE CARGA EN CASCADA (EVITAN CONFLICTOS)
// =====================================================================
function loadSubcategories(catId, selectedId = '0') {
    const selectSub = $('#prodSubcategory');
    if (!catId || catId == "0") {
        selectSub.empty().append('<option value="0">Sin Subcategoria</option>').trigger('change.select2');
        return;
    }
    
    fetch('subcategories/getByCat?cat_id=' + catId)
    .then(res => res.json())
    .then(data => {
        selectSub.empty().append('<option value="0">Sin Subcategoria</option>');
        data.forEach(sub => {
            selectSub.append(`<option value="${sub.id}">${sub.name}</option>`);
        });
        
        // CRUCIAL: Un micro-retraso para asegurar que el navegador 
        // renderice los <option> antes de que Select2 intente seleccionarlo.
        setTimeout(() => {
            selectSub.val(selectedId.toString()).trigger('change.select2');
        }, 20);
    }).catch(err => console.error("Error al filtrar subcategorías:", err));
}

function loadModels(brandId, selectedId = '0') {
    const selectModel = $('#prodModel');
    if (!brandId || brandId == "0") {
        selectModel.empty().append('<option value="0">SIN MODELO</option>').trigger('change.select2');
        return;
    }

    fetch('items_references/getByBrand?brand_id=' + brandId)
    .then(res => res.json())
    .then(data => {
        selectModel.empty().append('<option value="0">SIN MODELO</option>');
        data.forEach(mod => {
            selectModel.append(`<option value="${mod.id}">${mod.name}</option>`);
        });
        
        setTimeout(() => {
            selectModel.val(selectedId.toString()).trigger('change.select2');
        }, 20);
    }).catch(err => console.error("Error al filtrar modelos:", err));
}

// =====================================================================
// B. INICIALIZACIÓN Y EVENTOS DEL DOM
// =====================================================================
$(document).ready(function() {
    // 1. BLOQUEO NATIVO: Evitar envíos accidentales con la tecla Enter
    $('#formProducto').on('keydown', function(e) {
        if (e.key === 'Enter') e.preventDefault();
    });

    // 2. INICIALIZAR SELECT2 Y EVENTOS DE INTERACCIÓN HUMANA
    if (typeof $.fn.select2 !== 'undefined') {
        $('.select2-search').select2({
            dropdownParent: $('#productoModal'),
            width: '100%',
            allowClear: true
        });

        // ATENCIÓN: #prodCategory NO tiene la clase select2-search en tu HTML. 
        // Es un select nativo, por lo que usamos el evento 'change' estándar.
        $('#prodCategory').on('change', function() { 
            loadSubcategories($(this).val(), '0');
        });
        
        // #prodBrand SÍ es Select2, usamos su evento nativo para evitar cruces
        $('#prodBrand').on('select2:select', function() { 
            loadModels($(this).val(), '0');
        });

        $('#prodBrand').on('select2:clear', function() { 
            loadModels('0', '0'); 
        });

        // Enlazar los saltos automatizados
        $('#prodSubcategory').on('select2:select', function() { $('#prodBrand').select2('open'); });
        $('#prodModel').on('select2:select', function() { document.getElementById('prodGender').focus(); });
    }

    // 3. MÁSCARA EN TIEMPO REAL PARA MONEDA ($ 35.000)
    const inputsMoneda = ['prodPurchase', 'prodSale'];
    inputsMoneda.forEach(id => {
        const input = document.getElementById(id);
        if (input) {
            input.addEventListener('input', function() {
                let valorPuro = this.value.replace(/\D/g, '');
                this.value = valorPuro !== '' ? '$ ' + valorPuro.replace(/\B(?=(\d{3})+(?!\d))/g, ".") : '';
            });
        }
    });

    // 4. SECUENCIA DINÁMICA DE ENTERS
    const fields = ['prodBarcode', 'prodStock', 'prodCategory', 'prodSubcategory', 'prodBrand', 'prodModel', 'prodGender', 'prodName', 'prodPurchase', 'prodSale'];
    
    fields.forEach((field, index) => {
        const el = document.getElementById(field);
        if (el) {
            $(el).on('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    
                    let nextIndex = index + 1;
                    if (fields[nextIndex] === 'prodStock') {
                        const stockEl = document.getElementById('prodStock');
                        if (document.getElementById('divStockInicial').style.display === 'none' || stockEl.hasAttribute('disabled')) {
                            nextIndex++;
                        }
                    }

                    if (nextIndex < fields.length) {
                        const nextFieldId = fields[nextIndex];
                        const nextEl = document.getElementById(nextFieldId);
                        
                        if ((nextFieldId === 'prodSubcategory' || nextFieldId === 'prodBrand' || nextFieldId === 'prodModel') && typeof $.fn.select2 !== 'undefined') {
                            $(`#${nextFieldId}`).select2('open');
                        } else if (nextEl) {
                            nextEl.focus();
                        }
                    } else {
                        document.getElementById('formProducto').dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
                    }
                }
            });
        }
    });

    // 5. ENVÍO MEDIANTE PROCESAMIENTO AJAX
    document.getElementById('formProducto').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        formData.set('purchase_price', document.getElementById('prodPurchase').value.replace(/\D/g, ''));
        formData.set('sale_price', document.getElementById('prodSale').value.replace(/\D/g, ''));

        fetch('products/save', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (document.getElementById('prodId').value !== '') {
                window.location.reload();
            } else {
                document.getElementById('prodId').value = '';
                document.getElementById('prodBarcode').value = '';
                document.getElementById('prodName').value = '';

                document.getElementById('prodBarcode').focus();

                // --- INICIO LÓGICA DE MENSAJE TEMPORAL ---
                const msgGuardado = document.getElementById('msgGuardado');
                if (msgGuardado) {
                    msgGuardado.classList.remove('d-none'); // Muestra el mensaje
                    
                    // Lo oculta automáticamente después de 2 segundos
                    setTimeout(() => {
                        msgGuardado.classList.add('d-none');
                    }, 2000); 
                }
            }
        }).catch(err => alert("Error de comunicación con el servidor."));
    });
});

// Foco automático nativo al levantar ventana modal
productoModal.addEventListener('shown.bs.modal', () => {
    document.getElementById('prodBarcode').focus();
});


// =====================================================================
// C. FUNCIÓN PRINCIPAL DE INYECCIÓN DE DATOS (ABRIR MODAL)
// =====================================================================
function abrirModal(id = '', barcode = '', name = '', purchase = '', sale = '', category = '', brand = 0, subcategory = 0, model = 0, gender = 'N/A') {
    document.getElementById('modalTitle').innerText = id ? 'EDITAR PRODUCTO' : 'PRODUCTO NUEVO';
    document.getElementById('prodId').value = id;
    document.getElementById('prodBarcode').value = barcode;
    document.getElementById('prodName').value = name;
    
    document.getElementById('prodPurchase').value = purchase ? '$ ' + purchase.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".") : '';
    document.getElementById('prodSale').value = sale ? '$ ' + sale.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".") : '';
    
    const inputStock = document.getElementById('prodStock');
    const modalEl = document.getElementById('productoModal');

    if(id === '') {
        // MODO CREACIÓN
        document.getElementById('divStockInicial').style.display = 'block';
        inputStock.removeAttribute('disabled');
        inputStock.removeAttribute('title');
        inputStock.value = '';
        document.getElementById('prodCategory').value = "1"; 
        document.getElementById('prodGender').value = "N/A";

        if (!modalInstance) modalInstance = new bootstrap.Modal(modalEl);
        modalInstance.show();

        setTimeout(() => {
            if (typeof $.fn.select2 !== 'undefined') {
                $('#prodBrand').val('0').trigger('change.select2');
                
                // Disparamos funciones manuales con valores por defecto
                loadSubcategories('1', '0');
                loadModels('0', '0');
            }
        }, 50);

    } else {
        // MODO EDICIÓN
        document.getElementById('divStockInicial').style.display = 'block';
        inputStock.setAttribute('disabled', 'true'); 
        inputStock.value = 'Cargando...';

        document.getElementById('prodCategory').value = category;
        document.getElementById('prodGender').value = gender;

        if (!modalInstance) modalInstance = new bootstrap.Modal(modalEl);
        modalInstance.show();

        setTimeout(() => {
            // Asignación directa visual, sin disparar eventos extraños
            if (typeof $.fn.select2 !== 'undefined') {
                $('#prodBrand').val(brand ? brand : '0').trigger('change.select2');
            }
            
            // Inyectamos las funciones pasando los ID objetivo directamente
            loadSubcategories(category, subcategory ? subcategory.toString() : '0');
            loadModels(brand, model ? model.toString() : '0');
        }, 50);

        // Validación estricta del Stock mediante AJAX
        fetch(`products/checkMovements?id=${id}`)
        .then(res => {
            if (!res.ok) throw new Error("Error en la respuesta de la red");
            return res.json();
        })
        .then(data => {
            inputStock.value = data.currentStock;
            
            if (data.hasSales === true || data.hasSales === 1 || data.hasSales === "true") {
                inputStock.setAttribute('disabled', 'true');
                inputStock.setAttribute('title', 'No se puede modificar: Este producto cuenta con ventas asociadas.');
            } else {
                inputStock.removeAttribute('disabled');
                inputStock.removeAttribute('title');
            }
        })
        .catch(err => {
            console.error("Error al procesar la validación de stock:", err);
            inputStock.value = '0'; 
        });
    }
}