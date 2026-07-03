<?php
class CategoriesController extends Page {
    public $layout = 'layout';
    public $helper = ['Sessions'];

    // Listar las categorías activas
    public function indexAction() {
        $this->categories = $this->Category->Find(array('conditions' => 'status = 1'));
    }

    // Crear o editar una categoría
    public function saveAction() {
        if (!empty($_POST)) {            
            
            if (!empty($_POST['id'])):
                $cat = $this->Category->Find($_POST['id']);
            else:
                $cat = $this->Category->Niu();
                $cat->status = 1;
            endif;

            $cat->user_id = $_SESSION['us3rx']['id'];
            $cat->name = strtoupper( trim($_POST['name'] ) );
            
            $cat->Save() or die($cat->_error);
            
            header('Location: ' . INST_URI . 'categories');
            exit;
        }
    }

    // Borrado lógico (ocultar)
    public function deleteAction() {
        if (!empty($this->params['id'])) {
            $cat = $this->Category->Find(array('conditions' => "id = '{$this->params['id']}'"))->first();
            if ($cat) {
                $cat->status = 0;
                $cat->Save();
            }
        }
        header('Location: ' . INST_URI . 'categories');
        exit;
    }
}
?>