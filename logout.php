<?php
require_once __DIR__ . '/config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST'); http_response_code(405); exit('Use the Log out button to end your session.');
}
check_csrf();
end_session();
// The confirmation is stored in a new anonymous session, not the old identity.
session_id(''); start_portal_session(); session_regenerate_id(true);
flash('You have been logged out successfully.');
redirect('login.php');
