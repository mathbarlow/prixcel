<?php
class ReportsController extends Page {
    public $layout = 'layout';
    public $helper = ['Sessions'];

    public function before_filter() {    
      Require_Login();
    }

    public function indexAction() {
    }
}