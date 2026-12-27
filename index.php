<?php
require __DIR__ . '/connect.php';
require_once __DIR__ . '/functions.php';

$search  = trim($_GET['q'] ?? '');
$filter  = trim($_GET['filter'] ?? '');
$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$where  = [];
$params = [];

if ($search !== '') {
    $where[] = 'c.Title LIKE :search';
    $params['search'] = '%' . $search . '%';
}
if ($filter !== '') {
    $where[] = 'c.Levels = :filter';
    $params['filter'] = $filter;
}

$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$fromSql  = ' FROM Course c INNER JOIN Subject s ON c.SubjectID = s.SubjectID';

// the columns we need, renamed to short clear names
$columns = 'c.CourseID, c.Title AS CourseTitle, c.Description AS CourseDescription,
            c.ImageFile AS CourseImage, c.ImageAlt, s.SubjectName AS Subject,
            c.Levels AS Level, c.DurationWeeks AS Weeks';

// count the matching courses
$count = $pdo->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
$count->execute($params);
$totalRecords = (int) $count->fetchColumn();
$totalPages   = max(1, (int) ceil($totalRecords / $perPage));
$page         = min($page, $totalPages);
$offset       = ($page - 1) * $perPage;

// get only the courses for this page
$sql = 'SELECT ' . $columns . $fromSql . $whereSql
     . ' ORDER BY c.CourseID DESC LIMIT :limit OFFSET :offset';

$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();

// for the Beginner section and the sidebar
$stmt = $pdo->prepare('SELECT ' . $columns . $fromSql
                    . ' WHERE c.Levels = :level ORDER BY c.CourseID');
$stmt->execute(['level' => 'Beginner']);
$beginnerCourses = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT Title AS CourseTitle, DurationWeeks AS Weeks FROM Course ORDER BY CourseID');
$stmt->execute();
$allCourses = $stmt->fetchAll();
$totalWeeks = array_sum(array_column($allCourses, 'Weeks'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="GyanClick! A student learning resource platform with subjects, notes, video, audio and flashcards.">
  <title>GyanClick | Student Learning Resource Platform</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<a class="skip-link" href="#main">Skip to main content</a>

<div class="sheet">

  <!-- ===== HEADER + NAVIGATION ===== -->
  <header class="site-header">
    <div class="brand">
      <img class="brand-logo" src="logo.png" alt="GyanClick logo: an open book with a click cursor" width="64" height="64">
      <div class="brand-text">
        <h1 class="brand-name">GyanClick</h1>
        <p class="brand-tagline"><span lang="ne">ज्ञान</span> means knowledge. Click, learn, remember.</p>
      </div>
    </div>

    <nav class="tabs" aria-label="Main navigation">
      <ul>
        <li><a href="#home">Home</a></li>
        <li><a href="#subjects">Subjects</a></li>
        <li><a href="#notes">Study Notes</a></li>
        <li><a href="#media">Watch &amp; Listen</a></li>
        <li><a href="#recall">Recall Chits</a></li>
        <li><a href="#resources">Resources</a></li>
        <li><a href="add.php">Add Course</a></li>
      </ul>
    </nav>
  </header>

  <!-- ===== PAGE LAYOUT: MAIN + SIDEBAR ===== -->
  <div class="page">

    <main id="main" class="content">

      <!-- Home / hero -->
      <section id="home" class="hero">
        <div class="hero-text">
          <h2>Open your copy. Revise one chit at a time.</h2>
          <p>GyanClick is a free place for students to find subject guides, short notes, a video lesson, calm study music and flashcards that help you remember what you learn.</p>
          <ul class="hero-actions">
            <li><a class="btn btn-main" href="#recall">Try the chits</a></li>
            <li><a class="btn btn-plain" href="#subjects">See subjects</a></li>
          </ul>
        </div>
        <img class="hero-image" src="hero.png" alt="An open notebook on a desk with two flashcards and a click cursor floating above it" width="640" height="440">
      </section>

      <!-- Subjects: from the database -->
      <section id="subjects">
        <h2 class="section-title">Subjects</h2>
        <p class="section-intro">Pick a subject and start with the first module.</p>

        <form class="search-form" method="get" action="index.php#subjects">
          <input type="search" name="q" placeholder="Search title" aria-label="Search title"
                 value="<?= htmlspecialchars($search) ?>">
          <select name="filter" aria-label="Level">
            <option value="">All levels</option>
            <?php foreach (['Beginner', 'Intermediate', 'Advanced'] as $level): ?>
              <option value="<?= $level ?>" <?= $filter === $level ? 'selected' : '' ?>><?= $level ?></option>
            <?php endforeach; ?>
          </select>
          <button type="submit">Search</button>
          <a href="index.php#subjects">Reset</a>
        </form>

        <?php if (!$rows): ?>
          <p>No records found.</p>
        <?php endif; ?>

        <div class="subject-grid subject-grid-main">
          <?php foreach ($rows as $row): ?>
            <article class="subject-card">
              <?php if (!empty($row['CourseImage'])): ?>
                <img src="uploads/<?= rawurlencode($row['CourseImage']) ?>"
                     alt="<?= htmlspecialchars($row['ImageAlt'] ?? '') ?>" width="400" height="220">
              <?php endif; ?>
              <div class="subject-body">
                <h3><?= htmlspecialchars($row['CourseTitle']) ?></h3>
                <p><?= htmlspecialchars($row['CourseDescription']) ?></p>
                <p class="course-meta">
                  <span class="tag"><?= htmlspecialchars($row['Subject']) ?></span>
                  <span class="tag"><?= htmlspecialchars($row['Level']) ?></span>
                  <span class="tag"><?= formatDuration((int) $row['Weeks']) ?></span>
                </p>
                <p>
                  <a class="text-link" href="edit.php?id=<?= (int) $row['CourseID'] ?>">Edit</a> |
                  <a class="text-link" href="delete.php?id=<?= (int) $row['CourseID'] ?>">Delete</a>
                </p>
              </div>
            </article>
          <?php endforeach; ?>
        </div>

        <p class="pages">
          <?php
          for ($i = 1; $i <= $totalPages; $i++) {
              $linkParams = ['page' => $i];
              if ($search !== '') {
                  $linkParams['q'] = $search;
              }
              if ($filter !== '') {
                  $linkParams['filter'] = $filter;
              }
              $url = 'index.php?' . http_build_query($linkParams) . '#subjects';
              $current = $i === $page ? ' aria-current="page"' : '';
              echo '<a href="' . htmlspecialchars($url) . '"' . $current . '>' . $i . '</a> ';
          }
          ?>
        </p>
      </section>

      <!-- Beginner courses: from the database -->
      <section id="beginner">
        <h2 class="section-title">Beginner Courses</h2>
        <p class="section-intro">New to this? Start with these courses.</p>

        <div class="subject-grid">
          <?php foreach ($beginnerCourses as $course): ?>
            <article class="subject-card">
              <?php if (!empty($course['CourseImage'])): ?>
                <img src="uploads/<?= rawurlencode($course['CourseImage']) ?>"
                     alt="<?= htmlspecialchars($course['ImageAlt'] ?? '') ?>" width="400" height="220">
              <?php endif; ?>
              <div class="subject-body">
                <h3><?= htmlspecialchars($course['CourseTitle']) ?></h3>
                <p><?= htmlspecialchars($course['CourseDescription']) ?></p>
                <p class="course-meta">
                  <span class="tag"><?= htmlspecialchars($course['Subject']) ?></span>
                  <span class="tag"><?= htmlspecialchars($course['Level']) ?></span>
                  <span class="tag"><?= formatDuration((int) $course['Weeks']) ?></span>
                </p>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </section>

      <!-- Study notes -->
      <section id="notes">
        <h2 class="section-title">Study Notes</h2>
        <p class="section-intro">Short reads you can finish in one tea break.</p>

        <div class="notes-row">
          <article class="note">
            <h3>Binary in 5 minutes</h3>
            <p>Computers use only two digits: 0 and 1. Each place in a binary number is worth double the place on its right.</p>
            <ol>
              <li>Write the place values: 8, 4, 2, 1.</li>
              <li>Put 1 under every value you need, 0 under the rest.</li>
              <li>Add the values with a 1. For example, 1010 = 8 + 2 = 10.</li>
            </ol>
          </article>

          <article class="note">
            <h3>Write a good paragraph</h3>
            <p>A strong paragraph has one main idea and is easy to follow.</p>
            <ul>
              <li><strong>Topic sentence:</strong> say the main idea first.</li>
              <li><strong>Support:</strong> add two or three facts or examples.</li>
              <li><strong>Closing sentence:</strong> link back to the main idea.</li>
            </ul>
          </article>
        </div>

        <figure class="schedule">
          <img src="revision-schedule.png" alt="A timeline showing revision on day 1, 2, 4, 7 and 14 after first learning a topic" width="700" height="250">
          <figcaption>Figure 1: The spaced revision plan. Review a topic on days 1, 2, 4, 7 and 14 so it moves into long-term memory.</figcaption>
        </figure>
      </section>

      <!-- Video and audio -->
      <section id="media">
        <h2 class="section-title">Watch &amp; Listen</h2>
        <p class="section-intro">A 20-second video lesson and some calm music for your study desk.</p>

        <div class="media-row">
          <figure class="media-box">
            <video controls preload="metadata" poster="video-poster.jpg" width="640" height="360">
              <source src="revision-method.webm" type="video/webm">
              <source src="revision-method.mp4" type="video/mp4">
              Your browser does not support the video tag. <a href="revision-method.mp4">Download the video</a>.
            </video>
            <figcaption>Video: How to revise with chits in three steps.</figcaption>
          </figure>

          <article class="media-box audio-box">
            <h3>Calm study music</h3>
            <p>A slow piano-style tune made for reading and revising. Press play and keep the volume low.</p>
            <audio controls preload="none">
              <source src="calm-study.mp3" type="audio/mpeg">
              Your browser does not support the audio tag. <a href="calm-study.mp3">Download the audio</a>.
            </audio>
          </article>
        </div>
      </section>

      <!-- Flashcards -->
      <section id="recall">
        <h2 class="section-title">Recall Chits</h2>
        <p class="section-intro">Read the front, say your answer, then tap the chit to flip it. Tap again to flip back.</p>

        <div class="chits">

          <div class="chit">
            <input type="checkbox" id="chit1" class="chit-toggle">
            <label for="chit1" class="chit-label">
              <span class="chit-inner">
                <span class="chit-face chit-front">What does HTML stand for?</span>
                <span class="chit-face chit-back">HyperText Markup Language</span>
              </span>
            </label>
          </div>

          <div class="chit">
            <input type="checkbox" id="chit2" class="chit-toggle">
            <label for="chit2" class="chit-label">
              <span class="chit-inner">
                <span class="chit-face chit-front">Which CSS rule turns on Flexbox?</span>
                <span class="chit-face chit-back"><code>display: flex;</code> on the parent element</span>
              </span>
            </label>
          </div>

          <div class="chit">
            <input type="checkbox" id="chit3" class="chit-toggle">
            <label for="chit3" class="chit-label">
              <span class="chit-inner">
                <span class="chit-face chit-front">What is 2<sup>5</sup>?</span>
                <span class="chit-face chit-back">32 (2 × 2 × 2 × 2 × 2)</span>
              </span>
            </label>
          </div>

          <div class="chit">
            <input type="checkbox" id="chit4" class="chit-toggle">
            <label for="chit4" class="chit-label">
              <span class="chit-inner">
                <span class="chit-face chit-front">Write 10 in binary.</span>
                <span class="chit-face chit-back">1010 (8 + 2)</span>
              </span>
            </label>
          </div>

          <div class="chit">
            <input type="checkbox" id="chit5" class="chit-toggle">
            <label for="chit5" class="chit-label">
              <span class="chit-inner">
                <span class="chit-face chit-front">What do plants need for photosynthesis?</span>
                <span class="chit-face chit-back">Sunlight, water and carbon dioxide</span>
              </span>
            </label>
          </div>

          <div class="chit">
            <input type="checkbox" id="chit6" class="chit-toggle">
            <label for="chit6" class="chit-label">
              <span class="chit-inner">
                <span class="chit-face chit-front">What is the Nepali word for Mount Everest?</span>
                <span class="chit-face chit-back"><span lang="ne">सगरमाथा</span> (Sagarmatha)</span>
              </span>
            </label>
          </div>

        </div>
      </section>

      <!-- Resources -->
      <section id="resources">
        <h2 class="section-title">More Resources</h2>
        <p class="section-intro">Free websites that match what you learn here.</p>
        <ul class="resource-list">
          <li><a href="https://developer.mozilla.org/en-US/docs/Learn" target="_blank" rel="noopener noreferrer">MDN Learn Web Development</a><span>Clear guides for HTML, CSS and JavaScript.</span></li>
          <li><a href="https://css-tricks.com/snippets/css/a-guide-to-flexbox/" target="_blank" rel="noopener noreferrer">A Complete Guide to Flexbox</a><span>Pictures that explain every Flexbox property.</span></li>
          <li><a href="https://css-tricks.com/snippets/css/complete-guide-grid/" target="_blank" rel="noopener noreferrer">A Complete Guide to CSS Grid</a><span>The same style of guide, for Grid.</span></li>
          <li><a href="https://www.khanacademy.org/" target="_blank" rel="noopener noreferrer">Khan Academy</a><span>Free lessons in maths and science.</span></li>
        </ul>
      </section>

    </main>

    <!-- ===== SIDEBAR ===== -->
    <aside class="sidebar" aria-label="Notice board and tips">

      <section class="side-card notice">
        <h2>Notice board</h2>
        <ul>
          <li><strong>New:</strong> Six Recall Chits added.</li>
          <li><strong>Reminder:</strong> revise yesterday's topic before starting a new one.</li>
          <li><strong>Coming soon:</strong> more science notes.</li>
        </ul>
      </section>

      <section class="side-card">
        <h2>Course at a glance</h2>
        <ul class="glance">
          <?php foreach ($allCourses as $course): ?>
            <li><?= htmlspecialchars($course['CourseTitle']) ?> (<?= formatDuration((int) $course['Weeks']) ?>)</li>
          <?php endforeach; ?>
        </ul>
        <p class="total-time">Total study time: <?= formatDuration((int) $totalWeeks) ?></p>
      </section>

      <section class="side-card">
        <h2>Today's checklist</h2>
        <ul class="checklist">
          <li>Read one study note</li>
          <li>Flip all six chits</li>
          <li>Watch the video once</li>
          <li>Write three lines in your own words</li>
        </ul>
      </section>

      <section class="side-card tip">
        <h2>Study tip</h2>
        <p>Do not just read. Close the page and try to explain the topic to a friend. If you get stuck, that is the part to revise.</p>
      </section>

    </aside>

  </div>

  <!-- ===== FOOTER ===== -->
  <footer class="site-footer">
    <div class="footer-about">
      <h2>GyanClick</h2>
      <p>A student learning resource platform built for the students.</p>
    </div>
    <div>
      <h2>Jump to</h2>
      <ul>
        <li><a href="#subjects">Subjects</a></li>
        <li><a href="#notes">Study Notes</a></li>
        <li><a href="#recall">Recall Chits</a></li>
      </ul>
    </div>
    <div>
      <h2>Learn more</h2>
      <ul>
        <li><a href="#media">Watch &amp; Listen</a></li>
        <li><a href="#resources">Resources</a></li>
        <li><a href="#home">Back to top</a></li>
      </ul>
    </div>
    <p class="footer-note">&copy; 2026 GyanClick.</p>
  </footer>

</div>

</body>
</html>