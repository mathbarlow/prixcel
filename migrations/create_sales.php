<?php
class CreateSale extends Migrations {
    function _init_() {
        $this->_fields = array(
            array('field'=>'id', 'type'=>'BIGINT PRIMARY KEY', 'null'=>'false'),
            array('field'=>'total', 'type'=>'FLOAT', 'null'=>'false', 'default'=>0),
            array('field'=>'payment_method', 'type'=>'VARCHAR', 'limit'=>'20', 'default'=>'efectivo'),
            array('field'=>'created_at', 'type'=>'INT', 'null'=>'false', 'default'=>0),
            array('field'=>'updated_at', 'type'=>'INT', 'null'=>'false', 'default'=>0),
        );
    }
    function up() { $this->Create_Table(); }
    function down() { $this->Drop_Table(); }
}
?>