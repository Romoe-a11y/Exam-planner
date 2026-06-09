<?php
    session_start();

    require_once "includes/db.php";

    $email = "";
    $password = "";

    $errors = [];

    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $email = trim($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";

        if (empty($email)) {
            $errors[] = "Email is required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Email is invalid.";
        }

        if (empty($password)) {
            $errors[] = "Password is required.";
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare("SELECT id, name, password FROM users WHERE email = :email");
            $stmt->execute([
                "email" => $email
            ]);

            $user = $stmt->fetch();

            if (!$user) {
                $errors[] = "Invalid email or password.";
            } else {
                if (!password_verify($password, $user["password"])) {
                    $errors[] = "Invalid email or password.";
                } else {
                    $_SESSION["user_id"] = $user["id"];
                    $_SESSION["user_name"] = $user["name"];

                    header("Location: dashboard.php");
                    exit;
                }
            }
        }
    }
?>

<?php require_once "includes/header.php"; ?>
<?php require_once "includes/nav.php"; ?>

<main>
    <h2>Log In to Your Account</h2>
    <p>Log in to access your dashboard and manage your academic modules.</p>
    <section>
        <?php if (!empty($errors)): ?>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section>
        <form action="login.php" method="post">
            <fieldset>
                <legend>Log in</legend>
                <p>
                    <label for="email">Email Address</label>
                    <input id="email" name="email" placeholder="example@domain.com" type="email" value="<?php echo htmlspecialchars($email); ?>" required>
                </p>
                <p>
                    <label for="password">Password</label>
                    <input id="password" name="password" minlength="8" placeholder="********" type="password" required>
                </p>
            </fieldset>
            <p>
                <button type="submit">Log In</button>
                <a href="register.php">Don't have an account? Register</a>
            </p>
        </form>
    </section>
</main>

<?php require_once "includes/footer.php"; ?>