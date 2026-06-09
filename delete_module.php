<?php
require_once "includes/auth.php";
require_once "includes/db.php";

$user_id = $_SESSION["user_id"];
$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id = $_POST["id"] ?? null;

    if ($id === null || !is_numeric($id) || $id <= 0) {
        header("Location: modules.php?error=invalid_id");
        exit;
    }

    $id = (int) $id;

    $stmt = $pdo->prepare("DELETE FROM modules WHERE id = :id AND user_id = :user_id");
    $stmt->execute([
        "id" => $id,
        "user_id" => $user_id
    ]);

    header("Location: modules.php?status=deleted");
    exit;
}

$id = $_GET["id"] ?? null;

if ($id === null || !is_numeric($id) || $id <= 0) {
    header("Location: modules.php?error=invalid_id");
    exit;
}

$id = (int) $id;

$stmt = $pdo->prepare("SELECT * FROM modules WHERE id = :id AND user_id = :user_id");
$stmt->execute([
    "id" => $id,
    "user_id" => $user_id
]);

$module = $stmt->fetch();

if (!$module) {
    header("Location: modules.php?error=not_found");
    exit;
}
?>

<?php require_once "includes/header.php"; ?>
<?php require_once "includes/nav.php"; ?>

<main>
    <h2>Delete Academic Module</h2>
    <p>Are you sure you want to delete this module?</p>

    <section>
        <h3>Module to Delete</h3>
        <p>Module: <?php echo htmlspecialchars($module["module_name"]); ?></p>
        <p>Teacher: <?php echo htmlspecialchars($module["teacher"] ?? ""); ?></p>
        <p>Exam date: <?php echo htmlspecialchars($module["exam_date"]); ?></p>

        <form action="delete_module.php" method="post">
            <input type="hidden" name="id" value="<?php echo $id; ?>">
            <p>
                <button type="submit">Yes, Delete Module</button>
                <a href="modules.php">Cancel</a>
            </p>
        </form>
    </section>
</main>

<?php require_once "includes/footer.php"; ?>
