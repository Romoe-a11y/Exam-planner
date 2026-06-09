<nav aria-label="Main navigation">
    <a href="index.php">Home</a>
    <?php if (isset($_SESSION["user_id"])): ?>
        <a href="dashboard.php">Dashboard</a>
        <a href="modules.php">Modules</a>
        <a href="add_module.php">Add Module</a>
        <a href="generate_plan.php">AI Plan</a>
        <a href="logout.php">Logout</a>
    <?php else: ?>
        <a href="register.php">Register</a>
        <a href="login.php">Login</a>
    <?php endif; ?>

</nav>