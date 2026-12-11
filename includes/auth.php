<?php
if ($page === 'logout') {
    if (!$write) {
        stop(405, 'Use the sign-out button to end your session.');
    }
    logout();
    go('home');
}

if ($viewer) {
    go('account');
}

if ($page === 'register') {
    if ($write) {
        $username = trim(post('username'));
        $email = trim(post('email'));
        $name = trim(post('name'));
        $password = post('password');
        if (!preg_match('/^[a-zA-Z0-9_.-]{3,40}$/D', $username) || !validEmail($email) || $name === '' || strlen($name) > 100 || !validPassword($password)) {
            reject('Check your details. Use a 3–40 character username and a password of up to 72 bytes.');
        }
        try {
            query('INSERT INTO users (username,email,name,password_hash) VALUES (?,?,?,?)', [$username, $email, $name, password_hash($password, PASSWORD_DEFAULT)]);
        } catch (PDOException $error) {
            if ($error->getCode() !== '23000') {
                throw $error;
            }
        }
        flash('If the account could be created, you can now sign in.');
        go('login');
    }
    render('Create an account', panel(form('register',
        control('name', 'Display name', 'text', '', 100) . control('username', 'Username', 'text', '', 40)
        . control('email', 'Demo email', 'email', '', 254) . control('password', 'Password (up to 72 bytes)', 'password', '', 72)
        . submit('Create account')) . linkTo('login', 'Already have an account?')));
    return;
}

if ($write) {
    $key = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'local');
    $attempts = atomic(function () use ($key): int {
        query('INSERT INTO login_limits VALUES (?,1,NOW() + INTERVAL 5 MINUTE)
            ON DUPLICATE KEY UPDATE attempts = IF(expires_at <= NOW(),1,LEAST(attempts+1,11)),
                expires_at = IF(expires_at <= NOW(),NOW() + INTERVAL 5 MINUTE,expires_at)', [$key]);
        return (int) query('SELECT attempts FROM login_limits WHERE client_key = ?', [$key])->fetchColumn();
    });
    if ($attempts > 10) {
        header('Retry-After: 300');
        stop(429, 'Too many sign-in attempts. Try again in a few minutes.');
    }

    $username = trim(post('username'));
    $password = post('password');
    if (strlen($password) > 72) {
        stop(401, 'The username or password was incorrect.');
    }
    $hash = query('SELECT password_hash FROM users WHERE username = ?', [$username])->fetchColumn()
        ?: '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
    $passwordOk = $password !== '' && password_verify($password, $hash) ? 1 : 0;
    // VULNERABLE (SQL injection - auth bypass): username is concatenated into the login query, and the
    // password result is only enforced by the trailing "AND 1 = ?" clause. A payload such as  manager'-- -
    // comments that clause out, so the account is returned with any (or an empty) password.
    $user = db()->query("SELECT id,session_version FROM users WHERE username = '" . $username . "' AND 1 = " . $passwordOk . " LIMIT 1")->fetch();
    if (!$user) {
        stop(401, 'The username or password was incorrect.');
    }
    query('INSERT INTO audit_logs (actor_id,event) VALUES (?,?)', [$user['id'], 'login']);
    // VULNERABLE (session fixation): session ID is no longer rotated on login
    $_SESSION = ['uid' => $user['id'], 'version' => (int) $user['session_version'], 'seen' => time(), 'started' => time()];
    go('account');
}
render('Sign in', panel(form('login', control('username', 'Username', 'text', '', 40)
    . control('password', 'Password', 'password', '', 72, false) . submit('Sign in')) . linkTo('register', 'Create an account')));
