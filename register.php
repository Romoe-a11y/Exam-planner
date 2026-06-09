<?php
    require_once "includes/db.php";

    $name = "";
    $email = "";
    $password = "";

    $errors = [];

    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $name = trim($_POST["name"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";

        if (empty($name)) {
            $errors[] = "Name is required.";
        }

        if (empty($email)) {
            $errors[] = "Email is required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Email is invalid.";
        }

        if (empty($password)) {
            $errors[] = "Password is required.";
        } elseif (strlen($password) < 8) {
            $errors[] = "Password must be at least 8 characters.";
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
            $stmt->execute([
                "email" => $email
            ]);

            $user = $stmt->fetch();

            if ($user) {
                $errors[] = "Already registered with this Email.";
            }
        }

        if (empty($errors)) {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare(
                "INSERT INTO users (name, email, password)
                VALUES (:name, :email, :password)"
            );
            $stmt->execute([
                "name" => $name,
                "email" => $email,
                "password" => $password_hash
            ]);

            header("Location: login.php");
            exit;
        }
    }
?>

<?php require_once "includes/header.php"; ?>
<?php require_once "includes/nav.php"; ?>

<main>
    <h2>Create Your Account</h2>
    <p>Register as a student to manage your modules and generate a revision plan.</p>
    <section>
        <?php if(!empty($errors)): ?>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section>
        <form action="register.php" method="post">
            <fieldset>
                <legend>Sign up</legend>
                <p>
                    <label for="name">Full name</label>
                    <input id="name" name="name" type="text" placeholder="John Smith" value="<?php echo htmlspecialchars($name); ?>" required>
                </p>
                <p>
                    <label for="email">Email address</label>
                    <input id="email" name="email" type="email" placeholder="example@domain.com" value="<?php echo htmlspecialchars($email); ?>" required>
                </p>
                <p>
                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" minlength="8" placeholder="********" required>
                </p>
            </fieldset>
            <p>
                <button type="submit">Register</button>
                <a href="login.php">Already have an account? Log in</a>
            </p>
        </form>
    </section>
</main>

<?php require_once "includes/footer.php"; ?>