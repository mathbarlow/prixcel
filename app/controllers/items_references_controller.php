<?php
class ItemsReferencesController extends Page {
    public $layout = 'layout';
    public $helper = ['Sessions'];

    public function indexAction() {
        $this->device_models = $this->ItemsReference->Find_by_sql("
            SELECT items_references.*, brands.name as brand_name 
            FROM items_references 
            INNER JOIN brands ON brands.id = items_references.brand_id 
            WHERE items_references.status = 1
        ");
        $this->brands = $this->Brand->Find(array('conditions' => 'status = 1'));
    }

    public function saveAction() {
        // Aseguramos que la respuesta sea JSON
        header('Content-Type: application/json');

        if (!empty($_POST)) {
            $dm = $this->ItemsReference->Niu();
            $isEdit = !empty($_POST['id']);

            if ($isEdit) {
                $dm = $this->ItemsReference->Find(array('conditions' => "id = '{$_POST['id']}'"))->first();
            }
            
            $dm->user_id = $_SESSION['us3rx']['id'];
            $dm->name     = strtoupper(trim($_POST['name']));
            $dm->brand_id = (int)$_POST['brand_id'];
            $dm->status   = 1;
            
            if ($dm->Save()) {
                // Retornamos éxito. Si fue una inserción, necesitamos el ID generado.
                // Nota: Cambia '$dm->id' por cómo obtenga tu ORM el ID recién creado (ej: $dm->getLastInsertId() o similar si $dm->id no se auto-llena)
                echo json_encode([
                    'success' => true, 
                    'id' => $isEdit ? $_POST['id'] : $dm->id 
                ]);
                exit;
            } else {
                echo json_encode([
                    'success' => false, 
                    'error' => (string)$dm->getError()
                ]);
                exit;
            }
        }
        
        echo json_encode(['success' => false, 'error' => 'No data received']);
        exit;
    }

    public function deleteAction() {
        if (!empty($this->parameters['id'])) {
            $dm = $this->ItemsReference->Find(array('conditions' => "id = '{$this->parameters['id']}'"))->first();
            if ($dm) {
                $dm->status = 0;
                $dm->Save();
            }
        }
        header('Location: '.INST_URI.'items_references');
        exit;
    }

    public function getByBrandAction() {
        header('Content-Type: application/json');
        $brand_id = isset($_GET['brand_id']) ? (int)$_GET['brand_id'] : 0;

        $dms = $this->ItemsReference->Find(array('conditions' => "brand_id = '{$brand_id}' AND status = 1"));

        $result = [];
        foreach ($dms as $m) {
            $result[] = ['id' => $m->id, 'name' => $m->name];
        }
        echo json_encode($result);
        exit;
    }
}
?>