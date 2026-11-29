<?php
// Consistent navigation shared by the gallery pages.
function gallery_nav(): void { ?>
<div class="ui small horizontal link list page-links gallery-site-nav" aria-label="Art Gallery navigation">
  <a class="item" href="index.php">Home</a>
  <a class="item" href="artist.php">Artists</a>
  <a class="item" href="paintings.php">Paintings</a>
  <a class="item" href="genres.php">Genres</a>
  <a class="item" href="eras.php">Eras</a>
  <a class="item" href="galleries.php">Galleries</a>
  <a class="item" href="subjects.php">Subjects</a>
  <a class="item" href="art-painting-genres.php">Painting Genres</a>
  <a class="item" href="art-painting-subjects.php">Painting Subjects</a>
</div>
<?php }
function add_header(string $page): void { ?>
<div class="ui secondary segment">
  <h1>Art Gallery - <?= htmlspecialchars($page, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
  <?php gallery_nav(); ?>
</div>
<?php }
// For pages with local CSS rather than Semantic UI.
function gallery_nav_css(): void { ?>
<style>
.gallery-site-nav { display:flex; flex-wrap:wrap; gap:12px; margin:8px 0 20px; padding:12px 14px; background:#f3f4f5; border:1px solid #ddd; border-radius:5px; font:14px Arial,sans-serif; }
.gallery-site-nav a.item { color:#24618a; text-decoration:none; padding:3px 0; }
.gallery-site-nav a.item:hover { text-decoration:underline; }
</style>
<?php }
