<?php
  class UsersController extends Page {
    public $layout = 'layout';
    public $noTemplate = array('create','delete');

    public function indexAction() {
      $this->data = $this->User->Find();
    }

    public function addeditAction() {
      if (isset($this->params['id'])):
        $this->data = $this->User->Find($this->params['id']);
      else:
        $this->data = $this->User->Niu();
      endif;
    }

    public function deleteAction() {
      if (isset($this->params['id'])):
        $this->data = $this->User->Delete($this->params['id']);
      endif;

      header('Location: '.INST_URI.'user/index/');
      exit;
    }

    public function createAction() {
      if (isset($_POST['user'])):
        $obj = $this->User->Niu($_POST['user']);
        $obj->Save() or die($obj->_error);
      endif;

      header('Location: '.INST_URI.'user/index/');
      exit;
    }
  }
?>