<?php

function BuildToolBar($buttons, $toolBarId = 'toolbar')
{
	global $smarty;
    
    $toolbarCode = "";
   	foreach($buttons as $button)
	{
    
        if ($button['type'] == 'link')
        {
            $toolbarCode .= '<a href="' . $button['href'] . '" class="btn btn-primary">' . $button['title'] . '</a>';
            
        }
        
      	 if ($button['type'] == 'menu' || $button['type'] == 'split')
		 {
		  
          }
    }
    
    if (!empty($toolbarCode))
        $toolbarCode .= '<br><br>';
    
    
    
   	$smarty->assign("TOOLBAR",$toolbarCode);
    
    
    
    
    return;
    
    
	
	// Button Types
	// push,link,split,meunu
	// Notes both menu and split take menus
	// End types
	
	$tableCode = '';
	$hidePushList = '';
	
	$buttonCount = 1;
	
	$javascriptCode = '<script type="text/javascript">
  YAHOO.example.init = function () {
        YAHOO.util.Event.onContentReady("content", function() {
        
        
        ';
	

	foreach($buttons as $button)
	{
		 if ($button['type'] == 'menu' || $button['type'] == 'split')
		 {
		 	$javascriptCode .= 'var btnMenu' . $buttonCount .' = [
		 	';
		 	
  			$menuItemCount = 0;
		 	foreach($button['menus'] as $menu)
		 	{
		 		if ($menuItemCount != 0)
		 			$javascriptCode .= ',';
		 			
		 		$javascriptCode .= '
		 		{ text: "' . $menu['title'] . '", value: "' . $menu['value'] . '", id: "' . $menu['id'] . '" }';
		 		$menuItemCount++;
		 	}
		 	$javascriptCode .= '];
		 	';
		 }
		
		
		
		$javascriptCode .= ' 
		var oButton' . $buttonCount . ' = new YAHOO.widget.Button({
		
		';
		
		 $javascriptCode .= '
		    id: "button_' . $buttonCount . '",
		    type: "' . $button['type'] . '",
		    label: "' . $button['title'] . '",
		    container: "' . $toolBarId . '"';
		 
		if ($button['type'] == 'link')
		 	$javascriptCode .= ',
		    href: "' . $button['href'] . '"';
		 
		 if ($button['type'] == 'menu' || $button['type'] == 'split')
		 	$javascriptCode .= ',
		    menu: btnMenu' . $buttonCount;
		
		$javascriptCode .= '
		});
		';
		
		// Create the menu code!!!
		 if ($button['type'] == 'menu' || $button['type'] == 'split')
		 {
		 	
		 	/*
		 	$javascriptCode .= 'var btnMenu' . $buttonCount .' = [
		 	';
		 	
  			$menuItemCount = 0;
		 	foreach($button['menus'] as $menu)
		 	{
		 		if ($menuItemCount != 0)
		 			$javascriptCode .= ',';
		 			
		 		$javascriptCode .= '
		 		{ text: "' . $menu['title'] . '", value: "' . $menu['value'] . '", id: "' . $menu['id'] . '" }';
		 		$menuItemCount++;
		 	}
		 	$javascriptCode .= '];
		 	';
		 	*/
		 	
		 	$javascriptCode .= '
		 		var onbtnMenu' . $buttonCount .'Click = function (p_sType, p_aArgs) {

			var oEvent = p_aArgs[0],	//	DOM event

				oMenuItem = p_aArgs[1];	//	MenuItem instance that was the
										//	target of the event

			if (oMenuItem) {
			
			
				//alert("[MenuItem Properties] text: " +
				//			oMenuItem.cfg.getProperty("text") + ", value: " +
				//			oMenuItem.value);
				
			';	
				
		 if ($button['type'] == 'menu' || $button['type'] == 'split')
		 {
		 	
  			$menuItemCount = 0;
		 	foreach($button['menus'] as $menu)
		 	{
		 		
		 		$javascriptCode .= '
		 		if (oMenuItem.value == "' . $menu['value'] . '")
		 		{
		 			' . $menu['code'] . '
		 		}
		 		
		 		';
		 			

		 	}
		 
		 }
				
	$javascriptCode .= '			
			}

		};

		//	Add a "click" event listener for the Buttons Menu
		oButton' . $buttonCount . '.getMenu().subscribe("click", onbtnMenu' . $buttonCount .'Click);
		 	';
		 	
		 }
		 if ($button['type'] == 'push')
		 {
		 	$javascriptCode .= '
		 	function oButton' . $buttonCount . 'Click(p_oEvent) 
		 	{
				
		 		 var myAction = document.frmTable1.action; 

  				 myAction.value = "' . $button['action']  . '";
  				  ' . (!empty($button['dialog']) ? 'YAHOO.example.simpledialog' . $buttonCount .'.show();'  : '') . '
		 	
  				 ' . (!empty($button['javacode']) ? $button['javacode']  : 'HideAllPush();
  				
  				var myPush' . $buttonCount .' = document.getElementById("pushDisplay' . $buttonCount .'"); 
		 		myPush' . $buttonCount .'.style.display = "block";
		 
  				

  		
  				 ')  . '
			}

		oButton' . $buttonCount . '.on("click", oButton' . $buttonCount . 'Click);
';
		 	
		 if (!empty($button['dialog']))	
		  $javascriptCode .= '
		  // Define various event handlers for Dialog
	var handleYes' . $buttonCount . ' = function() {
		document.frmTable1.submit();
		this.hide();
	};
	var handleNo' . $buttonCount . ' = function() {
		this.hide();
	};

	// Instantiate the Dialog
	YAHOO.example.simpledialog' . $buttonCount . ' = new YAHOO.widget.SimpleDialog("simpledialog' . $buttonCount . '", 
																			 { width: "300px",
																			   fixedcenter: true,
																			   visible: false,
																			   draggable: false,
																			   close: true,
																			   text: "' . (!empty($button['dialogbody']) ? $button['dialogbody'] : 'Do you want to continue?') .'",
																			   icon: YAHOO.widget.SimpleDialog.ICON_HELP,
																			   constraintoviewport: true,
																			   buttons: [ { text:"Yes", handler:handleYes' . $buttonCount . ', isDefault:true },
																						  { text:"No",  handler:handleNo' . $buttonCount . ' } ]
																			 } );
	YAHOO.example.simpledialog' . $buttonCount . '.setHeader("' . (!empty($button['dialogtitle']) ? $button['dialogtitle'] : 'Are you sure?') .'");
	
	// Render the Dialog
	YAHOO.example.simpledialog' . $buttonCount . '.render("content");

		  
		  ';
		 	
		 	
		 	if (empty($button['dialog']))
		 	$hidePushList .= '
		 	var myHide' . $buttonCount .' = document.getElementById("pushDisplay' . $buttonCount .'"); 
		 	myHide' . $buttonCount .'.style.display = "none";
		 	
		 	';
		 	
		 	$tableCode .= '
		 	<div style="display: none;" id="pushDisplay' . $buttonCount .'">
		 	' . $button['htmlcode'] . '
		 	</div>
		 	';
		 	
		 }
		 
		
		$buttonCount++;
	}

	$javascriptCode .= '
	function HideAllPush()
	{

	 ' . $hidePushList . '
	}
	
	';
	
		$javascriptCode .= '
		});
 } ();

 
		</script>';
	
	
	$smarty->assign("TOOLJAVACODE",$javascriptCode);
	$smarty->assign("TOOLBAR",'<div id="' . $toolBarId . '"></div><br />');

	return $tableCode;
}

?>