<?php
session_start();

$userId = filter_var($_SESSION['userkey'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 2147483647],
]);
$loggedIn = $userId !== false;
$_SESSION['logged'] = $loggedIn;

if ($loggedIn) {
    $_SESSION['workout_csrf'] ??= bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['workout_csrf'] ?? '';
session_write_close();

if (isset($_GET['workouts'])) {
    require __DIR__ . '/../backend/workouts.php';
}
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <?php if ($loggedIn): ?>
    <meta name="workout-csrf" content="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>" />
    <?php endif; ?>
    <title>FitTrack</title>
    <link rel="stylesheet" href="styles.css" />
    <script src="background/background.js" defer></script>
    <script src="index.js" defer></script>
  </head>
  <body>
    <canvas id="background" data-shader="wave.glsl"></canvas>
    <div id="shader-error" hidden></div>

    <div class="page">
      <header class="banner">
        <nav class="menu">
          <a class="brand" href="/">FitTrack</a>
          <a href="/plans.php">Plans</a>
          <?php if ($loggedIn): ?>
          <a href="#workout-history">History</a>
          <a href="/view_goals.php">My Goals</a>
          <a href="/goals.php">Add Goal</a>
          <?php endif; ?>
          <a href="#contact">Contact</a>
          <div class="account-links">
            <?php if ($loggedIn): ?>
            <a href="/actions.php?action=sign-out">Log Out</a>
            <?php else: ?>
            <a href="/sign_in.php">Log In</a>
            <a href="/sign_up.php">Sign Up</a>
            <?php endif; ?>
          </div>
        </nav>
      </header>

      <main class="layout" id="main">
        <aside class="workout-sidebar">
          <h2>Workouts</h2>
          <nav class="workout-list" id="workout-list"></nav>
          <?php if ($loggedIn): ?>
          <button type="button" id="new-workout">New workout</button>
          <p class="muted" id="catalog-status" role="status" hidden></p>
          <?php endif; ?>
        </aside>

        <section class="right-pane">
          <div class="workout-controls">
            <div class="info">
              <h1 id="workout-name">Loading workouts…</h1>
              <p id="workout-info"></p>
            </div>
            <nav class="exercise-list" id="exercise-list"></nav>
            <?php if ($loggedIn): ?>
            <button type="button" id="log-workout">Log workout</button>
            <?php else: ?>
            <p class="muted">Log in to create and log workouts.</p>
            <?php endif; ?>
            <p class="muted" id="workout-status" role="status" hidden></p>
          </div>

          <div class="workout-preview" id="workout-preview">
            <h2 id="exercise-name">Exercise preview</h2>
            <div class="media" id="current-image"></div>
            <p class="exercise-details" id="exercise-info"></p>
          </div>
        </section>

        <?php if ($loggedIn): ?>
        <section class="history" id="workout-history">
          <h2>Workout history</h2>
          <p class="muted" id="history-status" role="status">Loading your history…</p>
          <ol id="history-list"></ol>
        </section>
        <?php endif; ?>
        <noscript>Enable JavaScript to browse workouts and view exercise images.</noscript>
      </main>
    </div>

    <?php if ($loggedIn): ?>
    <dialog id="create-dialog">
      <form id="create-form">
        <h2>New workout</h2>
        <fieldset class="dialog-fields">
          <label for="workout-label">Workout name</label>
          <input type="text" id="workout-label" name="name" maxlength="80" required autofocus />

          <label for="exercise-search">Find an exercise</label>
          <input type="search" id="exercise-search" />

          <label for="exercise-choice">Exercise</label>
          <div class="exercise-picker">
            <select id="exercise-choice"></select>
            <button class="secondary" type="button" id="add-exercise">Add</button>
          </div>

          <ol id="chosen-exercises"></ol>
        </fieldset>
        <p class="form-error" role="alert" hidden></p>
        <div class="dialog-actions">
          <button class="secondary" type="button" data-close>Cancel</button>
          <button type="submit" disabled>Save workout</button>
        </div>
      </form>
    </dialog>

    <dialog id="log-dialog">
      <form id="log-form">
        <h2>Log workout</h2>
        <p id="log-workout-name"></p>
        <fieldset class="dialog-fields">
          <label for="workout-date">Date completed</label>
          <input type="date" id="workout-date" name="completed_on" required autofocus />

          <label for="workout-notes">Notes (optional)</label>
          <textarea id="workout-notes" name="notes" rows="3" maxlength="500"></textarea>
        </fieldset>
        <p class="form-error" role="alert" hidden></p>
        <div class="dialog-actions">
          <button class="secondary" type="button" data-close>Cancel</button>
          <button type="submit">Save log</button>
        </div>
      </form>
    </dialog>
    <?php endif; ?>

    <footer class="contact-footer" id="contact">
      <h2>Contact FitTrack</h2>
      <p>Have a question or suggestion? Get in touch.</p>
      <a href="mailto:contact@example.com">contact@example.com</a>
    </footer>
  </body>
</html>
