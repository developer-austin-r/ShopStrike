<?php
$user = requireUser();
$section = ['profile-card' => 'profile', 'order' => 'orders', 'address' => 'orders'][$page] ?? $page;
$initial = strtoupper(substr($user['name'] !== '' ? $user['name'] : $user['username'], 0, 1));
$menu = '';
foreach ([['account','Dashboard','fa-gauge-high',[]], ['profile','Profile','fa-user',['id' => $user['id']]], ['orders','Orders','fa-box',[]],
    ['password','Change password','fa-key',[]], ['email','Change email','fa-envelope',[]]] as [$target, $label, $icon, $params]) {
    $menu .= '<a class="acct-link' . ($section === $target ? ' active' : '') . '" href="' . h(url($target, $params)) . '"><i class="fa-solid ' . $icon . '" aria-hidden="true"></i>' . h($label) . '</a>';
}
$navigation = '<div class="acct"><aside class="acct-side"><div class="acct-user"><span class="acct-avatar">' . h($initial) . '</span><div><strong>' . h($user['name'])
    . '</strong><span>@' . h($user['username']) . '</span></div></div><span class="acct-tier"><i class="fa-solid fa-crown" aria-hidden="true"></i> Rewards member</span>'
    . '<nav class="acct-nav" aria-label="Account">' . $menu . '</nav>'
    . '<div class="acct-help"><i class="fa-solid fa-headset" aria-hidden="true"></i><div><strong>Need help?</strong><span>Our team replies within 2 hours, 7 days a week.</span></div></div></aside><div class="acct-main">';
$end = '</div></div>';

switch ($page) {
    case 'account':
        $stats = query('SELECT COUNT(*) AS orders, COALESCE(SUM(total_cents),0) AS spent FROM orders WHERE user_id=?', [$user['id']])->fetch();
        $reviewCount = (int) query('SELECT COUNT(*) FROM product_reviews WHERE user_id=?', [$user['id']])->fetchColumn();
        $points = intdiv((int) $stats['spent'], 100);
        $recent = '';
        foreach (query('SELECT id,total_cents,created_at FROM orders WHERE user_id=? ORDER BY id DESC LIMIT 3', [$user['id']])->fetchAll() as $order) {
            $recent .= '<li><span class="acct-ico"><i class="fa-solid fa-box" aria-hidden="true"></i></span><div><strong>Order #' . h($order['id']) . '</strong><span>'
                . h(date('M j, Y', strtotime($order['created_at']))) . '</span></div><span class="status ok">Delivered</span><b>' . money((int) $order['total_cents']) . '</b></li>';
        }
        $content = '<section class="acct-hero"><div><p class="eyebrow">Your account</p><h2>Welcome back, ' . h($user['name']) . ' 👋</h2>'
            . '<p>Track your orders, update your details and keep your account in shape — all in one place.</p></div>'
            . '<div class="acct-points"><span>Reward points</span><strong>' . number_format($points) . '</strong><small>' . number_format(max(0, 500 - $points % 500)) . ' points to your next $10 voucher</small></div></section>'
            . '<div class="stat-grid">'
            . '<div class="stat"><i class="fa-solid fa-bag-shopping" aria-hidden="true"></i><span>Orders placed</span><strong>' . (int) $stats['orders'] . '</strong></div>'
            . '<div class="stat"><i class="fa-solid fa-wallet" aria-hidden="true"></i><span>Total spent</span><strong>' . money((int) $stats['spent']) . '</strong></div>'
            . '<div class="stat"><i class="fa-solid fa-star" aria-hidden="true"></i><span>Reviews written</span><strong>' . $reviewCount . '</strong></div>'
            . '<div class="stat"><i class="fa-solid fa-truck-fast" aria-hidden="true"></i><span>Free shipping</span><strong>Active</strong></div></div>'
            . '<div class="quick-grid">'
            . '<a class="quick" href="' . h(url('profile', ['id' => $user['id']])) . '"><i class="fa-solid fa-user-pen" aria-hidden="true"></i><strong>Edit profile</strong><span>Update your display name and view your contact card.</span></a>'
            . '<a class="quick" href="' . h(url('orders')) . '"><i class="fa-solid fa-box-open" aria-hidden="true"></i><strong>Your orders</strong><span>Track parcels, view receipts and delivery addresses.</span></a>'
            . '<a class="quick" href="' . h(url('password')) . '"><i class="fa-solid fa-key" aria-hidden="true"></i><strong>Password</strong><span>Change the password you use to sign in.</span></a>'
            . '<a class="quick" href="' . h(url('email')) . '"><i class="fa-solid fa-envelope-open-text" aria-hidden="true"></i><strong>Email address</strong><span>Choose where we send receipts and offers.</span></a></div>'
            . panel('<div class="panel-head"><h3>Recent orders</h3>' . linkTo('orders', 'View all') . '</div>'
                . ($recent ? '<ul class="mini-orders">' . $recent . '</ul>' : '<div class="empty"><i class="fa-solid fa-basket-shopping" aria-hidden="true"></i><p>No orders yet — your next favourite thing is waiting.</p>' . linkTo('products', 'Start shopping', [], 'button') . '</div>'));
        render('Your account', $navigation . $content . $end);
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
        $profileInitial = strtoupper(substr($profile['name'] !== '' ? $profile['name'] : $profile['username'], 0, 1));
        render('Customer profile', $navigation
            . '<section class="profile-head"><span class="acct-avatar xl">' . h($profileInitial) . '</span><div><h2>' . h($profile['name']) . '</h2>'
            . '<p><i class="fa-solid fa-at" aria-hidden="true"></i> ' . h($profile['username']) . ' &nbsp;·&nbsp; <i class="fa-solid fa-envelope" aria-hidden="true"></i> ' . h($profile['email']) . '</p>'
            . '<span class="acct-tier"><i class="fa-solid fa-crown" aria-hidden="true"></i> Rewards member</span></div></section>'
            . '<div class="acct-cols">' . panel('<div class="panel-head"><h3><i class="fa-solid fa-user-pen" aria-hidden="true"></i> Personal details</h3></div>'
                . '<p class="muted">This is the name shown on your orders, reviews and receipts.</p>' . $editor)
            . panel('<div class="panel-head"><h3><i class="fa-solid fa-address-card" aria-hidden="true"></i> Contact card</h3></div>'
                . '<p class="muted">See everything we have on file for you: name, email, account type and saved delivery address.</p>' . $card)
            . '</div>' . $end);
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
        render('Contact card', $navigation . '<p class="intro">The details we keep on file for this account.</p>' . table(['Field','Value'], [
            ['Name', h($card['name'])],
            ['Username', h($card['username'])],
            ['Email', h($card['email'])],
            ['Account type', h($card['role'])],
            ['Member since', h($card['created_at'])],
            ['Delivery address', h($address ?: 'No saved address')],
        ]) . $end);
        break;

    case 'orders':
        $rows = [];
        foreach (query('SELECT id,total_cents,created_at FROM orders WHERE user_id=? ORDER BY id DESC', [$user['id']])->fetchAll() as $order) {
            $rows[] = ['<strong>#' . h($order['id']) . '</strong>', h(date('M j, Y · g:i A', strtotime($order['created_at']))), '<span class="status ok">Delivered</span>', '<strong>' . money((int) $order['total_cents']) . '</strong>',
                form('order', hidden('order_id',$order['id']) . submit('View order'), [], 'compact')];
        }
        render('Order history', $navigation . '<p class="intro">Every order you have placed, newest first. Open one to see items, prices and where it was delivered.</p>'
            . ($rows ? table(['Order','Placed','Status','Total','Details'], $rows)
                : panel('<div class="empty"><i class="fa-solid fa-box-open" aria-hidden="true"></i><p>No orders yet — when you place one it will appear here.</p>' . linkTo('products', 'Browse products', [], 'button') . '</div>')) . $end);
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
        render('Order #' . $order['id'], $navigation
            . '<div class="order-steps" aria-label="Order progress"><span class="done"><i class="fa-solid fa-check"></i> Placed</span><span class="done"><i class="fa-solid fa-check"></i> Packed</span><span class="done"><i class="fa-solid fa-check"></i> Shipped</span><span class="done"><i class="fa-solid fa-house"></i> Delivered</span></div>'
            . table(['Product','Quantity','Unit price'], $rows)
            . '<div class="order-total"><span>Placed ' . h(date('M j, Y', strtotime($order['created_at']))) . '</span><p class="price">Total ' . money((int) $order['total_cents']) . '</p></div>'
            . linkTo('address','Delivery address',['id' => $order['address_id']], 'button secondary') . $end);
        break;

    case 'address':
        // VULNERABLE (IDOR): ownership check removed - any signed-in user can load any address by id
        $address = owned('SELECT label FROM addresses WHERE id=? AND (1=1 OR ?=?)', $resource, $user);
        render('Delivery address', $navigation . panel('<div class="address-card"><span class="acct-ico"><i class="fa-solid fa-location-dot" aria-hidden="true"></i></span><div><p class="eyebrow">Shipped to</p><p>' . h($address['label']) . '</p></div></div>')
            . linkTo('orders', '← Back to orders') . $end);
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
        render('Change password', $navigation . '<div class="acct-cols wide">' . panel('<div class="panel-head"><h3><i class="fa-solid fa-key" aria-hidden="true"></i> Update your password</h3></div>'
            . '<p class="muted">Enter your current password, then choose a new one. You will be signed out and asked to sign in again.</p>'
            . form('password', control('current','Current password','password','',72)
            . control('password','New password (up to 72 bytes)','password','',72) . submit('Change password')))
            . panel('<div class="panel-head"><h3><i class="fa-solid fa-lightbulb" aria-hidden="true"></i> Good to know</h3></div><ul class="tips">'
            . '<li><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Your orders, rewards and saved details stay exactly as they are.</li>'
            . '<li><i class="fa-solid fa-circle-check" aria-hidden="true"></i> After the change, sign in again with your new password.</li>'
            . '<li><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Forgot your current password? Contact support and we will help you out.</li></ul>')
            . '</div>' . $end);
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
        render('Change email', $navigation . '<div class="acct-cols wide"><div>' . '<div class="panel-head"><h3><i class="fa-solid fa-envelope" aria-hidden="true"></i> Your email address</h3></div>'
            . '<p class="muted">We send order confirmations, delivery updates and member-only offers here.</p>' . $content . '</div>'
            . panel('<div class="panel-head"><h3><i class="fa-solid fa-bell" aria-hidden="true"></i> What we send</h3></div><ul class="tips">'
            . '<li><i class="fa-solid fa-receipt" aria-hidden="true"></i> Receipts and order confirmations</li>'
            . '<li><i class="fa-solid fa-truck-fast" aria-hidden="true"></i> Shipping and delivery updates</li>'
            . '<li><i class="fa-solid fa-tags" aria-hidden="true"></i> Early access to sales and drops</li></ul>')
            . '</div>' . $end);
        break;
}