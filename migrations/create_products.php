<?php
class CreateProduct extends Migrations {
    function _init_() {
        $this->_fields = array(
            array('field'=>'id', 'type'=>'INT AUTO_INCREMENT PRIMARY KEY', 'null'=>'false'),
            array('field'=>'user_id', 'type'=>'INT', 'null'=>'false', 'default'=>1, 'limit'=>'1'),
            array('field'=>'category_id', 'type'=>'INT', 'null'=>'false'), // RELACIÓN CON CATEGORÍA
            array('field'=>'subcategory_id', 'type'=>'INT', 'default'=>0, 'null'=>'true'),
            array('field'=>'brand_id', 'type'=>'INT', 'default'=>0,  'null'=>'false'),
            array('field'=>'model_id', 'type'=>'INT', 'default'=>0,  'null'=>'true'),
            array('field'=>'gender', 'type'=>'VARCHAR','default'=>'N/A', 'null'=>'false', 'limit'=>'20'),            
            array('field'=>'barcode', 'type'=>'VARCHAR', 'null'=>'false', 'limit'=>'50'),
            array('field'=>'name', 'type'=>'VARCHAR', 'null'=>'false', 'limit'=>'200'),
            array('field'=>'purchase_price', 'type'=>'FLOAT', 'null'=>'false', 'default'=>0),
            array('field'=>'sale_price', 'type'=>'FLOAT', 'null'=>'false', 'default'=>0),
            array('field'=>'current_stock', 'type'=>'INT', 'null'=>'false', 'default'=>0),
            array('field'=>'status', 'type'=>'INT', 'null'=>'false', 'default'=>1, 'limit'=>'1'),
            array('field'=>'created_at', 'type'=>'INT', 'null'=>'false', 'default'=>0),
            array('field'=>'updated_at', 'type'=>'INT', 'null'=>'false', 'default'=>0),
        );
    }
    function up() { $this->Create_Table(); }
    function down() { $this->Drop_Table(); }
}
?>