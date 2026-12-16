<?php
// Handle the public careers form before the normal page router.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['job_apply'])) {
    require APP_ROOT.'/controllers/PageController.php';
    (new PageController())->handle();
    exit;
}

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    !isset($_GET['page']) &&
    !isset($_POST['job_apply']) &&
    str_contains(strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json')
) {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode([
        'ok'=>false,
        'message'=>'The application form data was not received. Refresh the page and try again. PDF files must be 5 MB or smaller.'
    ]);
    exit;
}
