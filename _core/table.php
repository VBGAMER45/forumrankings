<?php


function CreateTableHeader($columns, $tableAction = '', $htmlPushCode = '', $TableName = 1,$usePost = false)
{
	global $context;
    static $tableLoaded = 0;
	
	$data = '<form action="' .$tableAction . '" name="frmTable' .  $TableName . '" ' . ($usePost == true ? ' method="post" ' : ''). ' id="frmTable' .  $TableName . '">
	<input type="hidden" name="action" value="" />
	';
	$data .= $htmlPushCode;
    
    

	$data .= '
	 <div class="table-responsive">';
	
    if ($tableLoaded == 0)
    {
	$data .= '
<script type="text/javascript">
triggerNav = 0;
function DoNav(theUrl)
{
  if(theUrl != "" && triggerNav != 1)
  	document.location.href = theUrl;
}
  
function DocheckAll(ref) {
  var chkAll = document.getElementById("checkAll");
  var checks = document.frmTable' .  $TableName . '.elements; 
  var boxLength = checks.length;
  var allChecked = false;
  var totalChecked = 0;
  if ( ref == 1 ) {
    if ( chkAll.checked == true ) {
      for ( i=0; i < boxLength; i++ ) {
        checks[i].checked = true;
      }
    }
    else {
      for ( i=0; i < boxLength; i++ ) {
        checks[i].checked = false;
      }
    }
  }
  else {
    for ( i=0; i < boxLength; i++ ) {
      if ( checks[i].checked == true ) {
        allChecked = true;
        continue;
      }
      else {
        allChecked = false;
        break;
      }
    }
    if ( allChecked == true ) {
      chkAll.checked = true;
    }
    else {
      chkAll.checked = false;
    }
  }
  for ( j=0; j < boxLength; j++ ) {
    if ( checks[j].checked == true ) {
      totalChecked++;
	}
  }
}
  
</script>
';
$tableLoaded = 1;
}

$data .= '
	


<table class="table table-striped table-bordered table-hover dataTable no-footer">
<thead>
<tr role="row">
';

$count = 0;
if (!empty($columns))
foreach($columns as $column)
{
	//<div class="yui-dt-liner" id="yui-dt0-th-liner"><span class="yui-dt-label">
	//	<input type="checkbox" name="checkAll" id="checkAll" onchange="DocheckAll(1);" /></span></div>
	
	if (isset($column['type']) && $column['type'] == 'checkbox')
	{
				$data .='<th colspan="1" rowspan="1">
		<span>
		<input type="checkbox" name="checkAll" id="checkAll" onchange="DocheckAll(1);" /></span></th>';

	}
	else 
	{
		
		$orderby = 'ASC';
		
		if (isset($_REQUEST['orderby']))
		{
			$orderby = $_REQUEST['orderby'];
			
			if ($orderby == 'ASC')
				$orderby = 'DESC';
			else 
				$orderby = 'ASC';
		}
        
        $parentExtra = '';
        if (isset($_REQUEST['parent']))
            $parentExtra = '&parent=' . $_REQUEST['parent'];
		
		
		$data .='<th class="' .(isset($column['sortkey']) ? 'sorting' : '') .' " colspan="1" rowspan="1">
		' . (isset($column['sortkey']) ? '<a href="?sortby=' . $column['sortkey'] . '&orderby=' . $orderby . $parentExtra . $context['tablesortextra'] . '" title="Click to sort ' . $orderby . '" >' . $column['title'] . '</a>' : $column['title']) .'
		</th>';
	}

$count++;


}

$data .= '</tr></thead>
<tbody style="" class="yui-dt-data" tabindex="0">
';


return $data;
}

function CreateTableRows($rows,$columns)
{
	global $context;
	
	$data = '';
	
	$style = 'even';
	
	foreach($rows as $row)
	{
		$data .= '<tr class="' . $style .'"  ' . (!empty($row['link']) ? ' onClick="DoNav(\'' . $row['link'] . '\');"': '') . '>' . "\n";
			
		$showCursor = false;
		
		if (!empty($row['link']))
			$showCursor = true;
		
		foreach($columns as $column)
		{
			if (empty($column['align']))
				$column['align']  = '';

			if (isset($column['type']) && $column['type'] == 'checkbox')
			{
		
			
				$data .= '<td onmouseover="javascript:triggerNav = 1" onmouseout="javascript:triggerNav = 0" class="" ' . ($showCursor == true ? 'style="cursor: pointer;" ' : '')  .'><div ' . ($column['align'] != '' ? ' style="text-align: ' . $column['align'] . ';" ' : '') . '>
<input type="checkbox" name="chckList[' . $row[$column['key']] .']" value="' . $row[$column['key']] .'" /></div></td>' . "\n";
		
			
			}
			else
				$data .= '<td ' . ($showCursor == true ? 'style="cursor: pointer;"' : '')  .'><div class=""' . ($column['align'] != '' ? ' style="text-align: ' . $column['align'] . ';" ' : '') . '>' . $row[$column['name']] .'</div></td>' . "\n";
		}
		
		
			$data .= '</tr>' . "\n";
		
		if ($style == 'even')
			$style = 'odd';
		else 
			$style = 'even';

	}
	
	return $data;
}

function CreateTableFooter()
{
	global $context;
	
	$data = '</tbody></table>
	';
	
	// Close <div class="yui-dt" id="complex">
	$data .= '</div></form>';
	
	return $data;
}

function CreatePaging($pageurl = '', $currentPage = 0, $numberOfRows = 0, $numberPerPage = 25)
{
	global $context;
	
	$data = '';
	
	$data .= '<div>
	 <div class="dataTables_paginate paging_simple_numbers">Pages:  
	';
	$data .= constructPageIndex($pageurl,$currentPage,$numberOfRows,$numberPerPage);
	
	$data  .= '</div>';
	

	// Handle rows per page
$data .= 'Rows Per Page: <select title="Rows per page" class="" onChange="DoNav(\'' . $pageurl . (substr_count($pageurl,'?') == 0 ? '?' : '&') . 'perpage=\'+this.options[this.selectedIndex].value);">
<option value="10" ' . ($numberPerPage == '10' ? ' selected="selected" ' : '') . '>10</option>
<option value="25" ' . ($numberPerPage == '25' ? ' selected="selected" ' : '') . '>25</option>
<option value="50" ' . ($numberPerPage == '50' ? ' selected="selected" ' : '') . '>50</option>
<option value="100" ' . ($numberPerPage == '100' ? ' selected="selected" ' : '') . '>100</option>
<option value="500" ' . ($numberPerPage == '500' ? ' selected="selected" ' : '') . '>500</option>
<option value="1000" ' . ($numberPerPage == '1000' ? ' selected="selected" ' : '') . '>1000</option>
</select>
';

$data .= 'Total Records: ' . $numberOfRows;

$data .= '</div>';

	return $data;
}


function constructPageIndex($base_url, &$start, $max_value, $num_per_page, $flexible_start = false)
{
	global $gallerySettings;

	// Save whether $start was less than 0 or not.
	$start_invalid = $start < 0;

	// Make sure $start is a proper variable - not less than 0.
	if ($start_invalid)
		$start = 0;
	// Not greater than the upper bound.
	elseif ($start >= $max_value)
		$start = max(0, (int) $max_value - (((int) $max_value % (int) $num_per_page) == 0 ? $num_per_page : ((int) $max_value % (int) $num_per_page)));
	// And it has to be a multiple of $num_per_page!
	else
		$start = max(0, (int) $start - ((int) $start % (int) $num_per_page));

	// Wireless will need the protocol on the URL somewhere.
	//if (WIRELESS)
		//$base_url .= ';' . WIRELESS_PROTOCOL;
		
	if (isset($_REQUEST['sortby']))
	{
		$base_url .= (substr_count($base_url,'?') == 0 ? '?' : '&') . 'sortby=' . $_REQUEST['sortby'] . '&orderby=' . $_REQUEST['orderby'];
		
        
        if (isset($_REQUEST['parent']))
            $base_url .= '&parent=' . $_REQUEST['parent'];
	}
	

	$base_link = ' <a href="' . ($flexible_start ? $base_url : strtr($base_url, array('%' => '%%')) . (substr_count($base_url,'?') == 0 ? '?' : '&') . 'start=%1$d&perpage=' .$num_per_page) . '">%2$s</a> ';

	$gallerySettings['compactTopicPagesEnable'] = 1;
	$gallerySettings['compactTopicPagesContiguous'] = 5;
	// Compact pages is off or on?
	if (empty($gallerySettings['compactTopicPagesEnable']))
	{
		// Show the left arrow.
		$pageindex = $start == 0 ? ' ' : sprintf($base_link, $start - $num_per_page, '&#171;');

		// Show all the pages.
		$display_page = 1;
		for ($counter = 0; $counter < $max_value; $counter += $num_per_page)
			$pageindex .= $start == $counter && !$start_invalid ? '<strong>' . $display_page++ . '</strong> ' : sprintf($base_link, $counter, $display_page++);

		// Show the right arrow.
		$display_page = ($start + $num_per_page) > $max_value ? $max_value : ($start + $num_per_page);
		if ($start != $counter - $max_value && !$start_invalid)
			$pageindex .= $display_page > $counter - $num_per_page ? ' ' : sprintf($base_link, $display_page, '&#187;');
	}
	else
	{
		// If they didn't enter an odd value, pretend they did.
		$PageContiguous = (int) ($gallerySettings['compactTopicPagesContiguous'] - ($gallerySettings['compactTopicPagesContiguous'] % 2)) / 2;

		// Show the first page. (>1< ... 6 7 [8] 9 10 ... 15)
		if ($start > $num_per_page * $PageContiguous)
			$pageindex = sprintf($base_link, 0, '1');
		else
			$pageindex = '';

		// Show the ... after the first page.  (1 >...< 6 7 [8] 9 10 ... 15)
		if ($start > $num_per_page * ($PageContiguous + 1))
			$pageindex .= '<span style="font-weight: bold;" onclick="' . htmlspecialchars('expandPages(this, ' . JavaScriptEscape($base_url . ';start=%1$d') . ', ' . $num_per_page . ', ' . ($start - $num_per_page * $PageContiguous) . ', ' . $num_per_page . ');') . '" onmouseover="this.style.cursor = \'pointer\';"> ... </span>';

		// Show the pages before the current one. (1 ... >6 7< [8] 9 10 ... 15)
		for ($nCont = $PageContiguous; $nCont >= 1; $nCont--)
			if ($start >= $num_per_page * $nCont)
			{
				$tmpStart = $start - $num_per_page * $nCont;
				$pageindex.= sprintf($base_link, $tmpStart, $tmpStart / $num_per_page + 1);
			}

		// Show the current page. (1 ... 6 7 >[8]< 9 10 ... 15)
		if (!$start_invalid)
			$pageindex .= '[<strong>' . ($start / $num_per_page + 1) . '</strong>] ';
		else
			$pageindex .= sprintf($base_link, $start, $start / $num_per_page + 1);

		// Show the pages after the current one... (1 ... 6 7 [8] >9 10< ... 15)
		$tmpMaxPages = (int) (($max_value - 1) / $num_per_page) * $num_per_page;
		for ($nCont = 1; $nCont <= $PageContiguous; $nCont++)
			if ($start + $num_per_page * $nCont <= $tmpMaxPages)
			{
				$tmpStart = $start + $num_per_page * $nCont;
				$pageindex .= sprintf($base_link, $tmpStart, $tmpStart / $num_per_page + 1);
			}

		// Show the '...' part near the end. (1 ... 6 7 [8] 9 10 >...< 15)
		if ($start + $num_per_page * ($PageContiguous + 1) < $tmpMaxPages)
			$pageindex .= '<span style="font-weight: bold;" onclick="expandPages(this, \'' . ($flexible_start ? strtr($base_url, array('\'' => '\\\'')) : strtr($base_url, array('%' => '%%', '\'' => '\\\'')) . ';start=%1$d') . '\', ' . ($start + $num_per_page * ($PageContiguous + 1)) . ', ' . $tmpMaxPages . ', ' . $num_per_page . ');" onmouseover="this.style.cursor=\'pointer\';"> ... </span>';

		// Show the last number in the list. (1 ... 6 7 [8] 9 10 ... >15<)
		if ($start + $num_per_page * $PageContiguous < $tmpMaxPages)
			$pageindex .= sprintf($base_link, $tmpMaxPages, $tmpMaxPages / $num_per_page + 1);
	}

	return $pageindex;
}
?>