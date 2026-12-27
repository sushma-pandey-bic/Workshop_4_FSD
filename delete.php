<?php
require __DIR__ . '/connect.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT Title, ImageFile FROM Course WHERE CourseID = :id');
$stmt->execute(['id' => $id]);
$record = $stmt->fetch();
if (!$record) {
    exit('Record not found.');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $del = $pdo->prepare('DELETE FROM Course WHERE CourseID = :id');
        $del->execute(['id' => $id]);

        if (!empty($record['ImageFile'])) {
            $path = __DIR__ . '/uploads/' . basename($record['ImageFile']);
            if (is_file($path)) {
                unlink($path);
            }
        }
        header('Location: index.php');
        exit;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $error = 'This course has resources or flashcards, so it cannot be deleted.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Delete Course | GyanClick</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<main class="sheet form-page">
  <h1 class="section-title">Delete Course</h1>

  <?php if ($error): ?>
    <p class="errors"><?= htmlspecialchars($error) ?></p>
  <?php endif; ?>

  <p class="section-intro">Are you sure you want to delete
    <strong><?= htmlspecialchars($record['Title']) ?></strong>?</p>

  <form class="course-form" method="post">
    <button type="submit">Yes, delete</button>
    <a href="index.php">Cancel</a>
  </form>
</main>
</body>
</html>