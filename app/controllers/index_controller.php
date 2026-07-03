<?php
  class IndexController extends Page {
    public $layout = 'layout';
    public $helper = ['Sessions'];
    public $excepts_before_filter = ['actions'=>'login'];

    public function before_filter() {    
      Require_Login();
    }

    public function indexAction() {
      
    }

    // El JS enviará el código de barras aquí
    public function buscarProductoAction() {
        if (!empty($_POST['barcode'])) {
            $barcode = trim($_POST['barcode']);
            
            // Buscar producto por código de barras
            $product = $this->Product->Find(array('conditions' => "barcode = '{$barcode}' AND status = 1"));
            
            if ($product->counter() > 0) {
                $p = $product->first();
                $this->respondToAJAX(json_encode([
                    'status' => 'success',
                    'id' => $p->id,
                    'name' => $p->name,
                    'price' => $p->sale_price
                ]));
            } else {
                $this->respondToAJAX(json_encode([
                    'status' => 'error', 
                    'message' => 'Producto no registrado'
                ]));
            }
        }
    }
    
  }
?>