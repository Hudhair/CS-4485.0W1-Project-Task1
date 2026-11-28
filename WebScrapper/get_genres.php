<?php

require_once('download_page.php');
	
function get_genres_get_page($_page_path = NULL) {
	$page_path = $_page_path ?? $_GET['page'] ?? "artwiki/artist-by-genre.html";
	$page = get_page($page_path);

	$genres = get_genres_list($page);
	return $genres;
}

function get_genres_list($page) {
	$cursor = 0;
	$page_length = strlen($page);
	
	$genres = [];
	while (!($cursor === false) && $cursor < $page_length) {
		$cursor = strpos ($page, '<a target="_self"', $cursor);
		if ($cursor === false) continue;
			
		$cursor_length = strlen('</a>') + strpos($page, '</a>', $cursor) - $cursor;
		$link = substr($page, $cursor, $cursor_length);

		$genre_link = strpos($link, 'artists-by-genre');
		if ($genre_link === false) {
			$cursor += $cursor_length;
			continue;
		}
			
		$link_inner = strpos($link, "artists-by-genre/") + strlen("artists-by-genre/");
		$link_inner_length = strpos($link, '"', $link_inner) - $link_inner;
		$link_name = trim(substr($link, $link_inner, $link_inner_length));
			

		$link_inner = strpos($link, ">") + 1;
		$link_inner_length = strpos($link, "<", $link_inner) - $link_inner;
		$genre_name = trim(substr($link, $link_inner, $link_inner_length));
		
		if ($genre_name === 'Genres') {
			$cursor = strpos($page, '</a>', $cursor);
			continue;
		}

		$link_inner = strpos($link, "<sup>") + strlen("<sup>");
		$link_inner_length = strpos($link, "</sup>", $link_inner) - $link_inner;
		$artists = trim(substr($link, $link_inner, $link_inner_length));			
		
		$genre_template = ['link' => $link_name, 'name' => $genre_name, 'artists' => $artists];
		$genres[] = get_genres_create_links($genre_template);
		
		$cursor = strpos($page, '</a>', $cursor);
	}
	return $genres;
}

function get_genres_print_genres($genres) {
	foreach ($genres as $index => $genre) {
		echo sprintf('<p><a href="%s?genre=%s">%s</a>:<br/>', $_SERVER['SCRIPT_NAME'], $genre['link'], $genre['name']);
		echo sprintf("| External: %s<br/>| Internal: %s<br/>| Artists: %s</p>", $genre['external'], $genre['internal'], $genre['artists']);
	}
}

function get_genres_create_links($genre) {
	$genre['external'] = sprintf("https://www.wikiart.org/en/artists-by-genre/%s/text-list", $genre['link']);
	$genre['internal'] = sprintf('artwiki/genres/%s.html', $genre['link']);

	return $genre;
}

function get_genre_get_genre_page($genre) {
	$has_internal = file_exists($genre['internal']);
	$page = NULL;
	if (!$has_internal) {
		$page = get_page($genre['external']);
		save_page($genre['internal'], $page);
	} else {
		$page = get_page($genre['internal']);
	}

	$artists = get_genre_get_artists($page);
	return $artists;
}

function get_genre_get_artists($page) {
	$cursor = strpos($page, '<div class="masonry-text-view masonry-text-view-all">');
	$page_length = strlen($page);

	$artists = [];
	while (!($cursor === false) && $cursor < $page_length) {
		$artist = [];
		
		// Get Next Artists Block
		$link_type = 'href="/en/';

		$cursor = strpos($page, $link_type, $cursor);
		if ($cursor === false) break;
		$cursor += strlen($link_type);
		$cursor_length = strpos($page, '"', $cursor) - $cursor;
		$artist['link'] = trim(substr($page, $cursor, $cursor_length));

		if ($artist['link'] == 'Alphabet/a') break;
		
		$cursor = strpos($page, '>', $cursor);
		if ($cursor === false) break;
		$cursor += 1;
		$cursor_length = strpos($page, '<', $cursor) - $cursor;
		$artist['name'] = trim(substr($page, $cursor, $cursor_length));
	
		$cursor = strpos($page, ',', $cursor);
		if ($cursor === false) break;
		$cursor += 1;
		$cursor_length = strpos($page, '<', $cursor) - $cursor;
		$artist['nationality'] = trim(substr($page, $cursor, $cursor_length));

		$cursor = strpos($page, ',', $cursor);
		if ($cursor === false) break;
		$cursor += 1;
		$cursor_length = strpos($page, '<', $cursor) - $cursor;
		$artist['years'] = trim(substr($page, $cursor, $cursor_length));

		$cursor = strpos($page, ',', $cursor);
		if ($cursor === false) break;
		$cursor += 1;
		$cursor_length = strpos($page, 'artwork', $cursor) - $cursor;
		$artist['paintings'] = trim(substr($page, $cursor, $cursor_length));


		$artists[$artist['link']] = get_genre_create_artist_links($artist);

		$cursor = strpos($page, "</li>", $cursor);
	}
	return $artists;
}

function get_genre_create_artist_links($artist) {
	$artist['external'] = sprintf("https://www.wikiart.org/en/%s", $artist['link']);
	$artist['internal'] = sprintf('artwiki/%s/index.html', $artist['link']);

	return $artist;
}

function get_genre_download_artist($artist) {
	if (!file_exists($artist['internal']) ) {
		$page = get_page($artist['external']);
		save_page($artist['internal'], $page);
	}
}



function get_genre_print_artists($artists) {
	echo sprintf("<p>Found %s artists</p>", count($artists) );
	
	$goto = $_SERVER['SCRIPT_NAME'].'?genre='.$_GET['genre'];

	$keys = array_keys($artists);
	foreach ($keys as $index => $key) {
		$a = $artists[$key];
	
		echo '<p>Artists: '.$index.'<br/>';
		echo '| Name: <a href="'.$goto.'&artist='.$key.'" >'.$a['name'].'</a><br/>';
		echo '| Years: '.$a['years'].'<br/>';
		echo '| Paintings: '.$a['paintings'].'<br/>';
		echo '| External: '.$a['external'].'<br/>';
		echo '| Internal: '.$a['internal'].'<br/>';
	}
}



	if ($_SERVER['SCRIPT_NAME'] === "/ArtGallery/WebScrapper/get_genres.php") {
		echo "<title>Get Genres</title>";
		echo "<p>Genres</p>";
		
		$genres = get_genres_get_page();
		if (!isset($_GET['genre']) ) {
			get_genres_print_genres($genres);
			exit();
		}

		$query_genre = $_GET['genre'];
		$genre = NULL;
		foreach ($genres as $index => $value) {
			if ($value['link'] !== $query_genre)
				continue;
			$genre = $value;
			break;
		}
		
		$artists = get_genre_get_genre_page($genre);
		if (!isset($_GET['artist']) ) {
			echo sprintf('<p>Searching %s</p>', $genre['name']);
			get_genre_print_artists($artists);
			exit();
		}

		$artist_link = $_GET['artist'];
		get_genre_download_artist($artists[$artist_link]);
		
		$internal_link = $artists[$artist_link]['internal'];
		header("Location: get_artist.php?page=".$internal_link);

		

		
		

	}

?>