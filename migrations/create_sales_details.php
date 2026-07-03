<?php
class CreateSalesDetail extends Migrations {
    function _init_() {
        $this->_fields = array(
            array('field'=>'id', 'type'=>'INT AUTO_INCREMENT PRIMARY KEY', 'null'=>'false'),
            array('field'=>'sale_id', 'type'=>'INT', 'null'=>'false'),      // Relación con Sales
            array('field'=>'product_id', 'type'=>'INT', 'null'=>'false'),  // Relación con Products
            array('field'=>'quantity', 'type'=>'INT', 'null'=>'false', 'default'=>1),
            array('field'=>'unit_price', 'type'=>'FLOAT', 'null'=>'false', 'default'=>0),
        );
    }
    function up() { $this->Create_Table(); }
    function down() { $this->Drop_Table(); }
}
?>