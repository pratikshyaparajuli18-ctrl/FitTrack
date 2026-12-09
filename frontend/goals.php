<?php
session_start();

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

if (empty($_SESSION["userkey"])) {
    http_response_code(403);
    exit("Please log in to add a goal.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="goals.css">
    <title>FitTrack - Add Fitness Goal</title>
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
            <h1>FitTrack Fitness Goals</h1>

            <p>
                Set a fitness goal and track your progress over time.
            </p>

            <form action="/actions.php?action=save-goal" method="POST">

                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                <label for="goal_type">Goal Type:</label>
                <select name="goal_type" id="goal_type" required>
                    <option value="">Select a goal</option>
                    <option value="Weight Loss">Weight Loss</option>
                    <option value="Muscle Gain">Muscle Gain</option>
                    <option value="Endurance">Endurance</option>
                </select>

                <p id="goal_help">
                    Select a goal to see an example.
                </p>

                <label for="target_value">Target Value:</label>
                <input type="number" name="target_value"
                       id="target_value" min="0.01"
                       step="0.01" required>

                <br><br>

                <label for="current_value">Current Value:</label>
                <input type="number" name="current_value"
                       id="current_value" min="0"
                       step="0.01" required>

                <br><br>

                <button type="submit">Save Goal</button>
            </form>

            <script>
                document.getElementById("goal_type").addEventListener("change", function() {
                    let help = document.getElementById("goal_help");

                    if (this.value === "Weight Loss") {
                        help.textContent = "Enter your target and current weight in kg. Example: target 70, current 76.";
                    } else if (this.value === "Muscle Gain") {
                        help.textContent = "Enter your target and current body weight in kg. Example: target 75, current 70.";
                    } else if (this.value === "Endurance") {
                        help.textContent = "Enter your target and current exercise duration in minutes. Example: target 30, current 15.";
                    } else {
                        help.textContent = "Select a goal to see an example.";
                    }
                });
            </script>
        </main>
    </div>
    <footer class="contact-footer" id="contact">
      <h2>Contact FitTrack</h2>
      <p>Have a question or suggestion? Get in touch.</p>
      <a href="mailto:contact@example.com">contact@example.com</a>
    </footer>
</body>
</html>
