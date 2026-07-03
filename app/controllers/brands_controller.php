<?php
class BrandsController extends Page {
    public $layout = 'layout';
    public $helper = ['Sessions'];

    // Listar las categorías activas
    public function indexAction() {
        $this->brands = $this->Brand->Find(array('conditions' => 'status = 1 ORDER BY name ASC' ));
    }

    // Crear o editar una categoría
    public function saveAction() {
        if (!empty($_POST)) {            
            
            if (!empty($_POST['id'])):
                $brand = $this->Brand->Find($_POST['id']);
            else:
                $brand = $this->Brand->Niu();
                $brand->status = 1;
            endif;

            $brand->user_id = $_SESSION['us3rx']['id'];
            $brand->name = strtoupper( trim($_POST['name'] ) );
            
            $brand->Save() or die($brand->_error);
            
            header('Location: ' . INST_URI . 'brands');
            exit;
        }
    }

    // Borrado lógico (ocultar)
    public function deleteAction() {
        if (!empty($this->params['id'])) {
            $brand = $this->Brand->Find(array('conditions' => "id = '{$this->params['id']}'"))->first();
            if ($brand) {
                $brand->status = 0;
                $brand->Save();
            }
        }
        header('Location: ' . INST_URI . 'brands');
        exit;
    }
}
?>