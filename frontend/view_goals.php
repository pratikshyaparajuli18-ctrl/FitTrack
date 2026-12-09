<?php
require __DIR__ . '/../backend/list_goals.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="goals.css">
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">
    <title>FitTrack - My Goals</title>
</head>
<body>
    <div class="page">
        <header class="banner">
          <nav class="menu">
            <a class="brand" href="/">FitTrack</a>
            <a href="/plans.php">Plans</a>
            <?php if (!empty($_SESSION['userkey'])): ?>
            <a href="/#workout-history">History</a>
            <a href="/view_goals.php">My Goals</a>
            <a href="/goals.php">Add Goal</a>
            <?php endif; ?>
            <a href="#contact">Contact</a>
            <div class="account-links">
              <?php if (!empty($_SESSION['userkey'])): ?>
              <a href="/actions.php?action=sign-out">Log Out</a>
              <?php else: ?>
              <a href="/sign_in.php">Log In</a>
              <a href="/sign_up.php">Sign Up</a>
              <?php endif; ?>
            </div>
          </nav>
        </header>
        <main class="goal-content">
            <h1>My Fitness Goals</h1>

            <?php if (empty($goals)): ?>
                <p>No goals saved yet.</p>
            <?php else: ?>
                <table class="goals-table">
                    <tr>
                        <th>Goal Type</th>
                        <th>Target</th>
                        <th>Current</th>
                        <th>Status</th>
                        <th>Actions</th>
                        <th>Date Created</th>
                    </tr>

                    <?php foreach ($goals as $goal): ?>
                        <tr>
                            <td><?= htmlspecialchars($goal["goal_type"]) ?></td>
                            <td><?= htmlspecialchars($goal["target_value"]) ?></td>
                            <td>
                                <form action="/actions.php?action=update-goal" method="POST">
                                    <input type="hidden" name="csrf_token"
                                           value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="goal_id" value="<?= (int)$goal['goal_id'] ?>">
                                    <input type="number" name="current_value"
                                           value="<?= htmlspecialchars($goal['current_value']) ?>"
                                           min="0" step="0.01" required>
                                    <button type="submit">Update Progress</button>
                                </form>
                            </td>
                            <td><?= htmlspecialchars($goal["status"]) ?></td>
                            <td>
                                <form action="/actions.php?action=delete-goal" method="POST"
                                      onsubmit="return confirm('Are you sure you want to delete this goal?');">
                                    <input type="hidden" name="csrf_token"
                                           value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="goal_id" value="<?= (int)$goal['goal_id'] ?>">
                                    <button type="submit">Delete Goal</button>
                                </form>
                            </td>
                            <td><?= htmlspecialchars($goal["created_at"]) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
        </main>
    </div>
    <footer class="contact-footer" id="contact">
      <h2>Contact FitTrack</h2>
      <p>Have a question or suggestion? Get in touch.</p>
      <a href="mailto:contact@example.com">contact@example.com</a>
    </footer>
</body>
</html>
