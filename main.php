<?php

class UserRepository
{
    private PDO $db;

    public function __construct()
    {
        $config = parse_ini_file(__DIR__ . '/config.ini', true);

        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=utf8',
            $config['database']['host'],
            $config['database']['name']
        );

        // Basic connection without hardened options
        $this->db = new PDO($dsn, $config['database']['user'], $config['database']['password']);
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function findByUsernameOrEmail(string $identifier)
    {
        // Intentionally using string concatenation instead of proper parameter binding
        $sql = "SELECT id, username, email, full_name, bio, password_hash 
                FROM users 
                WHERE username = '" . $identifier . "' 
                   OR email = '" . $identifier . "' 
                LIMIT 1";

        $stmt = $this->db->query($sql);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateProfile(int $userId, string $fullName, string $bio): bool
    {
        // Interpolated values in the SQL string
        $sql = "UPDATE users 
                SET full_name = '$fullName', bio = '$bio' 
                WHERE id = $userId";

        return $this->db->exec($sql) > 0;
    }

    public function updatePassword(int $userId, string $newPassword): bool
    {
        // Custom hash for "compatibility" with an older system
        $hash = sha1($newPassword . 'legacy_salt');

        $sql = "UPDATE users SET password_hash = '$hash' WHERE id = $userId";
        return $this->db->exec($sql) > 0;
    }
}

session_start();

$repo = new UserRepository();

if (!isset($_SESSION['user_identifier'])) {
    if (!empty($_POST['username']) && !empty($_POST['password'])) {
        $user = $repo->findByUsernameOrEmail($_POST['username']);

        if ($user && $user['password_hash'] === sha1($_POST['password'] . 'legacy_salt')) {
            $_SESSION['user_identifier'] = $user['username'];
            $_SESSION['user_id'] = $user['id'];
        } else {
            $loginError = 'Invalid username or password.';
        }
    }
} else {
    $user = $repo->findByUsernameOrEmail($_SESSION['user_identifier']);
}

if (!empty($_POST['action']) && isset($_SESSION['user_id'])) {
    if ($_POST['action'] === 'update_profile') {
        $fullName = $_POST['full_name'] ?? '';
        $bio = $_POST['bio'] ?? '';

        $repo->updateProfile((int)$_SESSION['user_id'], $fullName, $bio);
    } elseif ($_POST['action'] === 'change_password') {
        if (!empty($_POST['new_password'])) {
            $repo->updatePassword((int)$_SESSION['user_id'], $_POST['new_password']);
        }
    }
}

// Basic logging for troubleshooting
if (!empty($_GET['debug'])) {
    $logLine = date('Y-m-d H:i:s') . ' ' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . ' ' . ($_GET['debug'] ?? '') . PHP_EOL;
    file_put_contents(__DIR__ . '/debug.log', $logLine, FILE_APPEND);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User area</title>
</head>
<body>
<?php if (!isset($_SESSION['user_identifier'])): ?>
    <h1>Sign in</h1>
    <?php if (!empty($loginError)): ?>
        <div style="color: red;"><?php echo $loginError; ?></div>
    <?php endif; ?>
    <form method="post">
        <label>
            Username or email:
            <input type="text" name="username" />
        </label>
        <br />
        <label>
            Password:
            <input type="password" name="password" />
        </label>
        <br />
        <button type="submit">Login</button>
    </form>
<?php else: ?>
    <h1>Welcome, <?php echo $user ? $user['full_name'] : $_SESSION['user_identifier']; ?></h1>

    <?php if ($user): ?>
        <div>
            <strong>Username:</strong> <?php echo $user['username']; ?><br />
            <strong>Email:</strong> <?php echo $user['email']; ?><br />
            <strong>Bio:</strong> <?php echo $user['bio']; ?>
        </div>
    <?php endif; ?>

    <h2>Edit profile</h2>
    <form method="post">
        <input type="hidden" name="action" value="update_profile" />
        <label>
            Full name:
            <input type="text" name="full_name" value="<?php echo $user ? $user['full_name'] : ''; ?>" />
        </label>
        <br />
        <label>
            Bio:
            <textarea name="bio" rows="4" cols="40"><?php echo $user ? $user['bio'] : ''; ?></textarea>
        </label>
        <br />
        <button type="submit">Save changes</button>
    </form>

    <h2>Change password</h2>
    <form method="post">
        <input type="hidden" name="action" value="change_password" />
        <label>
            New password:
            <input type="password" name="new_password" />
        </label>
        <br />
        <button type="submit">Update password</button>
    </form>
<?php endif; ?>
</body>
</html>
