<?php
    class ProductsController extends Page {
        public $layout = 'layout';
        public $noTemplate = array('save','delete');
        public $helper = ['Sessions'];

        public function before_filter() {    
          Require_Login();
        }
        
        public function indexAction() {
            // Obtenemos productos y categorías activas
            $this->products = $this->Product->Find_by_sql("
                SELECT 
                    p.*, 
                    c.name AS category_name, 
                    s.name AS subcategory_name, 
                    ir.name AS model_name,
                    b.name AS brand_name
                FROM products p
                LEFT JOIN categories c ON c.id = p.category_id
                LEFT JOIN subcategories s ON s.id = p.subcategory_id
                LEFT JOIN items_references ir ON ir.id = p.model_id      /* <-- CORREGIDO: Usamos model_id */
                LEFT JOIN brands b ON b.id = p.brand_id                 /* <-- CORREGIDO: Usamos brand_id */
                WHERE p.status = 1
            ");
            // Usamos la magia de DumboPHP para llamar al modelo Category
            $this->categories       = $this->Category->Find(array('conditions' => 'status = 1 ORDER BY name ASC'));
            $this->brands           = $this->Brand->Find(array('conditions' => 'status = 1 ORDER BY name ASC'));
            $this->subcategories    = $this->Subcategory->Find(array('conditions' => 'status = 1 ORDER BY name ASC'));
        }
        

        public function saveAction() {
            if (!empty($_POST)) {
                $p = $this->Product->Niu();
                if (!empty($_POST['id'])) {
                    $p = $this->Product->Find(array('conditions' => "id = '{$_POST['id']}'"))->first();
                }

                $p->user_id = $_SESSION['us3rx']['id'];
                $p->name = $_POST['name'];
                $p->purchase_price = $_POST['purchase_price'];
                $p->sale_price = $_POST['sale_price'];
                $p->category_id = $_POST['category_id'];
                $p->subcategory_id = $_POST['subcategory_id'];

                $p->brand_id = !empty($_POST['brand_id']) ? (int)$_POST['brand_id'] : 0;
                $p->model_id = !empty($_POST['model_id']) ? (int)$_POST['model_id'] : 0;
                $p->gender   = !empty($_POST['gender']) ? $_POST['gender'] : 'N/A';

                if( empty($_POST['barcode']) ):                    
                    $p->barcode =  $_POST['category_id'].$_POST['subcategory_id'].$p->brand_id.$p->model_id.random_int(100000, 999999);
                else:
                    $p->barcode = $_POST['barcode'];
                endif;

                $stock_inicial = !empty($_POST['initial_stock']) ? (int)$_POST['initial_stock'] : 0;
                $p->current_stock = $stock_inicial;
                $p->status = 1;

                $p->Save() or die($p->_error);

                // Inmediatamente después, registras el movimiento para el Kardex
                if ($stock_inicial > 0) {
                    $mov = $this->StockMovement->Niu();
                    $mov->user_id = $_SESSION['us3rx']['id'];
                    $mov->sale_id = 0;
                    $mov->product_id = $p->id; // El ID que se acaba de crear
                    $mov->type = 'entrada'; // Entrada
                    $mov->quantity = $stock_inicial;
                    $mov->unit_cost  = $_POST['purchase_price']; // Precio de compra
                    $mov->unit_price = $_POST['sale_price'];
                    $mov->Save();
                }
            }
        }

        public function deleteAction() {
            if (!empty($this->params['id'])) {
                $p = $this->Product->Find(array('conditions' => "id = '{$this->params['id']}'"))->first();
                if ($p) {
                    $p->status = 0; // Borrado lógico
                    $p->Save();
                }
            }
            header('Location: ' . INST_URI . 'products/index');
            exit;
        }

        public function checkMovementsAction() {
            $this->AutoRender = false;
            // Esto limpia cualquier layout heredado que intente colarse
            if (function_exists('ob_clean')) { @ob_clean(); } 
            
            header('Content-Type: application/json');

            $productId = isset($_GET['id']) ? intval($_GET['id']) : 0;

            if ($productId <= 0) {
                echo json_encode(array('hasSales' => true, 'currentStock' => 0));
                exit;
            }

            // Comprobamos de manera estricta si el producto YA TIENE VENTAS
            $salesCheck = $this->Product->Find_by_sql("
                SELECT COUNT(*) as total 
                FROM stock_movements 
                WHERE product_id = {$productId} AND type = 'venta'
            ");
            
            $hasSales = false;
            if (!empty($salesCheck) && $salesCheck[0]->total > 0) {
                $hasSales = true;
            }

            // Traemos el stock actual directo de la tabla de productos
            $productData = $this->Product->Find($productId);
            $currentStock = !empty($productData) ? $productData->current_stock : 0;

            echo json_encode(array(
                'hasSales' => $hasSales,
                'currentStock' => (int)$currentStock
            ));
            exit; // <-- CRUCIAL para evitar que DumboPHP pegue la vista del layout
        }


        // =======================================================
        // 1. AUTOCOMPLETADO (Búsqueda parcial en tiempo real)
        // =======================================================
        public function buscarSugerenciasAction() {
            header('Content-Type: application/json');
            
            $q = isset($_GET['q']) ? trim($_GET['q']) : '';
            if (strlen($q) < 3) {
                echo json_encode([]);
                exit;
            }

            $q_clean = addslashes($q);
            $terminos = explode(' ', $q_clean);
            $condiciones_busqueda = [];
            
            foreach ($terminos as $termino) {
                $termino = trim($termino);
                if (!empty($termino)) {
                    // Buscamos que el término esté presente en el nombre completo (que ya incluye marca/modelo/cat)
                    // Esto es mucho más preciso que buscar en cada columna por separado
                    $condiciones_busqueda[] = "(
                        p.barcode LIKE '%{$termino}%' OR 
                        CONCAT_WS(' ', c.name, s.name, b.name, ir.name, p.name) LIKE '%{$termino}%'
                    )";
                }
            }
            
            // Unimos todas las condiciones con AND (deben cumplirse todas las palabras)
            $filtro_sql = implode(' AND ', $condiciones_busqueda);

            // CORRECCIÓN: Ahora usamos $filtro_sql dentro de la consulta
            $query = "
                SELECT 
                    p.id, p.barcode, p.name, p.sale_price, p.gender,
                    c.name AS category_name, 
                    s.name AS subcategory_name, 
                    ir.name AS model_name,
                    b.name AS brand_name
                FROM products p
                LEFT JOIN categories c ON c.id = p.category_id
                LEFT JOIN subcategories s ON s.id = p.subcategory_id
                LEFT JOIN items_references ir ON ir.id = p.model_id
                LEFT JOIN brands b ON b.id = p.brand_id
                WHERE p.status = 1 
                AND ({$filtro_sql}) 
                ORDER BY 
                    CASE 
                        WHEN p.barcode = '{$q_clean}' THEN 1
                        WHEN p.barcode LIKE '{$q_clean}%' THEN 2
                        ELSE 3 
                    END, p.name ASC
                LIMIT 15
            ";

            $resultados = $this->Product->Find_by_sql($query);
            
            $sugerencias = [];
            if ($resultados) {
                foreach ($resultados as $item) {
                    $sugerencias[] = [
                        'id'               => isset($item['id']) ? $item['id'] : (isset($item->id) ? $item->id : ''),
                        'barcode'          => isset($item['barcode']) ? $item['barcode'] : (isset($item->barcode) ? $item->barcode : ''),
                        'name'             => isset($item['name']) ? $item['name'] : (isset($item->name) ? $item->name : ''),
                        'gender'           => isset($item['gender']) ? $item['gender'] : (isset($item->gender) ? $item->gender : 'N/A'),
                        'category_name'    => !empty($item['category_name']) ? $item['category_name'] : (!empty($item->category_name) ? $item->category_name : 'N/A'),
                        'subcategory_name' => !empty($item['subcategory_name']) ? $item['subcategory_name'] : (!empty($item->subcategory_name) ? $item->subcategory_name : 'N/A'),
                        'brand_name'       => !empty($item['brand_name']) ? $item['brand_name'] : (!empty($item->brand_name) ? $item->brand_name : 'N/A'),
                        'model_name'       => !empty($item['model_name']) ? $item['model_name'] : (!empty($item->model_name) ? $item->model_name : 'N/A'),
                        'sale_price'       => isset($item['sale_price']) ? $item['sale_price'] : (isset($item->sale_price) ? $item->sale_price : 0),
                    ];
                }
            }

            echo json_encode($sugerencias);
            exit;
        }

        // =======================================================
        // 2. BÚSQUEDA EXACTA (Al dar Enter o escanear)
        // =======================================================
        public function buscarProductoAction() {
            header('Content-Type: application/json');
            
            $barcode = isset($_POST['barcode']) ? trim($_POST['barcode']) : '';

            if (empty($barcode)) {
                echo json_encode(['status' => 'error', 'message' => 'Código de barras vacío']);
                exit;
            }

            $barcode_clean = addslashes($barcode);

            // CORRECCIÓN 1: Se agregó p.gender al SELECT
            $query = "
                SELECT 
                    p.id, p.barcode, p.name, p.sale_price, p.current_stock, p.gender,
                    c.name AS category_name, 
                    s.name AS subcategory_name, 
                    ir.name AS model_name,
                    b.name AS brand_name
                FROM products p
                LEFT JOIN categories c ON c.id = p.category_id
                LEFT JOIN subcategories s ON s.id = p.subcategory_id
                LEFT JOIN items_references ir ON ir.id = p.model_id
                LEFT JOIN brands b ON b.id = p.brand_id
                WHERE p.status = 1 
                AND p.barcode = '{$barcode_clean}'
                LIMIT 1
            ";

            $producto = $this->Product->Find_by_sql($query);

            if ($producto && count($producto) > 0) {
                $item = $producto[0]; 
                
                // Extracción segura del stock
                $stock = isset($item['current_stock']) ? $item['current_stock'] : (isset($item->current_stock) ? $item->current_stock : 0);
                
                if ($stock <= 0) {
                    echo json_encode(['status' => 'error', 'message' => 'Producto sin stock disponible.']);
                    exit;
                }

                // CORRECCIÓN 2: Se agregó 'gender' y se unificó el blindaje
                $prodData = [
                    'id'               => isset($item['id']) ? $item['id'] : (isset($item->id) ? $item->id : ''),
                    'barcode'          => isset($item['barcode']) ? $item['barcode'] : (isset($item->barcode) ? $item->barcode : ''),
                    'name'             => isset($item['name']) ? $item['name'] : (isset($item->name) ? $item->name : ''),
                    'gender'           => isset($item['gender']) ? $item['gender'] : (isset($item->gender) ? $item->gender : 'N/A'),
                    'category_name'    => !empty($item['category_name']) ? $item['category_name'] : (!empty($item->category_name) ? $item->category_name : 'N/A'),
                    'subcategory_name' => !empty($item['subcategory_name']) ? $item['subcategory_name'] : (!empty($item->subcategory_name) ? $item->subcategory_name : 'N/A'),
                    'brand_name'       => !empty($item['brand_name']) ? $item['brand_name'] : (!empty($item->brand_name) ? $item->brand_name : 'N/A'),
                    'model_name'       => !empty($item['model_name']) ? $item['model_name'] : (!empty($item->model_name) ? $item->model_name : 'N/A'),
                    'sale_price'       => isset($item['sale_price']) ? $item['sale_price'] : (isset($item->sale_price) ? $item->sale_price : 0),
                ];

                echo json_encode([
                    'status' => 'success', 
                    'producto' => $prodData
                ]);
            } else {
                echo json_encode([
                    'status' => 'error', 
                    'message' => 'Producto no encontrado o inactivo.'
                ]);
            }
            exit;
        }

    }
?>