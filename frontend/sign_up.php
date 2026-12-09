<?php
	session_start();
?>

<!DOCTYPE html>
<html lang="en">
	<head>
		<meta="UTF-8">
		<title>FitTrack - Sign Up</title>

		<link href="styles.css" rel="stylesheet" />
		<script src="background/background.js" defer></script>
	</head>

	<body>
		<!-- create the form for submission -->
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

		<form action="/actions.php?action=sign-up" method="post">
			<fieldset>
				<h1>Sign Up</h1>
				<?php if (isset($_SESSION['retry2'])): ?>
					<p>That username is already taken. Choose another username or log in.</p>
					<?php unset($_SESSION['retry2']); ?>
				<?php endif; ?>
				<br></br>
				<label for="username">Username:</label>
				<input type="text" id="username" name="username"  minlength="8" required />
				<br></br>
				<label for="password">Password:</label>
				<input type="password" id="password" name="password" minlength="12" required />
				<br></br>
				<br></br>
				<button type="submit" name="submit">Sign Up</button>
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
