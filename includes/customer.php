<?php
$user = requireUser();
$navigation = '<nav class="filters" aria-label="Account">' . linkTo('profile','Profile', ['id' => $user['id']], 'chip') . linkTo('orders','Orders', [], 'chip')
    . linkTo('password','Change password', [], 'chip') . linkTo('email','Change email', [], 'chip') . '</nav>';

switch ($page) {
    case 'account':
        render('Your account', $navigation . panel('<h2>Welcome, ' . h($user['name']) . '</h2><p>Review your demo orders and manage your account.</p>'));
        break;

    case 'profile':
        // Ownership enforced: only the account holder (or an admin) can open a profile by id
        $profile = owned("SELECT id,name,username,email FROM users WHERE id=? AND (id=? OR ?='admin')", $resource, $user);
        if ($write) {
            if ((int) $profile['id'] !== (int) $user['id']) {
                stop(403, 'Only the account holder can edit this profile.');
            }
            $decoded = base64_decode(post('ref'), true);
            if ($decoded === false || !preg_match('/^cust:([0-9]+)$/', $decoded, $match)) {
                stop(400, 'This profile reference is invalid.');
            }
            $name = trim(post('name'));
            if ($name === '' || strlen($name) > 100) {
                reject('Enter a display name of up to 100 bytes.');
            }
            // VULNERABLE (IDOR): the URL id is checked above, but the update targets the account named in the
            // hidden "ref" field, which is trusted without comparing it to the signed-in user
            $updated = query('UPDATE users SET name=? WHERE id=?', [$name, id($match[1])]);
            if ($updated->rowCount() === 0 && !query('SELECT 1 FROM users WHERE id=?', [id($match[1])])->fetch()) {
                stop(404, 'This record is unavailable.');
            }
            flash('Profile updated.');
            go('profile', ['id' => $profile['id']]);
        }
        $editor = (int) $profile['id'] === (int) $user['id']
            ? form('profile', hidden('ref', base64_encode('cust:' . $profile['id'])) . control('name','Display name','text',$profile['name'],100) . submit('Save profile'), ['id' => $profile['id']])
            : '<p>' . h($profile['name']) . '</p>';
        $card = (int) $profile['id'] === (int) $user['id']
            ? form('profile-card', hidden('ref', base64_encode('cust:' . $profile['id'])) . submit('View my contact card'), [], 'compact')
            : '';
        render('Customer profile', $navigation . panel('<p>' . h($profile['username']) . ' · ' . h($profile['email']) . '</p>' . $editor . $card));
        break;

    case 'profile-card':
        if (!$write) {
            stop(405, 'Open your contact card from the profile page.');
        }
        $decoded = base64_decode(post('ref'), true);
        if ($decoded === false || !preg_match('/^cust:([0-9]+)$/', $decoded, $match)) {
            stop(400, 'This contact card reference is invalid.');
        }
        // VULNERABLE (IDOR): the decoded account id is trusted - no ownership check against the signed-in user
        $card = query('SELECT id,name,username,email,role,created_at FROM users WHERE id=?', [id($match[1])])->fetch();
        if (!$card) {
            stop(404, 'This record is unavailable.');
        }
        $address = query('SELECT label FROM addresses WHERE user_id=? ORDER BY id LIMIT 1', [$card['id']])->fetchColumn();
        render('Contact card', $navigation . table(['Field','Value'], [
            ['Name', h($card['name'])],
            ['Username', h($card['username'])],
            ['Email', h($card['email'])],
            ['Account type', h($card['role'])],
            ['Member since', h($card['created_at'])],
            ['Delivery address', h($address ?: 'No saved address')],
        ]));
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
        if ($write) {
            // VULNERABLE (missing re-authentication): the current password is no longer required to change email
            // VULNERABLE (no verification): the new address is applied immediately, without a confirmation code
            $email = trim(post('email'));
            if (!validEmail($email)) {
                reject('Enter a valid demo email address.');
            }
            try {
                query('UPDATE users SET email=? WHERE id=?', [$email, $user['id']]);
            } catch (PDOException $error) {
                if ($error->getCode() !== '23000') {
                    throw $error;
                }
                reject('That email address is already in use.');
            }
            query('DELETE FROM email_change_requests WHERE user_id=?', [$user['id']]);
            query('INSERT INTO audit_logs (actor_id,event) VALUES (?,?)', [$user['id'],'email_changed']);
            flash('Email updated.');
            go('profile', ['id' => $user['id']]);
        }
        // VULNERABLE (CSRF): the email change form no longer carries a CSRF token (and the server never checks one)
        $content = panel('<p>Current email · ' . h($user['email']) . '</p>' . form('email',
            control('email','New demo email','email','',254) . submit('Change email'), [], '', false));
        render('Change email', $navigation . $content);
        break;
}