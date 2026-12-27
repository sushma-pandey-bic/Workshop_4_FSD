<?php
require __DIR__ . '/connect.php';

$levels = ['Beginner', 'Intermediate', 'Advanced'];

// subjects for the drop-down list
$stmt = $pdo->prepare('SELECT SubjectID, SubjectName FROM Subject ORDER BY SubjectName');
$stmt->execute();
$subjects = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);   // [SubjectID => SubjectName]

$errors = [];
$title = $description = $subject = $weeks = $alt = '';
$level = 'Beginner';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $subject     = trim($_POST['subject'] ?? '');
    $level       = $_POST['level'] ?? '';
    $weeks       = trim($_POST['weeks'] ?? '');
    $alt         = trim($_POST['alt'] ?? '');

    // ----- check the fields -----
    if ($title === '' || mb_strlen($title) > 100) {
        $errors[] = 'Title is required (maximum 100 characters).';
    }
    if ($description === '' || mb_strlen($description) > 1000) {
        $errors[] = 'Description is required (maximum 1000 characters).';
    }
    if (!isset($subjects[$subject])) {
        $errors[] = 'Choose a subject from the list.';
    }
    if (mb_strlen($alt) > 255) {
        $errors[] = 'Image description is too long (maximum 255 characters).';
    }
    if (!in_array($level, $levels, true)) {
        $errors[] = 'Choose a level from the list.';
    }
    if (filter_var($weeks, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 52]]) === false) {
        $errors[] = 'Weeks must be a whole number from 1 to 52.';
    }

    // ----- image upload -----
    $maxSize = 2 * 1024 * 1024; // 2 MB
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    $imageFile = null;
    $imagePath = null;
    $mime      = null;
    $file      = $_FILES['file'] ?? null;

    if ($file !== null && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['size'] > $maxSize) {
            $errors[] = 'File is too large (maximum 2 MB).';
        } elseif ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The upload failed. Please try again.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime  = $finfo->file($file['tmp_name']);
            if (!isset($allowed[$mime])) {
                $errors[] = 'Only JPG, PNG or WEBP images are allowed.';
                $mime = null;
            }
        }
    }

    if (!$errors && $mime !== null) {
        $imageFile = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        $imagePath = __DIR__ . '/uploads/' . $imageFile;
        if (!move_uploaded_file($file['tmp_name'], $imagePath)) {
            $errors[] = 'The image could not be saved.';
            $imageFile = null;
            $imagePath = null;
        }
    }

    // ----- save -----
    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO Course (Title, Description, ImageFile, ImageAlt, Levels, DurationWeeks, SubjectID)
                 VALUES (:title, :description, :image, :alt, :level, :weeks, :subject)'
            );
            $stmt->execute([
                'title'       => $title,
                'description' => $description,
                'image'       => $imageFile, // NULL when no file was chosen
                'alt'         => $alt,
                'level'       => $level,
                'weeks'       => $weeks,
                'subject'     => $subject,
            ]);
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            if ($imagePath !== null && is_file($imagePath)) {
                unlink($imagePath);
            }
            error_log($e->getMessage());
            $errors[] = 'The record could not be saved. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Add Course | GyanClick</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<main class="sheet form-page">
  <h1 class="section-title">Add Course</h1>

  <?php if ($errors): ?>
    <ul class="errors">
      <?php foreach ($errors as $error): ?>
        <li><?= htmlspecialchars($error) ?></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <form class="course-form" method="post" enctype="multipart/form-data">
    <label for="title">Title</label>
    <input type="text" id="title" name="title" value="<?= htmlspecialchars($title) ?>">

    <label for="description">Description</label>
    <textarea id="description" name="description" rows="4"><?= htmlspecialchars($description) ?></textarea>

    <label for="subject">Subject</label>
    <select id="subject" name="subject">
      <?php foreach ($subjects as $subjectId => $subjectName): ?>
        <option value="<?= (int) $subjectId ?>" <?= (string) $subject === (string) $subjectId ? 'selected' : '' ?>><?= htmlspecialchars($subjectName) ?></option>
      <?php endforeach; ?>
    </select>

    <label for="level">Level</label>
    <select id="level" name="level">
      <?php foreach ($levels as $option): ?>
        <option value="<?= $option ?>" <?= $level === $option ? 'selected' : '' ?>><?= $option ?></option>
      <?php endforeach; ?>
    </select>

    <label for="weeks">Weeks</label>
    <input type="number" id="weeks" name="weeks" min="1" max="52" value="<?= htmlspecialchars($weeks) ?>">

    <label for="file">Image (JPG, PNG or WEBP, maximum 2 MB)</label>
    <input type="file" id="file" name="file" accept="image/jpeg,image/png,image/webp">

    <label for="alt">Image description (alt text)</label>
    <input type="text" id="alt" name="alt" value="<?= htmlspecialchars($alt) ?>">

    <button type="submit">Add</button>
    <a href="index.php">Cancel</a>
  </form>
</main>
</body>
</html>