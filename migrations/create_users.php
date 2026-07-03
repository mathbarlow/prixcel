<?php
  class CreateUser extends Migrations {
    function _init_() {
          $this->_fields = array(
            array('field'=>'id', 'type'=>'INT AUTO_INCREMENT PRIMARY KEY', 'null'=>'false'),
    				array('field'=>'nick', 'type'=>'VARCHAR', 'null'=>'false', 'limit'=>'100'),
    				array('field'=>'name', 'type'=>'VARCHAR', 'null'=>'false', 'limit'=>'150'),
    				array('field'=>'password', 'type'=>'VARCHAR', 'null'=>'false', 'limit'=>'100'),
    				array('field'=>'profile', 'type'=>'INT', 'null'=>'false','default'=>1, 'limit'=>'1'),
            array('field'=>'status', 'type'=>'INT', 'null'=>'false','default'=>1, 'limit'=>'1'),
            array('field'=>'created_at', 'type'=>'INT', 'null'=>'false','default'=>0),
            array('field'=>'updated_at', 'type'=>'INT', 'null'=>'false','default'=>0),
          );
    }

    function up() {
      $this->Create_Table();
    }

    function down() {
      $this->Drop_Table();
    }
  }
?>