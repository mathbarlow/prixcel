<?php
class SalesController extends Page {
    public $layout = 'layout';
    public $helper = ['Sessions'];

    public function before_filter() {    
      Require_Login();
    }

    public function indexAction() {
      $this->ventas = $this->Sale->Find_by_sql("
                SELECT 
                    s.*,
                    FROM_UNIXTIME(s.created_at,'%d-%m-%y')  AS fecha,
                    u.name AS user_name
                FROM products s
                LEFT JOIN users u ON u.id = s.user_id
                WHERE s.status = 1
            ");
    }

    public function guardarAction() {
      $data = json_decode(file_get_contents('php://input'), true);
      $productos = $data['detalles'];

      // 1. Generar el ID personalizado
      $fecha = date('ymd'); // YYMMDD
      $random = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
      $nuevoId = $fecha . $random;

      // 1. Crear el encabezado de venta
      $venta = $this->Sale->Niu();
      $venta->user_id = $_SESSION['us3rx']['id'];
      $venta->date = date('Y-m-d H:i:s');

      $venta->total = 0; // Se calculará sumando los detalles
      $venta->status = 1;
      $venta->Save();
      
      $totalVenta = 0;

      foreach ($productos as $item) {
          $prodId = (int)$item['product_id'];
          $cant   = (int)$item['quantity'];
          $precio = (float)$item['price'];

          // 2. Registrar detalle de venta
          $detalle = $this->SalesDetail->Niu();
          $detalle->sale_id = $nuevoId;
          $detalle->product_id = $prodId;
          $detalle->quantity = $cant;
          $detalle->unit_price = $precio;
          $detalle->Save();

          // 3. Actualizar stock del producto
          $p = $this->Product->Find($prodId)->first();
          if ($p->current_stock >= $cant) {
              $p->current_stock -= $cant;
              $p->Save();
          } else {
              die(json_encode(['status' => 'error', 'message' => "Stock insuficiente para {$p->name}"]));
          }

          // 4. Registrar movimiento en Kardex
          $mov = $this->StockMovement->Niu();
          $mov->product_id = $prodId;
          $mov->type = 'venta'; // Venta es salida
          $mov->quantity = $cant;
          $mov->unit_cost = $p->purchase_price; // Guardamos el costo histórico
          $mov->unit_price = $precio;           // Guardamos el precio de venta real
          $mov->sale_id = $venta->id;           // ¡Ahora sí queda relacionado!
          $mov->Save();

          $totalVenta += ($cant * $precio);
      }

      // Actualizar total final
      $venta->total = $totalVenta;
      $venta->Save();

      echo json_encode(['status' => 'success', 'sale_id' => $venta->id]);
      exit();
  }
}