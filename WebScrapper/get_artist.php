<?php

require_once("download_page.php");



$cursor = 0;


function get_article($_page_path = NULL, $random_download = 1) {
	$page_path = $_page_path ?? $_GET['page'] ?? "artwiki/edouard-manet/index.html";
	$page = get_page($page_path);

	if (strlen($page) == 0) {
		echo "<p>Page Download went wrong</p>";
	}

	$cursor_start = strpos($page, "<article ng-init=");
	$cursor_end = strpos($page, "</article>") + strlen("</article>");
	$cursor_length = $cursor_end - $cursor_start + strlen("</article>");

	$article = [];	
	$article['page'] = $page;
	$article["content"] = substr($page, $cursor_start, $cursor_length); 

	$article = get_article_artist($article);
	$article = get_article_year_birth($article);
	$article = get_article_year_death($article);
	$article = get_article_nationality($article);
	$article = get_article_paintings($article);
	$article = get_article_paintings_random_5($article);
	$article = get_article_paintings_download($article, $random_download);

	return $article;
}
function get_article_artist($article) {
	$cursor_start = strpos($article['content'], "<h3>") + strlen("<h3>");
	$cursor_end = strpos($article['content'], "</h3>");
	$cursor_length = $cursor_end - $cursor_start + strlen("</h3>");
	
	$artist = trim(substr($article['content'], $cursor_start, $cursor_end - $cursor_start));
	$first = strpos($artist, ' ');
	$artist_FirstName = trim(substr($artist, 0, $first));
	$artist_LastName = trim(substr($artist, $first + 1));

	$article['FirstName'] = htmlspecialchars($artist_FirstName);
	$article['LastName'] = htmlspecialchars($artist_LastName);
	return $article;
}
function get_article_year_birth($article) {
	$search_by = '<span itemprop=';
	$cursor_start = strpos($article['content'], $search_by) + strlen($search_by) + strlen('"birthDate" >');
	$cursor_end = strpos($article['content'], '</span>', $cursor_start);
	$cursor_length = $cursor_end - $cursor_start;

	$date = trim(substr($article['content'], $cursor_start, $cursor_length));
	if (ctype_digit($date)) {
		$article['year_birth'] = htmlspecialchars($date);
		return $article;
	}
	
	$dateObj = DateTime::createFromFormat('F j, Y', $date);
	if ($dateObj === false) return $article;
	$year = $dateObj->format("Y");
	
	$article['year_birth'] = htmlspecialchars($year);

	return $article;
}
function get_article_year_death($article) {
	$search_by = '<span itemprop=';
	$cursor = strpos($article['content'], 'Died');
	$cursor_start = strpos($article['content'], $search_by, $cursor) + strlen($search_by) + strlen('"deathDate" >');
	$cursor_end = strpos($article['content'], '</span>', $cursor_start);
	$cursor_length = $cursor_end - $cursor_start;

	$date = trim(substr($article['content'], $cursor_start, $cursor_length));
	if (ctype_digit($date) ) {
		$article['year_death'] = htmlspecialchars($date);
		return $article;
	}
	$dateObj = DateTime::createFromFormat('F j, Y', $date);
	if ($dateObj === false) return $article;
	$year = $dateObj->format("Y");
	
	$article['year_death'] = htmlspecialchars($year);

	return $article;
}
function get_article_nationality($article) {
	$cursor = strpos($article['content'], "Nation");
	$search_by = '<span itemprop=';
	$cursor_start = strpos($article['content'], $search_by, $cursor) + strlen($search_by) + strlen('"Nationality">');
	$cursor_end = strpos($article['content'], "</span>", $cursor_start);
	$cursor_length = $cursor_end - $cursor_start;


	$nation = substr($article['content'], $cursor_start, $cursor_length);
	$article['nationality'] = $nation;	

	return $article;
}

function get_article_paintings($article) {
	$cursor = strpos($article['page'], 'paintingsToDisplay');
	
	$paintings = [];
	
	$cursor_end = strpos($article['page'], '</ul>', $cursor);
	while ($cursor < $cursor_end) {
		$cursor = strpos($article['page'], '<li>', $cursor);
		if ($cursor === false) break;
		$cursor_length = strpos($article['page'], '</li>', $cursor) - $cursor + strlen('</li>');
		$html_painting = substr($article['page'], $cursor, $cursor_length);

		$painting = [];
		
		$p_cursor = strpos($html_painting, 'img-source="');
		if ($p_cursor === false) break;
		$p_cursor += strlen('img-source="');
		$p_cursor_length = strpos($html_painting, '"', $p_cursor) - $p_cursor;
		$p_src = substr($html_painting, $p_cursor, $p_cursor_length);
		if ($p_src[0] == '"' || $p_src[0] == "'")
			$p_src = substr($p_src, 1);
		if ($p_src[-1] == '"' || $p_src[-1] == "'")
			$p_src = substr($p_src, 0, -1);
		
		$p_cursor = strpos($html_painting, '<a href="', $p_cursor) + strlen('<a href="');
		$p_cursor_length = strpos($html_painting, '"', $p_cursor) - $p_cursor;
		$p_title = substr($html_painting, $p_cursor, $p_cursor_length);
		$p_title_array = explode('/', $p_title);
		$p_title = array_pop($p_title_array);
		$p_artist = array_pop($p_title_array);

		$p_cursor = strpos($html_painting, '>', $p_cursor) + 1;
		$p_cursor_length = strpos($html_painting, '<', $p_cursor) - $p_cursor;
		$p_title_name = substr($html_painting, $p_cursor, $p_cursor_length);

		$painting['external'] = $p_src;
		$painting['internal'] = sprintf('artwiki/%s/%s.jpg', $p_artist, $p_title);
		$painting['title'] = $p_title_name;
		$painting['artist'] = $p_artist;
		$paintings[] = $painting;		

		$cursor += $cursor_length; 
	}

	$article['paintings'] = $paintings;
	return $article;
}

function get_article_paintings_random_5($article) {
	$paintings = $article['paintings'];
	shuffle($paintings);
	$paintings = array_slice($paintings, 0, 5);
	$article['paintings'] = $paintings;
	
	return $article;
}

function get_article_paintings_download($article, $randomness=10) {
	// Download these paintings
	$paintings = $article['paintings'];
	$artist_name = sprintf("%s-%s", $article['FirstName'], $article['LastName']);

	foreach ($paintings as $index => $element) {
		$paintings[$index] = download_painting($element, $randomness);
	}
	
	$article['paintings'] = $paintings;
	return $article;
}


function download_painting($painting, $randomness=10) {
	$external_url = $painting['external'];
	$internal_url = $painting['internal'];
	
	if (!file_exists($internal_url) ) {
		// only retrieve externally
		if ($randomness === 0 || ( rand() % $randomness) != 0)
			return $painting; 

		$image = get_page($external_url);
		save_page($internal_url, $image);
	}

	$painting['internal_url'] = $internal_url;
	return $painting;

	

}

if ($_SERVER['SCRIPT_NAME'] == "/ArtGallery/WebScrapper/get_artist.php") {
	$article = get_article();

	echo sprintf("<p>Artist<br/>| First: %s<br/>| Last: %s<br/>", $article['FirstName'], $article['LastName'] );
	echo sprintf("| Birth Year: %s<br/>", $article['year_birth']);
	echo sprintf("| Death Year: %s<br/>", $article['year_death']);
	echo sprintf("| Nationality: %s<br/>", $article['nationality']);
	
	$artist_name = sprintf("%s-%s", $article['FirstName'], $article['LastName']);
	$paintings = $article['paintings'];
	shuffle($paintings);
	$paintings = array_slice($paintings, 0, 5); 

	foreach ($paintings as $index => $element) {
		echo sprintf("| Painting %s:<br/>", $index + 1);
		foreach ($element as $key => $value) {
			echo sprintf("| | %s: %s<br/>", $key, $value);
		}

		if (isset($paintings[$index]['internal_url']) )
			echo sprintf('<img src="%s" />', $paintings[$index]['internal_url']);
		echo "<br/>";
	}
	
	echo "</p>";
}



?>



