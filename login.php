
<?php
require_once 'db.php';

if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: admin.php');
        exit;
    }

    if ($_SESSION['role'] === 'kitchen') {
        header('Location: kitchen.php');
        exit;
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please enter your username and password.';
    } else {
        $stmt = $pdo->prepare(
            "SELECT * FROM users WHERE username = ? LIMIT 1"
        );
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        $validPassword = false;

        if ($user) {
            $storedPassword = (string)$user['password'];

            if (password_verify($password, $storedPassword)) {
                $validPassword = true;
            } elseif (hash_equals($storedPassword, $password)) {
                $validPassword = true;

                $newHash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $update = $pdo->prepare(
                    "UPDATE users SET password = ? WHERE id = ?"
                );
                $update->execute([$newHash, $user['id']]);
            }
        }

        if ($user && $validPassword) {
            $role = strtolower($user['role']);

            if (in_array($role, ['admin', 'kitchen'], true)) {
                session_regenerate_id(true);

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $role;

                if ($role === 'admin') {
                    header('Location: admin.php');
                } else {
                    header('Location: kitchen.php');
                }
                exit;
            }
        }

        $error = 'Invalid login details or you do not have staff access.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Staff Login | Sofia Seafood</title>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

<style>
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: 'DM Sans', sans-serif;
    background: #102e2b;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.login-card {
    background: #fffdf8;
    width: 100%;
    max-width: 420px;
    padding: 40px;
    border-radius: 16px;
    box-shadow: 0 20px 60px #0004;
}

.logo {
    text-align: center;
    font-family: 'Playfair Display', serif;
    font-size: 30px;
    color: #102e2b;
    margin-bottom: 8px;
}

.subtitle {
    text-align: center;
    color: #78837c;
    margin-bottom: 30px;
}

label {
    display: block;
    font-size: 13px;
    font-weight: 700;
    color: #34443d;
    margin: 16px 0 7px;
}

input {
    width: 100%;
    padding: 13px;
    border: 1px solid #d9ded8;
    border-radius: 7px;
    font-size: 15px;
}

button {
    width: 100%;
    margin-top: 24px;
    padding: 14px;
    background: #102e2b;
    color: white;
    border: 0;
    border-radius: 7px;
    font-weight: 700;
    font-size: 15px;
    cursor: pointer;
}

button:hover {
    background: #c69b55;
    color: #102e2b;
}

.error {
    background: #fff0ef;
    color: #a32d24;
    padding: 12px;
    border-radius: 7px;
    font-size: 13px;
    margin-bottom: 15px;
}

.back {
    text-align: center;
    margin-top: 22px;
}

.back a {
    color: #9a7541;
    text-decoration: none;
    font-size: 14px;
}
</style>
</head>

<body>

<div class="login-card">

    <div class="logo">Sofia Seafood</div>

    <p class="subtitle">Staff Login</p>

    <?php if ($error): ?>
        <div class="error">
            <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <label>Username</label>
        <input
            type="text"
            name="username"
            required
            autocomplete="username"
        >

        <label>Password</label>
        <input
            type="password"
            name="password"
            required
            autocomplete="current-password"
        >

        <button type="submit">Login</button>

    </form>

    <div class="back">
        <a href="index.php">← Back to Homepage</a>
    </div>

</div>

</body>
</html>


