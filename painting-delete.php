<?php
require_once __DIR__ . '/auth-guard.php';
gallery_require_admin();

require_once __DIR__ . '/painting-common.php';
$db = painting_db();
$id = painting_id();
if ($id === null) { http_response_code(400); exit('Select a valid painting from paintings.php.'); }
$record = painting_find($db, $id);
if (!$record) { http_response_code(404); exit('Painting not found.'); }
$error = '';
$imagePath = null;
$quarantinePath = null;
$genres = painting_count($db, 'PaintingGenres', $id);
$subjects = painting_count($db, 'PaintingSubjects', $id);
$orders = painting_count($db, 'OrderDetails', $id);
$reviews = painting_count($db, 'Reviews', $id);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        painting_require_csrf();
        if ((string)($_POST['PaintingID'] ?? '') !== (string)$id) throw new RuntimeException('Painting ID mismatch.');
        // Check all artwork relationships again immediately before deletion.
        $db->beginTransaction();
        $rowStmt = $db->prepare('SELECT ImageFileName FROM Paintings WHERE PaintingID = ? FOR UPDATE');
        $rowStmt->execute([$id]);
        $current = $rowStmt->fetch(PDO::FETCH_ASSOC);
        if (!$current) throw new RuntimeException('Painting no longer exists.');

        $genres = painting_count($db, 'PaintingGenres', $id);
        $subjects = painting_count($db, 'PaintingSubjects', $id);
        $orders = painting_count($db, 'OrderDetails', $id);
        $reviews = painting_count($db, 'Reviews', $id);
        if ($genres || $subjects || $orders || $reviews) {
            throw new RuntimeException("Cannot delete painting #$id: linked records exist ($genres genre, $subjects subject, $orders order, $reviews review). Remove those relationships first.");
        }

        // An image is removed only when no other painting uses its filename.
        // This applies equally to built-in artwork and uploaded images.
        $filename = (string)($current['ImageFileName'] ?? '');
        $sharedImage = false;
        if ($filename !== '') {
            $sharedStmt = $db->prepare('SELECT COUNT(*) FROM Paintings WHERE ImageFileName = ? AND PaintingID <> ?');
            $sharedStmt->execute([$filename, $id]);
            $sharedImage = (int)$sharedStmt->fetchColumn() > 0;
        }
        $imagePath = null;
        if (!$sharedImage && preg_match('/^[a-zA-Z0-9_-]+$/D', $filename)) {
            $imagePath = __DIR__ . '/images/art/works/square-medium/' . $filename . '.jpg';
        }

        // Move image out of the public filename before committing. If SQL deletion
        // fails, the catch below restores the image and rolls back the database.
        if ($imagePath !== null && is_file($imagePath)) {
            $quarantinePath = dirname($imagePath) . '/.deleting-' . bin2hex(random_bytes(16)) . '.jpg';
            if (!rename($imagePath, $quarantinePath)) {
                throw new RuntimeException('Could not move the painting image for deletion. Database record was not deleted.');
            }
        }

        $stmt = $db->prepare('DELETE FROM Paintings WHERE PaintingID = ?');
        $stmt->execute([$id]);
        if ($stmt->rowCount() !== 1) throw new RuntimeException('Painting no longer exists.');
        $db->commit();

        $notice = 'Painting deleted successfully.';
        if ($sharedImage) {
            $notice .= ' Image retained because another painting references the same filename.';
        } elseif ($quarantinePath !== null && !unlink($quarantinePath)) {
            $notice .= ' Image could not be permanently removed; ask an administrator to remove the hidden .deleting- image from the artwork folder.';
        }
        $_SESSION['paintings_notice'] = $notice;
        header('Location: paintings.php'); exit;
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        if ($quarantinePath !== null && is_file($quarantinePath) && $imagePath !== null) {
            if (!rename($quarantinePath, $imagePath)) {
                error_log('CRITICAL: Restore artwork image manually: ' . $quarantinePath . ' -> ' . $imagePath);
            }
        }
        $error = painting_error($e);
    }
}
painting_header('Delete Painting');
?>
<div class="ui segment">
<h2 class="ui header">Delete Painting #<?= (int)$id ?></h2>
<p><strong>Title:</strong> <?= painting_h($record['Title']) ?></p>
<p><strong>Artist:</strong> <?= painting_h(trim(($record['FirstName'] ?? '') . ' ' . ($record['LastName'] ?? '')) ?: 'Not assigned') ?></p>
<?php if ($error): ?><div class="ui negative message"><?= painting_h($error) ?></div><?php endif; ?>
<?php if ($genres || $subjects || $orders || $reviews): ?>
<div class="ui warning message">This painting cannot be deleted while it has linked records: <?= (int)$genres ?> painting-genre, <?= (int)$subjects ?> painting-subject, <?= (int)$orders ?> order and <?= (int)$reviews ?> review relationship(s). Remove those records first.</div>
<a class="ui button" href="<?= painting_url($id) ?>">Back to Painting</a>
<?php else: ?>
<p>Are you sure you want to permanently delete this painting? This also permanently deletes its JPEG image if no other painting references the same filename. This cannot be undone.</p>
<form class="ui form" method="post" action="painting-delete.php?id=<?= (int)$id ?>" onsubmit="return confirm('Permanently delete this painting?');">
<input type="hidden" name="csrf" value="<?= painting_h($_SESSION['paintings_csrf']) ?>">
<input type="hidden" name="PaintingID" value="<?= (int)$id ?>">
<button type="submit" class="ui red button">Confirm Delete</button>
<a class="ui button" href="<?= painting_url($id) ?>">Cancel</a>
</form>
<?php endif; ?>
</div>
<?php painting_footer(); ?>
