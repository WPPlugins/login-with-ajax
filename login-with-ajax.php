<?php
/*
Plugin Name: Login With Ajax
Plugin URI: http://netweblogic.com/wordpress/plugins/login-with-ajax/
Description: Ajax driven login widget. Customisable from within your template folder, and advanced settings from the admin area. 
Author: NetWebLogic
Version: 2.2
Author URI: http://netweblogic.com/
Tags: Login, Ajax, Redirect, BuddyPress, MU, WPMU, sidebar, admin, widget

Copyright (C) 2009 NetWebLogic LLC

This program is free software; you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation; either version 3 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
GNU General Public License for more details.

You should have received a copy of the GNU General Public License
along with this program.  If not, see <http://www.gnu.org/licenses/>.
*/

class LoginWithAjax {
	
	/**
	 * If logged in upon instantiation, it is a user object.
	 * @var WP_User
	 */
	var $current_user;
	/**
	 * List of templates available in the plugin dir and theme (populated in init())
	 * @var array
	 */
	var $templates = array();
	/**
	 * Name of selected template (if selected)
	 * @var string
	 */
	var $template;
	/**
	 * lwa_data option
	 * @var array
	 */
	var $data;
	
	
	// Class initialization
	function LoginWithAjax() {
		//Set when to run the plugin
		add_action( 'widgets_init', array(&$this,'init') );
	}
	
	// Actions to take upon initial action hook
	function init(){
		//Load LWA options
		$this->data = get_option('lwa_data');
		//Remember the current user, in case there is a logout
		$this->current_user = wp_get_current_user();
			
		//Get Templates from theme and default by checking for folders - we assume a template works if a folder exists!
		//Note that duplicate template names are overwritten in this order of precedence (highest to lowest) - Child Theme > Parent Theme > Plugin Defaults
		//First are the defaults in the plugin directory
		$this->find_templates( path_join( WP_PLUGIN_DIR , basename( dirname( __FILE__ ) ). "/widget/") );
		//Now, the parent theme (if exists)
		if( get_stylesheet_directory() != get_template_directory() ){
			$this->find_templates( get_template_directory().'/plugins/login-with-ajax/' );				
		}	
		//Finally, the child theme
		$this->find_templates( get_stylesheet_directory().'/plugins/login-with-ajax/' );
		
		//Make decision on what to display
		if ( isset($_GET["login-with-ajax"]) ) {
			$this->ajax();
		}elseif ( isset($_GET["login-with-ajax-widget"]) ) {
			$instance = ( $_GET["template"] != '' ) ? array('template' => $_GET["template"]) : array();
			$instance['is_widget'] = false;
			$this->widget( array(), $instance );
			exit();
		}elseif ( function_exists('register_widget') ){ //WP < 2.8 safety check
			$plugin_url = path_join(WP_PLUGIN_URL, basename( dirname( __FILE__ ) ));
			//Enqueue scripts - Only one script enqueued here.... theme JS takes priority, then default JS
			if( file_exists(get_stylesheet_directory().'/plugins/login-with-ajax/login-with-ajax.js') ){ //Child Theme (or just theme)
				wp_enqueue_script( "login-with-ajax", get_stylesheet_directory_uri()."/plugins/login-with-ajax/login-with-ajax.js", array( 'jquery' ) );
			}else if( file_exists(get_template_directory().'/plugins/login-with-ajax/login-with-ajax.js') ){ //Parent Theme (if parent exists)
				wp_enqueue_script( "login-with-ajax", get_template_directory_uri()."/plugins/login-with-ajax/login-with-ajax.js", array( 'jquery' ) );
			}else{ //Default file in plugin folder
				wp_enqueue_script( "login-with-ajax", $plugin_url."/login-with-ajax.js", array( 'jquery' ) );
			}
			//Enqueue stylesheets - Only one style enqueued here.... theme CSS takes priority, then default CSS 
			if( file_exists(get_stylesheet_directory().'/plugins/login-with-ajax/widget.css') ){ //Child Theme (or just theme)
				wp_enqueue_style( "login-with-ajax", get_stylesheet_directory_uri().'/plugins/login-with-ajax/widget.css' );
			}else if( file_exists(get_template_directory().'/plugins/login-with-ajax/widget.css') ){ //Parent Theme (if parent exists)
				wp_enqueue_style( "login-with-ajax", get_template_directory_uri().'/plugins/login-with-ajax/widget.css' );
			}else{ //Default file in plugin folder
				wp_enqueue_style( "login-with-ajax", $plugin_url."/widget/widget.css" );
			}			
			
			//Register widget
			register_widget("LoginWithAjaxWidget");
			
			//Add logout/in redirection
			add_action('wp_logout', array(&$this, 'logoutRedirect'));
			add_action('login_redirect', array(&$this, 'loginRedirect'), 1, 3);	
			add_shortcode('login-with-ajax', array(&$this, 'shortcode'));
			add_shortcode('lwa', array(&$this, 'shortcode'));
		}
	}
	
	/*
	 * LOGIN OPERATIONS
	 */
	
	// Decides what action to take from the ajax request
	function ajax(){
		switch ( $_GET["login-with-ajax"] ) {
			case 'login':
				//A login has been requested
				$_POST['log'] = $_GET['log'];
				$_POST['pwd'] = $_GET['pwd'];
				$_POST['rememberme'] = $_GET['rememberme'];
				$return = $this->json_encode($this->login());
				break;
			case 'remember':
				//Remember the password
				$_POST['user_login'] = $_GET['user_login'];
				$return = $this->json_encode($this->remember());
				break;
			default:
				$return = $this->json_encode(array('result'=>0, 'error'=>'Unknown command requested'));
				break;
		}
		if( isset($_GET['callback']) ){
			$return = $_GET['callback']."($return)";
		}
		echo $return;
		exit();
	}
	
	// Reads ajax login creds via POSt, calls the login script and interprets the result
	function login(){
		$return = array(); //What we send back
		$loginResult = wp_signon();
		$user_role = 'null';
		if ( strtolower(get_class($loginResult)) == 'wp_user' ) {
			//User login successful
			$this->current_user = wp_get_current_user();
			/* @var $loginResult WP_User */
			$return['result'] = true;
			$return['message'] = __("Login Successful, redirecting...",'login-with-ajax');
			//Do a redirect if necessary
			$data = $this->data;
			$user_role = array_shift($loginResult->roles); //Checking for role-based redirects
			if( isset($data["role_login"][$user_role]) ){
				$return['redirect'] = $data["role_login"][$user_role];
			}else if($data['login_redirect'] != ''){
				$return['redirect'] = $data['login_redirect'];
			}
			$return['redirect'] = str_replace('%USERNAME%', $loginResult->user_login, $data['login_redirect']);
			//If the widget should just update with ajax, then supply the URL here.
			if( $data['no_login_refresh'] == 1 ){
				//Is this coming from a template?
				$template = ($_GET['template'] != '') ? "&template={$_GET['template']}" : '';
				$return['widget'] = get_bloginfo('wpurl')."?login-with-ajax-widget=1$template";	
				$return['message'] = __("Login successful, updating...",'login-with-ajax');			
			}
		} elseif ( strtolower(get_class($loginResult)) == 'wp_error' ) {
			//User login failed
			/* @var $loginResult WP_Error */
			$return['result'] = false;
			$return['error'] = $loginResult->get_error_message();
		} else {
			//Undefined Error
			$return['result'] = false;
			$return['error'] = __('An undefined error has ocurred', 'login-with-ajax');
		}
		//Return the result array with errors etc.
		return $return;
	}
	
	// Reads ajax login creds via POSt, calls the login script and interprets the result
	function remember(){
		$return = array(); //What we send back
		$result = retrieve_password();
		
		if ( $result === true ) {
			//Password correctly remembered
			$return['result'] = true;
			$return['message'] = __("We have sent you an email", 'login-with-ajax');
		} elseif ( strtolower(get_class($result)) == 'wp_error' ) {
			//Something went wrong
			/* @var $result WP_Error */
			$return['result'] = false;
			$return['error'] = $result->get_error_message();
		} else {
			//Undefined Error
			$return['result'] = false;
			$return['error'] = __('An undefined error has ocurred', 'login-with-ajax');
		}
		//Return the result array with errors etc.
		return $return;
	}
	
	function logoutRedirect(){
		$redirect = $this->getLogoutRedirect();
		if ( $redirect == '%LASTURL%'){
			wp_redirect($_SERVER['HTTP_REFERER']);
			exit();
		}elseif($redirect != ''){
			wp_redirect($redirect);
			exit();
		}
	}
	
	function getLogoutRedirect(){
		$data = $this->data;
		if( strtolower(get_class($this->current_user)) == "wp_user" ){
			//Do a redirect if necessary
			$data = $this->data;
			$user_role = array_shift($this->current_user->roles); //Checking for role-based redirects
			if( isset($data["role_logout"][$user_role]) ){
				$redirect = $data["role_logout"][$user_role];
			}			
		}
		if($data['logout_redirect'] != ''){
			$redirect = $data['logout_redirect'];
		}
		return $redirect;
	}
	
	function loginRedirect( $redirect, $redirect_notsurewhatthisis, $user ){
		$data = $this->data;
		$lwa_redirect = $this->getLoginRedirect($user); 
		if( $lwa_redirect != '' ){
			wp_redirect($lwa_redirect);
			exit();
		}
		return $redirect;
	}
	
	function getLoginRedirect($user){
		$data = $this->data;
		if( $data['login_redirect'] == "same" ){
			
		}
		if( strtolower(get_class($user)) == "wp_user" ){
			$user_role = array_shift($user->roles); //Checking for role-based redirects
			if( isset($data["role_login"][$user_role]) ){
				$redirect = $data["role_login"][$user_role];
				$redirect = str_replace('%USERNAME%', $user->user_login, $redirect);
			}			
		}		
		if($data['login_redirect'] != ''){
			$redirect = $data["login_redirect"];
			$redirect = str_replace('%USERNAME%', $user->user_login, $redirect);
		}
		return $redrect;
	}
	
	/*
	 * WIDGET OPERATIONS
	 */
	
	function widget($args, $instance = array() ){
		//Extract widget arguments
		extract($args);
		//Merge instance options with global default options
		$lwa_data = $this->data;
		$lwa_data = wp_parse_args($instance, $lwa_data);
		//Deal with specific variables
		$lwa_data['profile_link'] = ( $lwa_data['profile_link'] != false && $lwa_data['profile_link'] != "false" );
		$lwa_data['admin_link'] = $lwa_data['profile_link']; //Backward compatabiliy for customized themes
		$is_widget = ( isset($lwa_data['is_widget']) ) ? ($lwa_data['is_widget'] != false && $lwa_data['is_widget'] != "false") : true ;
		//Add template logic
		add_filter('site_url', array(&$this, 'template_link'));
		if ( array_key_exists($lwa_data['template'], $this->templates) ) {
			$this->template = $lwa_data['template'];
			//print js to include CSS dynamically
			if( file_exists($this->templates[$this->template]."/widget.css") ){
				$template_css_url = get_bloginfo('wpurl') .'/'. ltrim(str_replace(ABSPATH, '', $this->templates[$this->template]."/widget.css"), "/\\");
				?>
				<script type="text/javascript">
					jQuery(document).ready(function() {
						jQuery('head').append('<link rel="stylesheet" href="<?php echo $template_css_url ?>" type="text/css" />');
					});
				</script>
				<?php
			}
		}
		//Choose the widget content to display.
		if(is_user_logged_in()){
			//First check for custom templates or theme template default
			$template_loc = ($this->template) ? $this->templates[$this->template].'/widget_in.php' : locate_template( array('plugins/login-with-ajax/widget_in.php'));
			include ( $template_loc != '' ) ? $template_loc : 'widget/widget_in.php';
		}else{
			//First check for custom templates or theme template default
			$template_loc = ($this->template) ? $this->templates[$this->template].'/widget_out.php' : locate_template( array('plugins/login-with-ajax/widget_out.php'));
			include ( $template_loc != '' ) ? $template_loc : 'widget/widget_out.php';
		} 
		remove_filter('site_url', array(&$this, 'template_link'));
	}
	
	function shortcode($atts){
		$defaults = array( 'is_widget' => false, 'profile_link' => false );
		$atts = shortcode_atts($defaults, $atts);
		ob_start();
		$this->widget(array(), $atts );
		return ob_get_clean();
	}
	
	/*
	 * Auxillary Functions
	 */
	
	//Checks a directory for folders and populates the template file
	function find_templates($dir){	
		if (is_dir($dir)) {
		    if ($dh = opendir($dir)) {
		        while (($file = readdir($dh)) !== false) {
		            if(is_dir($dir . $file) && $file != '.' && $file != '..'){
		            	//Template dir found, add it to the template array
		            	$this->templates[$file] = path_join($dir, $file);
		            }
		        }
		        closedir($dh);
		    }
		}
	}
	
	//Add template link to the URL
	function template_link( $content ){
		if(strstr($content, '?')){
			$content .= '&template='.$this->template;
		}else{
			$content .= '?template='.$this->template;
		}
		return $content;
	}
	
	//PHP4 Safe JSON encoding
	function json_encode($array){
		if( !function_exists("json_encode") ){
			return json_encode($array);
		}else{
			return $this->array_to_json($array);
		}
	}
	//PHP4 Compatible json encoder function
	function array_to_json($array){
		//PHP4 Comapatability - This encodes the array into JSON. Thanks go to Andy - http://www.php.net/manual/en/function.json-encode.php#89908
		if( !is_array( $array ) ){
	        return false;
	    }
	    $associative = count( array_diff( array_keys($array), array_keys( array_keys( $array )) ));
	    if( $associative ){
	        $construct = array();
	        foreach( $array as $key => $value ){
	            // We first copy each key/value pair into a staging array,
	            // formatting each key and value properly as we go.
	            // Format the key:
	            if( is_numeric($key) ){
	                $key = "key_$key";
	            }
	            $key = "'".addslashes($key)."'";
	            // Format the value:
	            if( is_array( $value )){
	                $value = array_to_json( $value );
	            }else if( is_bool($value) ) {
	            	$value = ($value) ? "true" : "false";
	            }else if( !is_numeric( $value ) || is_string( $value ) ){
	                $value = "'".addslashes($value)."'";
	            }
	            // Add to staging array:
	            $construct[] = "$key: $value";
	        }
	        // Then we collapse the staging array into the JSON form:
	        $result = "{ " . implode( ", ", $construct ) . " }";
	    } else { // If the array is a vector (not associative):
	        $construct = array();
	        foreach( $array as $value ){
	            // Format the value:
	            if( is_array( $value )){
	                $value = array_to_json( $value );
	            } else if( !is_numeric( $value ) || is_string( $value ) ){
	                $value = "'".addslashes($value)."'";
	            }
	            // Add to staging array:
	            $construct[] = $value;
	        }
	        // Then we collapse the staging array into the JSON form:
	        $result = "[ " . implode( ", ", $construct ) . " ]";
	    }		
	    return $result;
	}
}
//Add translation
load_plugin_textdomain('login-with-ajax', "/wp-content/plugins/login-with-ajax/langs/");  

//Include admin file if needed
if(is_admin()){
	include_once('login-with-ajax-admin.php');
}
//Include widget
include_once('login-with-ajax-widget.php');

//Template Tag
function login_with_ajax($atts = ''){
	global $LoginWithAjax;
	$atts = shortcode_parse_atts($atts);
	echo $LoginWithAjax->shortcode($atts);
}

// Start plugin
global $LoginWithAjax; 
$LoginWithAjax = new LoginWithAjax();
?>