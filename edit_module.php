<?php
require_once "includes/auth.php";
require_once "includes/db.php";

$user_id = $_SESSION["user_id"];
$id = $_GET["id"] ?? null;
$errors = [];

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

$module_name = $module["module_name"];
$teacher = $module["teacher"] ?? "";
$difficulty = $module["difficulty"];
$career_importance = $module["career_importance"];
$progress = $module["progress"];
$understanding_level = $module["understanding_level"];
$exam_date = $module["exam_date"];

$allowedDifficulties = ["Easy", "Medium", "Hard"];
$allowedLevels = ["Low", "Medium", "High"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $module_name = trim($_POST["module_name"] ?? "");
    $teacher = trim($_POST["teacher"] ?? "");
    $difficulty = $_POST["difficulty"] ?? "";
    $career_importance = $_POST["career_importance"] ?? "";
    $progress = $_POST["progress"] ?? "";
    $understanding_level = $_POST["understanding_level"] ?? "";
    $exam_date = $_POST["exam_date"] ?? "";

    if (empty($module_name)) {
        $errors[] = "Module name is required.";
    }

    if (empty($difficulty)) {
        $errors[] = "Difficulty is required.";
    } elseif (!in_array($difficulty, $allowedDifficulties, true)) {
        $errors[] = "Invalid difficulty.";
    }

    if (empty($career_importance)) {
        $errors[] = "Career importance is required.";
    } elseif (!in_array($career_importance, $allowedLevels, true)) {
        $errors[] = "Invalid career importance.";
    }

    if ($progress === "") {
        $errors[] = "Progress is required.";
    } elseif (!is_numeric($progress)) {
        $errors[] = "Progress must be a number.";
    } elseif ($progress < 0 || $progress > 100) {
        $errors[] = "Progress must be between 0 and 100.";
    }

    if (empty($understanding_level)) {
        $errors[] = "Understanding level is required.";
    } elseif (!in_array($understanding_level, $allowedLevels, true)) {
        $errors[] = "Invalid understanding level.";
    }

    if (empty($exam_date)) {
        $errors[] = "Exam date is required.";
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            "UPDATE modules
             SET module_name = :module_name,
                 teacher = :teacher,
                 difficulty = :difficulty,
                 career_importance = :career_importance,
                 progress = :progress,
                 understanding_level = :understanding_level,
                 exam_date = :exam_date
             WHERE id = :id AND user_id = :user_id"
        );

        $stmt->execute([
            "module_name" => $module_name,
            "teacher" => $teacher,
            "difficulty" => $difficulty,
            "career_importance" => $career_importance,
            "progress" => $progress,
            "understanding_level" => $understanding_level,
            "exam_date" => $exam_date,
            "id" => $id,
            "user_id" => $user_id
        ]);

        header("Location: modules.php?status=updated");
        exit;
    }
}
?>

<?php require_once "includes/header.php"; ?>
<?php require_once "includes/nav.php"; ?>

<main>
    <h2>Edit Academic Module</h2>
    <p>Update the selected module and save the changes.</p>

    <?php if (!empty($errors)): ?>
        <section>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <section>
        <form action="edit_module.php?id=<?php echo $id; ?>" method="post">
            <input type="hidden" name="id" value="<?php echo $id; ?>">

            <fieldset>
                <legend>Module Identity</legend>
                <p>
                    <label for="module_name">Module name</label>
                    <input id="module_name" name="module_name" type="text" value="<?php echo htmlspecialchars($module_name); ?>" required>
                </p>
                <p>
                    <label for="teacher">Teacher</label>
                    <input id="teacher" name="teacher" type="text" value="<?php echo htmlspecialchars($teacher); ?>">
                </p>
            </fieldset>

            <fieldset>
                <legend>Module Priority</legend>
                <p>
                    <label for="difficulty">Difficulty</label>
                    <select id="difficulty" name="difficulty" required>
                        <option value="Easy" <?php if ($difficulty === "Easy") echo "selected"; ?>>Easy</option>
                        <option value="Medium" <?php if ($difficulty === "Medium") echo "selected"; ?>>Medium</option>
                        <option value="Hard" <?php if ($difficulty === "Hard") echo "selected"; ?>>Hard</option>
                    </select>
                </p>
                <p>
                    <label for="career_importance">Career importance</label>
                    <select id="career_importance" name="career_importance" required>
                        <option value="Low" <?php if ($career_importance === "Low") echo "selected"; ?>>Low</option>
                        <option value="Medium" <?php if ($career_importance === "Medium") echo "selected"; ?>>Medium</option>
                        <option value="High" <?php if ($career_importance === "High") echo "selected"; ?>>High</option>
                    </select>
                </p>
                <p>
                    <label for="progress">Current progress</label>
                    <input id="progress" name="progress" type="number" min="0" max="100" value="<?php echo htmlspecialchars($progress); ?>" required>
                </p>
                <p>
                    <label for="understanding_level">Understanding level</label>
                    <select id="understanding_level" name="understanding_level" required>
                        <option value="Low" <?php if ($understanding_level === "Low") echo "selected"; ?>>Low</option>
                        <option value="Medium" <?php if ($understanding_level === "Medium") echo "selected"; ?>>Medium</option>
                        <option value="High" <?php if ($understanding_level === "High") echo "selected"; ?>>High</option>
                    </select>
                </p>
            </fieldset>

            <fieldset>
                <legend>Exam Information</legend>
                <p>
                    <label for="exam_date">Exam date</label>
                    <input id="exam_date" name="exam_date" type="date" value="<?php echo htmlspecialchars($exam_date); ?>" required>
                </p>
            </fieldset>

            <p>
                <button type="submit">Save Changes</button>
                <a href="modules.php">Cancel</a>
            </p>
        </form>
    </section>
</main>

<?php require_once "includes/footer.php"; ?>
