<?php
require_once "includes/auth.php";
require_once "includes/db.php";

$user_id = $_SESSION["user_id"];

$stmt = $pdo->prepare("SELECT * FROM modules WHERE user_id = :user_id ORDER BY exam_date ASC");
$stmt->execute([
    "user_id" => $user_id
]);

$modules = $stmt->fetchAll();
?>

<?php require_once "includes/header.php"; ?>
<?php require_once "includes/nav.php"; ?>

<main>
    <h2>Your Academic Modules</h2>
    <p>These are the modules saved in your account.</p>

    <?php if (isset($_GET["status"])): ?>
        <section>
            <?php if ($_GET["status"] === "added"): ?>
                <p><strong>Module added successfully.</strong></p>
            <?php elseif ($_GET["status"] === "updated"): ?>
                <p><strong>Module updated successfully.</strong></p>
            <?php elseif ($_GET["status"] === "deleted"): ?>
                <p><strong>Module deleted successfully.</strong></p>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <section>
        <p><a href="add_module.php">Add a new module</a></p>

        <?php if (empty($modules)): ?>
            <p>No modules found. Add your first module.</p>
        <?php else: ?>
            <table>
                <caption>Registered Academic Modules</caption>
                <thead>
                    <tr>
                        <th scope="col">Module</th>
                        <th scope="col">Teacher</th>
                        <th scope="col">Difficulty</th>
                        <th scope="col">Career Importance</th>
                        <th scope="col">Progress</th>
                        <th scope="col">Understanding</th>
                        <th scope="col">Exam Date</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($modules as $module): ?>
                        <tr>
                            <th scope="row"><?php echo htmlspecialchars($module["module_name"]); ?></th>
                            <td><?php echo htmlspecialchars($module["teacher"] ?? ""); ?></td>
                            <td><?php echo htmlspecialchars($module["difficulty"]); ?></td>
                            <td><?php echo htmlspecialchars($module["career_importance"]); ?></td>
                            <td><?php echo htmlspecialchars($module["progress"]); ?>%</td>
                            <td><?php echo htmlspecialchars($module["understanding_level"]); ?></td>
                            <td><?php echo htmlspecialchars($module["exam_date"]); ?></td>
                            <td>
                                <a href="edit_module.php?id=<?php echo $module["id"]; ?>">Edit</a>
                                <a href="delete_module.php?id=<?php echo $module["id"]; ?>">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</main>

<?php require_once "includes/footer.php"; ?>