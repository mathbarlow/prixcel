<?php
class CreateStockMovement extends Migrations {
    function _init_() {
        $this->_fields = array(
            array('field'=>'id', 'type'=>'INT AUTO_INCREMENT PRIMARY KEY', 'null'=>'false'),
            array('field'=>'user_id', 'type'=>'INT', 'null'=>'false', 'default'=>1, 'limit'=>'1'),
            array('field'=>'product_id', 'type'=>'INT', 'null'=>'false'),
            array('field'=>'type', 'type'=>'VARCHAR', 'null'=>'false', 'limit'=>'20'), // 'in', 'out', 'adjustment'
            array('field'=>'quantity', 'type'=>'INT', 'null'=>'false'),
            array('field'=>'unit_cost', 'type'=>'FLOAT', 'null'=>'false'), // Precio de compra al momento
            array('field'=>'unit_price', 'type'=>'FLOAT', 'null'=>'false'), // Precio de venta
            array('field'=>'created_at', 'type'=>'INT', 'null'=>'false', 'default'=>0),
        );
    }

    function up() { $this->Create_Table(); }
    function down() { $this->Drop_Table(); }
}
?>