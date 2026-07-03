<?php
class CreateSubcategory extends Migrations {
    function _init_() {
        $this->_fields = array(
            array('field'=>'id', 'type'=>'INT AUTO_INCREMENT PRIMARY KEY', 'null'=>'false'),
            array('field'=>'user_id', 'type'=>'INT', 'null'=>'false', 'default'=>1, 'limit'=>'1'),
            array('field'=>'category_id', 'type'=>'INT', 'null'=>'false', 'limit'=>'1'),
            array('field'=>'name', 'type'=>'VARCHAR', 'null'=>'false', 'limit'=>'100'),
            array('field'=>'status', 'type'=>'INT', 'null'=>'false', 'default'=>1, 'limit'=>'1'),
            array('field'=>'created_at', 'type'=>'INT', 'null'=>'false', 'default'=>0),
            array('field'=>'updated_at', 'type'=>'INT', 'null'=>'false', 'default'=>0),
        );
    }
    function up() { $this->Create_Table(); }
    function down() { $this->Drop_Table(); }
}
?>