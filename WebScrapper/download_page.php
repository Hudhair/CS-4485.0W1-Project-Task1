<?php

$query = NULL;
function get_from_query($key) {
	global $query;
	if ($query == NULL) {
		parse_str($_SERVER['QUERY_STRING'], $query);
	}
	
	$value = $query[$key] ?? NULL;
	return $value;	
}

function get_page($page_path, $print=false) {
	$page = file_get_contents($page_path);
	if ($page === "false") {
		if ($print) echo "<p>Failed to retrieve Page</p";
		return;
	}
	if ($print) echo "<p>Page downloaded</p>";
	return $page;
}

function save_page($save_to, $content, $print=false) {
	save_page_create_dir($save_to);

	$response = file_put_contents($save_to, $content);
	if ($response === "false") {
		if ($print) echo "<p>Page failed to download</p>";
		return;
	}

	if ($print) echo sprintf("<p>Page downloaded: %d bytes</p>", $response);
}

function save_page_create_dir($save_to) {
	// Create directory to file
	// but not file itself as directory
	$dir_path = str_replace(['/','\\'], DIRECTORY_SEPARATOR, $save_to);
	$dirs = explode(DIRECTORY_SEPARATOR, $dir_path);
	if (strpos(end($dirs), '.') !== false)
		array_pop($dirs);
	$dir_path = implode(DIRECTORY_SEPARATOR, $dirs); 


	// Check if directory exists, if not create it
	if (!is_dir($dir_path)) {
		if (!mkdir($dir_path, 0777, true)) { // recursive creation
			trigger_error("Failed to create directory: $dir_path", E_USER_WARNING);
			return false;
        	}
    	}

}



if ($_SERVER['SCRIPT_NAME'] == "/ArtGallery/WebScrapper/download_page.php") {
	echo "<h2>Downloading Page:</h2>";
	$external_page = get_from_query("page");
	$save_to = get_from_query("save_to");
	
	$flag = true;
	if ($external_page == NULL && $save_to == NULL) {
		$external_page = "artwiki/edouard-manet/index.html";
		$save_to = "artwiki/edouard-manet/index.html";
	} else if ($external_page == NULL) {
		echo "<p>Add Query for external_page</p>";
		$flag = false;
	} else if ($save_to == NULL) {
		echo "<p>Add Query for Save_to</p>";
		$flag = false;
	}
	echo sprintf("<p>External Page:\t%s </p>", $external_page);
	echo sprintf("<p>Saving To:\t%s</p>", $save_to);
	
	if ($flag && $external_page != $save_to) { 
		$page = "Hello";
		$page = get_page($external_page);
		save_page($save_to, $page);
	}
	
}





?>


