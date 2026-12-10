<?php
$user = requireUser();
$navigation = '<nav class="filters" aria-label="Account">' . linkTo('profile','Profile', ['id' => $user['id']], 'chip') . linkTo('orders','Orders', [], 'chip')
    . linkTo('password','Change password', [], 'chip') . linkTo('email','Change email', [], 'chip') . '</nav>';

switch ($page) {
    case 'account':
        render('Your account', $navigation . panel('<h2>Welcome, ' . h($user['name']) . '</h2><p>Review your demo orders and manage your account.</p>'));
        break;

    case 'profile':
        // VULNERABLE (IDOR): ownership check removed - any signed-in user can load any profile by id
        $profile = owned('SELECT id,name,username,email FROM users WHERE id=? AND (1=1 OR ?=?)', $resource, $user);
        if ($write) {
            if ((int) $profile['id'] !== (int) $user['id']) {
                stop(403, 'Only the account holder can edit this profile.');
            }
            $name = trim(post('name'));
            if ($name === '' || strlen($name) > 100) {
                reject('Enter a display name of up to 100 bytes.');
            }
            query('UPDATE users SET name=? WHERE id=?', [$name, $user['id']]);
            flash('Profile updated.');
            go('profile', ['id' => $profile['id']]);
        }
        $editor = (int) $profile['id'] === (int) $user['id']
            ? form('profile', control('name','Display name','text',$profile['name'],100) . submit('Save profile'), ['id' => $profile['id']])
            : '<p>' . h($profile['name']) . '</p>';
        render('Customer profile', $navigation . panel('<p>' . h($profile['username']) . ' · ' . h($profile['email']) . '</p>' . $editor));
        break;

    case 'orders':
        $rows = [];
        foreach (query('SELECT id,total_cents,created_at FROM orders WHERE user_id=? ORDER BY id DESC', [$user['id']])->fetchAll() as $order) {
            $rows[] = [h($order['id']), h($order['created_at']), money((int) $order['total_cents']),
                form('order', hidden('order_id',$order['id']) . submit('View order'), [], 'compact')];
        }
        render('Order history', $navigation . ($rows ? table(['Order','Placed','Total','Details'], $rows) : panel('<p>No orders yet.</p>')));
        break;

    case 'order':
        if (!$write) {
            stop(405, 'Open order details from the order list.');
        }
        // VULNERABLE (IDOR): ownership check removed - any signed-in user can load any order by id
        $order = owned('SELECT * FROM orders WHERE id=? AND (1=1 OR ?=?)', id(post('order_id')), $user);
        $rows = [];
        foreach (query('SELECT product_name,unit_cents,quantity FROM order_items WHERE order_id=?', [$order['id']])->fetchAll() as $item) {
            $rows[] = [h($item['product_name']), h($item['quantity']), money((int) $item['unit_cents'])];
        }
        render('Order #' . $order['id'], $navigation . table(['Product','Quantity','Unit price'], $rows)
            . '<p class="price">Total ' . money((int) $order['total_cents']) . '</p>' . linkTo('address','Delivery address',['id' => $order['address_id']]));
        break;

    case 'address':
        // VULNERABLE (IDOR): ownership check removed - any signed-in user can load any address by id
        $address = owned('SELECT label FROM addresses WHERE id=? AND (1=1 OR ?=?)', $resource, $user);
        render('Delivery address', $navigation . panel('<p>' . h($address['label']) . '</p>'));
        break;

    case 'password':
        if ($write) {
            $password = post('password');
            if (!validPassword($password)) {
                reject('Use a new password of up to 72 bytes.');
            }
            $changed = atomic(function () use ($user, $password): bool {
                $record = query('SELECT password_hash,session_version FROM users WHERE id=? FOR UPDATE', [$user['id']])->fetch();
                if ((int) $record['session_version'] !== $_SESSION['version'] || !validPassword(post('current'))
                    || !password_verify(post('current'), $record['password_hash'])) {
                    return false;
                }
                query('UPDATE users SET password_hash=?,session_version=session_version+1 WHERE id=?',
                    [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
                query('DELETE FROM password_reset_tokens WHERE user_id=?', [$user['id']]);
                query('INSERT INTO audit_logs (actor_id,event) VALUES (?,?)', [$user['id'],'password_changed']);
                return true;
            });
            if (!$changed) {
                reject('The current password could not be verified.');
            }
            logout();
            go('login');
        }
        render('Change password', $navigation . panel(form('password', control('current','Current password','password','',72)
            . control('password','New password (up to 72 bytes)','password','',72) . submit('Change password'))));
        break;

    case 'email':
        if ($write && post('operation') === 'request') {
            checkPassword($user, post('current'));
            $email = trim(post('email'));
            if (!validEmail($email)) {
                reject('Enter a valid demo email address.');
            }
            $token = bin2hex(random_bytes(16));
            query('INSERT INTO email_change_requests VALUES (?,?,?,NOW() + INTERVAL 15 MINUTE)
                ON DUPLICATE KEY UPDATE email=?,token_hash=?,expires_at=NOW() + INTERVAL 15 MINUTE',
                [$user['id'], $email, hash('sha256',$token), $email, hash('sha256',$token)]);
            $_SESSION['mailbox'] = $token;
            go('email');
        }
        if ($write && post('operation') === 'verify') {
            try {
                $verified = atomic(function () use ($user): bool {
                    $request = query('SELECT email,token_hash FROM email_change_requests WHERE user_id=? AND expires_at>NOW() FOR UPDATE', [$user['id']])->fetch();
                    if (!$request || !hash_equals($request['token_hash'], hash('sha256', trim(post('code'))))) {
                        return false;
                    }
                    query('UPDATE users SET email=? WHERE id=?', [$request['email'], $user['id']]);
                    query('DELETE FROM email_change_requests WHERE user_id=?', [$user['id']]);
                    query('INSERT INTO audit_logs (actor_id,event) VALUES (?,?)', [$user['id'],'email_changed']);
                    return true;
                });
            } catch (PDOException $error) {
                if ($error->getCode() !== '23000') {
                    throw $error;
                }
                $verified = false;
            }
            if (!$verified) {
                reject('The address could not be verified. Check the code or request a new one.');
            }
            unset($_SESSION['mailbox']);
            flash('Email updated.');
            go('profile', ['id' => $user['id']]);
        }
        $content = panel('<p>Current email · ' . h($user['email']) . '</p>' . form('email', hidden('operation','request')
            . control('email','New demo email','email','',254) . control('current','Current password','password','',72) . submit('Request verification')));
        if (isset($_SESSION['mailbox'])) {
            $content .= panel('<h2>Simulated inbox</h2><p>Verification code · <code>' . h($_SESSION['mailbox']) . '</code></p>'
                . form('email', hidden('operation','verify') . control('code','Verification code','text','',32) . submit('Verify email')));
        }
        render('Change email', $navigation . $content);
        break;
}