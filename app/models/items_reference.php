<?php
class ItemsReference extends ActiveRecord {

    function _init_() {        
        // 2. Definimos el hook de validación antes de guardar
        $this->before_save = ['validateUniqueName'];
    }

    public function validateUniqueName() {
        if (!empty($this->name) && !empty($this->brand_id)) {
            $obj = new self();
            $existing = $obj->Find(array(
                'conditions' => "`name` = '".addslashes($this->name)."' "
                    . "AND `brand_id` = '".(int)$this->brand_id."' "
                    . "AND `id` <> '".(int)$this->id."' "
                    . "AND `status` = 1"
            ));

            if ($existing->counter() > 0) {
                $this->_error->add(array(
                    'field'   => 'name',
                    'message' => 'Ya existe una referencia con ese nombre para esta marca.'
                ));
            }
        }
    }
}
?>