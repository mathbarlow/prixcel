<?php
class Product extends ActiveRecord {
    // Definimos las validaciones
    public $validate = array(
        'presence_of' => array(
            array('field'=>'barcode', 'message'=>'El código es obligatorio')
        )
    );

    // Función para obtener categorías (asumiendo que creaste la tabla categories)
    public function getCategoryName() {
        $cat = $this->Category->Find(array('conditions' => "id = '{$this->category_id}'"))->first();
        return $cat ? $cat->name : 'Sin categoría';
    }
}