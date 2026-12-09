<?php
	session_start();
?>

<!DOCTYPE html>
<html lang="en">
	<head>
		<meta charset="UTF-8">
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<title>FitTrack - Log In Page</title>

		<link href="styles.css" rel="stylesheet" />
		<script src="background/background.js" defer></script>

	</head>

	<body>
		<canvas id="background" data-shader="wave.glsl"></canvas>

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

		<form action="/actions.php?action=sign-in" method="post">
			<fieldset>
				<h1>Log In</h1>
				<br>
				<label for="username">Username:</label>
				<input type="text" id="username" name="username" required />
				<br>
				<label for="password">Password:</label>
				<input type="password" id="password" name="password" required />
				<?php if (isset($_SESSION['retry'])): ?>
					<p>Invalid Log in information.</p>
				<?php unset($_SESSION['retry']); else: ?>
					<br>
				<?php endif; ?>
				<br>
				<button type="submit" name="submit">Log In</button>
			</fieldset>
		</form>
    </div>
    <footer class="contact-footer" id="contact">
      <h2>Contact FitTrack</h2>
      <p>Have a question or suggestion? Get in touch.</p>
      <a href="mailto:contact@example.com">contact@example.com</a>
    </footer>
	</body>
</html>
