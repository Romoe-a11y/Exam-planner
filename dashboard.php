<?php
    require_once "includes/auth.php";
    require_once "includes/db.php";

    $user_id = $_SESSION["user_id"];
    $user_name = $_SESSION["user_name"] ?? "Student";

    $stmt = $pdo->prepare("SELECT * FROM modules WHERE user_id = :user_id ORDER BY exam_date ASC");
    $stmt->execute([
        "user_id" => $user_id
    ]);

    $modules = $stmt->fetchAll();
    $total_modules = count($modules);


    $average_progress = 0;
    $nearest_exam = "No modules yet";
    $hardest_module = "No hard module yet";

    if ($total_modules > 0) {
        $total_progress = 0;

        foreach ($modules as $module) {
            $total_progress += $module["progress"];

            if ($module["difficulty"] === "Hard" && $hardest_module === "No hard module yet") {
                $hardest_module = $module["module_name"];
            }
        }

        $average_progress = round($total_progress / $total_modules);
        $nearest_exam = $modules[0]["module_name"] . " - " . $modules[0]["exam_date"];
    }
?>

<?php require_once "includes/header.php"; ?>
<?php require_once "includes/nav.php"; ?>

<main>
    <h2>Student Dashboard</h2>
    <p>Welcome, <?php echo htmlspecialchars($user_name); ?>.</p>

    <section>
        <h3>Dashboard Summary</h3>
        <ul>
            <li>Total modules: <?php echo $total_modules; ?></li>
            <li>Nearest exam: <?php echo htmlspecialchars($nearest_exam); ?></li>
            <li>Most difficult module: <?php echo htmlspecialchars($hardest_module); ?></li>
            <li>Average progress: <?php echo $average_progress; ?>%</li>
        </ul>
    </section>

    <section>
        <h3>Quick Actions</h3>
        <ul>
            <li><a href="add_module.php">Add a new module</a></li>
            <li><a href="modules.php">View all modules</a></li>
            <li><a href="generate_plan.php">Generate AI revision plan</a></li>
        </ul>
    </section>
</main>

<?php require_once "includes/footer.php"; ?>