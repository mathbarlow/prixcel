<?php
class SubCategoriesController extends Page {
    public $layout = 'layout';
    public $helper = ['Sessions'];

    // Listar las subcategorías activas y cargar categorías para el formulario
    public function indexAction() {
        // Obtenemos las subcategorías con un JOIN para saber el nombre de su Categoría padre
        $this->subcategories = $this->Subcategory->Find_by_sql("
            SELECT s.*, c.name AS category_name 
            FROM subcategories s 
            LEFT JOIN categories c ON c.id = s.category_id 
            WHERE s.status = 1
        ");

        // Cargamos las categorías activas para poblar el <select>
        // Asumiendo que tu modelo se llama Category, usando la magia de DumboPHP
        $this->categories = $this->Category->Find(array('conditions' => 'status = 1 ORDER BY name ASC'));
    }

    // Crear o editar una categoría
    public function saveAction() {
        if (!empty($_POST)) {            
            
            if (!empty($_POST['id'])):
                $cat = $this->Subcategory->Find($_POST['id']);
            else:
                $cat = $this->Subcategory->Niu();
                $cat->status = 1;
            endif;

            $cat->user_id = $_SESSION['us3rx']['id'];

            // Recibimos y limpiamos el nombre
            $cat->name = strtoupper( trim($_POST['name'] ) );
            
            // NUEVO: Capturar y asignar la categoría seleccionada
            $cat->category_id = !empty($_POST['category_id']) ? intval($_POST['category_id']) : 0;
            
            $cat->Save() or die($cat->_error);
            
            header('Location: ' . INST_URI . 'subcategories');
            exit;
        }
    }

    // Borrado lógico (ocultar)
    public function deleteAction() {
        if (!empty($this->params['id'])) {
            $cat = $this->Subcategory->Find(array('conditions' => "id = '{$this->params['id']}'"))->first();
            if ($cat) {
                $cat->status = 0;
                $cat->Save();
            }
        }
        header('Location: ' . INST_URI . 'subcategories');
        exit;
    }

    public function getByCatAction() {
        $cat_id = (int) $_GET['cat_id']; // además evita inyección SQL

        $subs = $this->Subcategory->Find(array('conditions' => "category_id = '{$cat_id}' AND status = 1"));

        $result = [];
        foreach ($subs as $sub) {
            $result[] = [
                'id'   => $sub->id,
                'name' => $sub->name,
            ];
        }

        header('Content-Type: application/json');
        echo json_encode($result);
        exit;
    }

}
?>