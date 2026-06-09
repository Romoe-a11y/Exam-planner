<?php require_once "includes/header.php"; ?>
<?php require_once "includes/nav.php"; ?>

<main>
    <section>
        <h2>Project Overview</h2>
        <p>This application helps students manage academic modules and prepare for exams with a personalized revision plan.</p>
    </section>

    <section>
        <h2>Main Features</h2>
        <ol>
            <li>Student registration and login.</li>
            <li>Add, view, edit, and delete academic modules.</li>
            <li>Track module difficulty, career importance, progress, understanding level, and exam date.</li>
            <li>Generate a personalized AI-powered 7-day revision plan.</li>
        </ol>
    </section>

    <section>
        <h2>Technologies Used</h2>
        <ul>
            <li>HTML5 for page structure and forms</li>
            <li>CSS3 for styling and responsive layout</li>
            <li>PHP for backend logic and form processing</li>
            <li>MySQL for storing users, modules, and plans</li>
            <li>PDO for secure database connection and prepared statements</li>
        </ul>
    </section>

    <section>
        <h2>Get Started</h2>
        <p><a href="register.php">Create an account</a></p>
        <p><a href="login.php">Log in</a></p>
    </section>
</main>

<?php require_once "includes/footer.php"; ?>