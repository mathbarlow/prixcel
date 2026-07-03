<?php
	function Require_Login(){
	    if( empty($_COOKIE['1ngr350']) ):
	        if(empty($_SESSION['us3rx'])):
	            header("Location: ".INST_URI."login/");
	            exit;
	        else:
	            return true;
	        endif;
	    else:
	        if(empty($_SESSION['us3rx'])):
	            include_once 'app/models/user.php';
	            $bd_user = new User();

	            $bd_user->Find_by_sql("SELECT id, profile, name, password, status FROM users WHERE id='{$_COOKIE['1ngr350']}'");

	            if( $bd_user->counter() >= 1 ):
	                $_SESSION['us3rx']['id']      = $bd_user->id;
	                $_SESSION['us3rx']['name']    = $bd_user->name;
	                $_SESSION['us3rx']['profile'] = $bd_user->profile;
	                $_SESSION['us3rx']['status']  = $bd_user->status;
	                return true;
	            else:
	                header("Location: ".INST_URI."login/");
	                exit;
	            endif;              
	        else:
	            return true;
	        endif;
	    endif;
	}

?>