<?php
$topics = [
    'idor' => [
        'Object-level authorization', 'IDOR', 'A record number identifies a resource. The server decides who may read it.',
        ['Profile lookup', 'Order details', 'Delivery address'],
        'A fictional store shows Morgan’s record to Riley because it recognizes the record number.',
        'ShopVuln checks the owner of each requested profile, order and delivery address. Authorized administrators can inspect orders and profiles.',
        'Sign in as Alex. Open your profile, then open the seeded order and delivery address from Order history. Compare the access policy described here with the order and profile screens.',
        'Your own records are visible. A resource outside your authorization returns a generic unavailable response.', 'account', 'Open your account',
    ],
    'xss' => [
        'Cross-site scripting', 'XSS', 'Search terms and reviews are untrusted browser content.',
        ['Stored review text', 'Reflected search text'],
        'In the fictional store, the browser interprets user-entered text as page markup.',
        'ShopVuln encodes untrusted text in HTML and applies a restrictive content security policy.',
        'Search for &lt;Studio&gt; by typing angle brackets around Studio. Open a product and save a review containing the same literal text.',
        'The search heading and review display the brackets as ordinary text.', 'search', 'Open product search',
    ],
    'sqli' => [
        'SQL injection', 'SQLi', 'Login input belongs in query parameters.',
        ['Login lookup', 'Generic authentication failure'],
        'In the fictional lookup, a text field changes the meaning of the lookup and the database selects a different set of records.',
        'ShopVuln binds login input as data, verifies the stored password hash and uses one failure message for incorrect credentials.',
        'Try a known demo username with an incorrect password, then an unused username. Compare the responses.',
        'Both attempts show the same authentication message.', 'login', 'Open sign-in',
    ],
    'authentication' => [
        'Authentication and sessions', 'Auth', 'The server controls identity and the lifetime of a sign-in.',
        ['Role trust', 'Session rotation', 'Logout and expiration', 'Admin access', 'Enumeration and login limits'],
        'The fictional store accepts a role claim from the browser and lets an ended session continue to access a protected screen.',
        'ShopVuln loads the role from MySQL, rotates the session ID at login, expires idle and long-running sessions, and destroys session state at logout.',
        'Sign in as Alex and open Administration using the link below. Then sign out and revisit your account.',
        'The admin request receives a 403 response. After sign-out, the account link requires a fresh sign-in.', 'admin', 'Check administrator access',
    ],
    'csrf' => [
        'Cross-site request forgery', 'CSRF', 'Each state-changing form carries a token bound to the current session.',
        ['Password change', 'Email verification', 'Admin product updates'],
        'The fictional store accepts an unintended change simply because the browser has a valid sign-in cookie.',
        'ShopVuln requires a session-bound token before each POST, checks account permissions, and verifies the current password for account credential changes.',
        'With a demo account, open Email settings and request a change. Show the simulated inbox, then complete the verification form.',
        'The original address remains in effect until the verification step succeeds. Requests with a missing or invalid form token receive a 403 response.', 'email', 'Open email settings',
    ],
];
if ($page === 'lab-topic') {
    $key = field($_GET,'topic');
    if (!isset($topics[$key])) {
        stop(404, 'This lesson is unavailable.');
    }
    [$name,$short,$intro,$scenarios,$fiction,$control,$exercise,$result,$target,$caption] = $topics[$key];
    $exercise = str_replace('&lt;Studio&gt;', '<Studio>', $exercise);
    render($name, '<p class="intro">' . h($intro) . '</p><div class="comparison">'
        . panel('<h2>Fictional case</h2><p>' . h($fiction) . '</p>')
        . panel('<h2>Secure demo</h2><p>' . h($control) . '</p>') . '</div>'
        . panel('<h2>Classroom exercise</h2><p>' . h($exercise) . '</p><h3>Expected result</h3><p>' . h($result) . '</p>' . linkTo($target,$caption,[], 'button'))
        . linkTo('lab','All lessons'));
    return;
}
$content = '<p class="intro">Five lessons for a classroom walkthrough of the storefront’s security controls.</p><div class="catalog">';
foreach ($topics as $key => [$name,$short,$intro,$scenarios,$fiction,$control,$exercise,$result,$target,$caption]) {
    $content .= panel('<p class="eyebrow">' . h($short) . '</p><h2>' . h($name) . '</h2><p>' . h($intro) . '</p><p class="muted">'
        . h(implode(' · ', $scenarios)) . '</p><div class="filters">'
        . linkTo('lab-topic','Open lesson',['topic'=>$key], 'button secondary')
        . linkTo($target,'Secure demo',[], 'button') . '</div>');
}
$content .= panel('<h2>Input validation and recovery</h2><p>Check that the storefront rejects invalid quantities, ratings and prices on the server. Discuss how a recovery flow would require an expiring, single-use credential delivered through a trusted channel.</p>'
    . linkTo('cart','Open the cart')) . '</div>';
render('Security Lab', $content);
