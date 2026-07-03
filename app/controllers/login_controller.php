<?php
  class LoginController extends Page {
    public $layout = 'layout';
    public $noTemplate = ['auth'];
    public $excepts_before_filter = ['actions'=>'auth'];
    
    public function indexAction() {
      $this->render = array('layout'=>false);
    } 

    public function authAction() { 
      if (isset($_POST['nick']) && isset($_POST['password'])):
          $user = $this->User->Find_by_sql("SELECT id, profile, name, password, status FROM users WHERE nick='{$_POST['nick']}'");

          if ($user->counter() > 0): 
              if( $user->password == $_POST['password']):
                if( $user->status == 0 ):
                  $this->respondToAJAX(json_encode(['status' => 'error','message' => 'Usuario Deshabilitado']));
                else:
                  $_SESSION['us3rx']['id']      = $user->id;
                  $_SESSION['us3rx']['name']    = $user->name;
                  $_SESSION['us3rx']['profile'] = $user->profile;
                  $_SESSION['us3rx']['status']  = $user->status;

                  // 10 años en segundos: 10 años * 365 días * 24 horas * 60 minutos * 60 segundos
                  $tiempoExpiracion = time() + (10 * 365 * 24 * 60 * 60);
                  setcookie("1ngr350", $user->id, $tiempoExpiracion, "/");

                  // Respuesta exitosa
                  $this->respondToAJAX(json_encode(['status' => 'success','redirect' => INST_URI]));
                endif;
              else:
                $this->respondToAJAX(json_encode(['status' => 'error','message' => 'Contraseña no válida']));
              endif;
          else:
            $this->respondToAJAX(json_encode(['status' => 'error','message' => 'Usuario: '.$_POST['nick'].' no encontrado']));
          endif;
      else:
        $this->respondToAJAX(json_encode(['status' => 'error','message' => 'No se recibió ningun dato']));
      endif;
    }

    // Ruta para el icono de "Cerrar sesión" del futuro header
    public function logoutAction() {
        session_destroy();
        unset($_COOKIE["1ngr350"]);
        header('Location: ' . INST_URI . 'login');
        exit;
    }

  }
?>