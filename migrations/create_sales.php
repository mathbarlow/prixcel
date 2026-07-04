<?php
class CreateSale extends Migrations {
    function _init_() {
        $this->_fields = array(
            array('field'=>'id', 'type'=>'BIGINT PRIMARY KEY', 'null'=>'false'),
            array('field'=>'user_id', 'type'=>'INT', 'null'=>'false', 'default'=>1, 'limit'=>'1'),
            array('field'=>'total', 'type'=>'FLOAT', 'null'=>'false', 'default'=>0),
            array('field'=>'payment_method', 'type'=>'VARCHAR', 'limit'=>'20', 'default'=>'efectivo'),
            array('field'=>'created_at', 'type'=>'INT', 'null'=>'false', 'default'=>0),
            array('field'=>'updated_at', 'type'=>'INT', 'null'=>'false', 'default'=>0),
            array('field'=>'status', 'type'=>'INT', 'null'=>'false', 'default'=>1, 'limit'=>'1'),
        );
    }
    function up() { $this->Create_Table(); }
    function down() { $this->Drop_Table(); }
}
?>