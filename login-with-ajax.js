jQuery(document).ready( function($) {
 	//Oh well... I guess we have to use jQuery ... if you are a javascript developer, consider MooTools if you have a choice, it's great!
 	//Kudos to those that made the jQuery Form Plugin, which is used for the AJAX calls.
	//I'm biased, but form functionality already comes prepacked with MooTools :) 	
 	$('#LoginWithAjax_Form').ajaxForm({
        dataType: 'json',
        success: function(data){
			$('#LoginWithAjax_Loading').remove();
        	if(data.result == '1'){
				//Login Successful
        		if( $('#LoginWithAjax_Status').length > 0 ){
        			$('#LoginWithAjax_Status').attr('class','confirm').html("Login Successful, redirecting...");
        		}else{
        			$('<span id="LoginWithAjax_Status" class="confirm">Login Successful, redirecting...</span>').prependTo('#login-with-ajax');
        		}
				if(data.redirect == null){
					window.location.reload();
				}else{
					window.location = data.redirect;
				}
        	}else{
        		//Login Failed
        		//If there already is an error element, replace text contents, otherwise create a new one and insert it
        		if( $('#LoginWithAjax_Status').length > 0 ){
        			$('#LoginWithAjax_Status').attr('class','invalid').html(data.error);
        		}else{
        			$('<span id="LoginWithAjax_Status" class="invalid">'+data.error+'</span>').prependTo('#login-with-ajax');
        		}
        	}
        },
        error: function(XMLHttpRequest, textStatus, errorThrown){
			$('#LoginWithAjax_Loading').remove();
			//If there already is an error element, replace text contents, otherwise create a new one and insert it
			if( $('#LoginWithAjax_Status').length > 0 ){
				$('#LoginWithAjax_Status').attr('class','invalid').html('An error has occured. Please try again.');
			}else{
				$('<span id="LoginWithAjax_Status" class="invalid">An error has occured. Please try again.</span>').prependTo('#login-with-ajax');
			}
        },
		beforeSend: function(){
			$('<div id="LoginWithAjax_Loading"></div>').prependTo('#login-with-ajax');
		}
	});
	
});