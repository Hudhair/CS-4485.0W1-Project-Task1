<?php
  require_once('auth-guard.php');
  gallery_require_login();
  require_once("config.php");
  require_once('header.php');
  require_once('art-sql.php');

  require_once('genres-links.php');
  require_once('genre-edit.php');

  // Server-side permission check, not just hidden buttons.
  if (isset($_GET['add']) || isset($_GET['edit']) || isset($_GET['delete']) || $_SERVER['REQUEST_METHOD'] === 'POST') {
    gallery_require_admin();
  }


/*
 Displays the list of artist links on the left-side of page
*/
function link_genres() {
	$sql_statement = "select * from genres order by GenreName desc";
	$result = sql_execute($sql_statement);
	while ($row = $result->fetch()) {
            $id = $row['GenreID'];
            $goto = $_SERVER['SCRIPT_NAME'].'?id='.$id;
            $classes = 'item';
            if (isset($_GET['id']) && $_GET['id'] == $id)
              $classes .= ' active';
            $content = $row['GenreName'];

            $format = '<a href="%s" class="%s">%s</a>';
            echo sprintf($format, $goto, $classes, $content);
         }
}

function print_genre() {
  $id = $_GET['id'];
  $row = sql_get_genre($id);

  if (empty($row))
    return;

  $name = $row['GenreName'];
  $desc = $row['Description'];
  $link = $row['Link'];
    
  $format = '<div class="item"><div class="content"><h4 class="header">[%s] %s</h4>
      <div class="description">
       <p><strong>Description: </strong>%s</p>
       <p><strong>Link: </strong>%s</p>
      </div>
     </div>
    </div>';
    
    echo sprintf($format,$id, $name, htmlspecialchars_decode($desc), $link);
}


function form_delete_genre() {
  if (!gallery_is_admin()) return;
  $id = $_GET['id'];
  $sql_statement = sprintf('select * from Genres where GenreID=%s;',$id);
  $result = sql_execute($sql_statement);

  $row = $result->fetch();
  if (empty($row))
    return;

  $name = $row['GenreName'];
  $output = '<div class="item"><a href="%s?id=%s&delete=1" class="ui button">Delete %s</a></div>';
  $goto = $_SERVER['SCRIPT_NAME'];
  echo sprintf($output, $goto, $id, $name);
  }

function form_add_genre() {
  if (!gallery_is_admin()) return;
  $goto = $_SERVER['SCRIPT_NAME'] . '?';
  if (isset($_GET['id']) )
    $goto .= 'id='.$_GET['id'].'&';
  $goto .= 'add=1';

  $output = '<div class="item"><h4 class="header">--- Add a Genre ---</h4>
   <form action="%s" method="post">
    <label for="GenreName"><strong>Name: </strong></label>
    <input type="text" id="GenreName" name="GenreName"><br/>
    <label for="Description"><strong>Description: </strong></label>
    <input type="text" id="Description" name="Description"><br/>
    <label for="Link"><strong>Link: </strong></label>
    <input type="text" id="Link" name="Link"><br/><br/>
    <input class="ui button" type="submit" value="Submit">
   </form></div>';
   echo sprintf($output, $goto);
}


function add_genre() {
  if (isset($_GET['add']) || (isset($_POST['GenreName']) && $_SERVER['REQUEST_METHOD'] === 'POST')) gallery_require_admin();
  
// GenreName cannot be null
  if (!isset($_GET['add']) || !isset($_POST['GenreName']) || trim($_POST['GenreName']) == '') 
    return;
  $name = '"'.trim($_POST['GenreName']).'"';
  $desc = 'null';
  $link = 'null'; 
  if (isset($_POST['Description']) && trim($_POST['Description']) != '')
    $desc = '"'.trim($_POST['Description']).'"';
  if (isset($_POST['Link']) && trim($_POST['Link']) != '')
    $link = '"'.trim($_POST['Link']).'"';

  $sql_statement = sprintf('insert into genres (GenreName, Description, Link) values (%s, %s, %s);', $name, $desc, $link);
  $result = sql_execute($sql_statement);
}

function delete_genre() {
  if (!isset($_GET['delete'])) return;
  gallery_require_admin();

  $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
  if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid genre ID.');
  }

  $db = sql_connect();
  try {
    $db->beginTransaction();
    $exists = $db->prepare('SELECT GenreID FROM Genres WHERE GenreID = ? FOR UPDATE');
    $exists->execute([$id]);
    if (!$exists->fetchColumn()) {
      throw new RuntimeException('Genre not found.');
    }
    $links = $db->prepare('SELECT COUNT(*) FROM PaintingGenres WHERE GenreID = ?');
    $links->execute([$id]);
    $count = (int) $links->fetchColumn();
    if ($count > 0) {
      throw new RuntimeException("Cannot delete genre: $count painting-genre relationship(s) exist. Remove the relationships first.");
    }
    $stmt = $db->prepare('DELETE FROM Genres WHERE GenreID = ?');
    $stmt->execute([$id]);
    if ($stmt->rowCount() !== 1) throw new RuntimeException('Genre could not be deleted.');
    $db->commit();
    header('Location: genres.php');
    exit;
  } catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    http_response_code(409);
    exit(htmlspecialchars($e->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . ' <a href="genres.php">Back to genres</a>');
  }
}

 add_genre();
 genre_edit();
 delete_genre();
 
?>
<!DOCTYPE html>
<html>
<head>
   <meta charset="utf-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Art Gallery - Genres</title>
   <link href="semantic/semantic.css" rel="stylesheet"> 
</head>
<body>
   <main class="ui container">
	<?php add_header('Genres'); ?>
      <div class="ui segment">
         <?php if (gallery_is_admin()): ?>
         <div class="ui segment">
           <?php form_add_genre(); ?>
         </div>
         <?php endif; ?>
         <div class="ui grid">
           <div class="four wide column">
              <div class="ui link list">
                 <?php genres_links(); ?>
              </div>
           </div>
           <div class="twelve wide column">
              <div class="ui items">
                <?php 
  if (isset($_GET['id']) ) {
    print_genre();
    if (gallery_is_admin()) {
      genre_edit_form();
      form_delete_genre();
    }
  }
 ?>
              </div>
           </div>
         </div>
      </div>
   </main>

</body>
</html>