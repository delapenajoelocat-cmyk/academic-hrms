<?php
declare(strict_types=1);

class PageController
{
    private EmployeeModel $employeeModel;
    private RecruitmentModel $recruitmentModel;
    private NotificationModel $notificationModel;
    private EmailValidationService $emailValidation;
    private AuditLogService $auditLog;
    private ClaudeAnalyticsService $claude;
    private SmsService $sms;
    private SupabaseService $supabase;
    private SmtpMailer $mailer;

    public function __construct()
    {
        $this->employeeModel = new EmployeeModel();
        $this->recruitmentModel = new RecruitmentModel();
        $this->notificationModel = new NotificationModel();
        $this->emailValidation = new EmailValidationService();
        $this->auditLog = new AuditLogService();
        $this->claude = new ClaudeAnalyticsService();
        $this->sms = new SmsService();
        $this->supabase = new SupabaseService();
        $this->mailer = new SmtpMailer();
    }

    public function handle(): void
    {
        $page = strtolower(trim((string)($_GET['page'] ?? 'dashboard')));
        if (!preg_match('/^[a-z_]+$/', $page)) $page='dashboard';
        if (isset($_SESSION['user']['id']) && !AuthMiddleware::refreshSession()) {
            if (in_array($page, ['api_payroll','ai_chat_api','dashboard_feed','notification_feed','supabase_realtime_token','realtime_feed'], true)) {
                http_response_code(401);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok'=>false,'error'=>'Your session is no longer active. Sign in again.']);
                return;
            }
            redirect(url('index.php?page=login'));
        }

        if ($page === 'api_payroll') {
            $this->handlePayrollApi();
            return;
        }

        if ($page === 'ai_chat_api') {
            $this->handleGeminiChatApi();
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->handlePost($page);
            return;
        }

        if (($page === 'dashboard_feed' || $page === 'notification_feed') && isset($_SESSION['user'])) {
            $this->renderJsonFeed($page);
            return;
        }

        if ($page === 'supabase_realtime_token' && isset($_SESSION['user'])) {
            $this->renderSupabaseRealtimeToken();
            return;
        }

        if ($page === 'realtime_feed' && isset($_SESSION['user'])) {
            $this->renderRealtimeStream();
            return;
        }

        if ($page === 'login') {
            if (isset($_SESSION['user'])) redirect(url('index.php?page=dashboard'));
            $this->render('login', []);
            return;
        }
        if ($page === 'forgot_password') {
            header('Cache-Control: no-store');
            header('X-Robots-Tag: noindex, nofollow');
            $this->render('forgot_password', []);
            return;
        }
        if ($page === 'reset_password') {
            header('Cache-Control: no-store');
            header('Referrer-Policy: no-referrer');
            header('X-Robots-Tag: noindex, nofollow');
            $token = (string)($_GET['token'] ?? '');
            $validToken = preg_match('/^[a-f0-9]{64}$/i', $token) === 1
                && $this->employeeModel->passwordResetTokenIsValid($token);
            $this->render('reset_password', ['resetToken'=>$token, 'validResetToken'=>$validToken]);
            return;
        }

        if ($page === 'resume_download') {
            if (!canPerform('recruitment', 'view', (string)($_SESSION['user']['role'] ?? ''))) $this->deny();
            $this->downloadRecruitmentResume();
            return;
        }

        $this->gatekeep($page);
        if (($_GET['action'] ?? '') === 'generate_report') {
            $reportRole=(string)($_SESSION['user']['role']??'');
            if (!hasAccess('reports',$reportRole) && !($page==='employees' && $reportRole==='HR I')) $this->deny();
            $this->generateEmployeeReport();
        }
        $this->render($page, $this->buildPageData($page));
    }

    private function gatekeep(string $page): void
    {
        PermissionMiddleware::handle($page);
    }

    private function handleGeminiChatApi(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            header('Allow: POST');
            $this->sendGeminiJson(['ok'=>false,'error'=>'Use POST to send a message.'],405);
        }
        if (empty($_SESSION['user']['id'])) {
            $this->sendGeminiJson(['ok'=>false,'error'=>'Your session has expired. Sign in again.'],401);
        }
        if (!hasAccess('ai_assistant',(string)($_SESSION['user']['role'] ?? ''))) {
            $this->sendGeminiJson(['ok'=>false,'error'=>'You do not have access to the AI Assistant.'],403);
        }
        if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 90000) {
            $this->sendGeminiJson(['ok'=>false,'error'=>'The request is too large.'],413);
        }

        $csrfToken = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? ''));
        if ($csrfToken === '' || !verifyCsrfToken($csrfToken)) {
            $this->sendGeminiJson(['ok'=>false,'error'=>'Your session check failed. Refresh the page and try again.'],419);
        }

        if (str_contains(strtolower((string)($_SERVER['CONTENT_TYPE'] ?? '')),'application/json')) {
            $raw = file_get_contents('php://input');
            try {
                $payload = json_decode($raw === false ? '' : $raw, true, 16, JSON_THROW_ON_ERROR);
            } catch (JsonException $exception) {
                $this->sendGeminiJson(['ok'=>false,'error'=>'The chat request is invalid.'],400);
            }
        } else {
            $payload = $_POST;
        }
        if (!is_array($payload)) {
            $this->sendGeminiJson(['ok'=>false,'error'=>'The chat request is invalid.'],400);
        }

        $message = $payload['message'] ?? null;
        if (!is_string($message) || preg_match('//u',$message) !== 1) {
            $this->sendGeminiJson(['ok'=>false,'error'=>'Enter a valid message.'],400);
        }
        $message = trim($message);
        if ($message === '' || strlen($message) > 4800) {
            $this->sendGeminiJson(['ok'=>false,'error'=>'Messages must be between 1 and 1,200 characters.'],422);
        }

        $history = $payload['history'] ?? [];
        if (!is_array($history) || !array_is_list($history) || count($history) > 6 || count($history) % 2 !== 0) {
            $this->sendGeminiJson(['ok'=>false,'error'=>'The conversation is too long. Clear it and try again.'],422);
        }
        foreach ($history as $index => $item) {
            if (!is_array($item)
                || ($item['role'] ?? null) !== ($index % 2 === 0 ? 'user' : 'model')
                || !is_string($item['text'] ?? null)
                || trim($item['text']) === ''
                || strlen($item['text']) > ($item['role'] === 'user' ? 4800 : 12000)
                || preg_match('//u',$item['text']) !== 1
            ) {
                $this->sendGeminiJson(['ok'=>false,'error'=>'The conversation history is invalid. Clear it and try again.'],422);
            }
            $history[$index] = ['role'=>$item['role'],'text'=>trim($item['text'])];
        }
        $history[] = ['role'=>'user','text'=>$message];

        $now = time();
        $storedRequests = $_SESSION['gemini_chat_requests'] ?? [];
        $recentRequests = array_values(array_filter(
            is_array($storedRequests) ? $storedRequests : [],
            static fn(mixed $timestamp): bool => is_int($timestamp) && $timestamp > $now - 60
        ));
        if ($recentRequests && end($recentRequests) > $now - 2) {
            $this->sendGeminiJson(['ok'=>false,'error'=>'Please wait a moment before sending another message.'],429);
        }
        if (count($recentRequests) >= 10) {
            $this->sendGeminiJson(['ok'=>false,'error'=>'The short-term message limit has been reached. Please wait a minute and try again.'],429);
        }
        $recentRequests[] = $now;
        $_SESSION['gemini_chat_requests'] = $recentRequests;

        try {
            $reply = (new GeminiChatService())->reply($history);
        } catch (GeminiChatException $exception) {
            $this->sendGeminiJson(['ok'=>false,'error'=>$exception->getMessage()],$exception->httpStatus);
        }

        $this->sendGeminiJson(['ok'=>true,'reply'=>$reply],200);
    }

    private function sendGeminiJson(array $payload,int $status): never
    {
        http_response_code($status);
        echo json_encode($payload,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function handlePost(string $page): void
    {
        if (isset($_POST['login'])) { requireCsrf(); $this->login(); return; }
        if (isset($_POST['request_password_reset'])) {
            if ($page !== 'forgot_password') $this->deny();
            requireCsrf();
            $this->requestPasswordReset();
            return;
        }
        if (isset($_POST['complete_forgot_password'])) {
            if ($page !== 'reset_password') $this->deny();
            requireCsrf();
            $this->completePasswordReset();
            return;
        }
        if (isset($_POST['verify_login_otp'])) {
            if ($page !== 'login') $this->deny();
            requireCsrf();
            $this->verifyLoginOtp();
            return;
        }
        if (isset($_POST['resend_login_otp'])) {
            if ($page !== 'login') $this->deny();
            requireCsrf();
            $this->resendLoginOtp();
            return;
        }
        if (isset($_POST['cancel_login_otp'])) {
            if ($page !== 'login') $this->deny();
            requireCsrf();
            unset($_SESSION['pending_login_otp']);
            setFlash('You can sign in again to request a new verification code.');
            redirect(url('index.php?page=login'));
        }
        if (isset($_POST['job_apply'])) {
            if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                if (str_contains(strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json')) {
                    http_response_code(419);
                    header('Content-Type: application/json; charset=utf-8');
                    header('Cache-Control: no-store');
                    echo json_encode(['ok'=>false,'message'=>'Your application session expired. Refresh the page and submit the form again.']);
                    return;
                }
                requireCsrf();
            }
            $this->handlePublicJobApplication();
            return;
        }
        if (isset($_POST['logout'])) {
            requireCsrf();
            if(isset($_SESSION['user']['id'])) $this->auditLog->record((string)$_SESSION['user']['id'],'logout','session',(string)$_SESSION['user']['id']);
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params=session_get_cookie_params();
                setcookie(session_name(), '', ['expires'=>time()-42000,'path'=>$params['path'],'domain'=>$params['domain'],'secure'=>$params['secure'],'httponly'=>$params['httponly'],'samesite'=>'Strict']);
            }
            session_destroy();
            session_start();
            setFlash('You have been logged out.');
            redirect(url('index.php?page=login'));
        }

        $this->gatekeep($page);
        requireCsrf();

        try {
            if (isset($_POST['employee_action'])) { $this->handleEmployeeAction(); }
            elseif (isset($_POST['recruitment_action'])) { $this->handleRecruitmentAction(); }
            elseif (isset($_POST['attendance_action'])) { $this->handleAttendanceAction(); }
            elseif (isset($_POST['leave_action'])) { $this->handleLeaveAction(); }
            elseif (isset($_POST['payroll_action'])) { $this->handlePayrollAction(); }
            elseif (isset($_POST['benefit_action'])) { $this->handleBenefitAction(); }
            elseif (isset($_POST['training_action'])) { $this->handleTrainingAction(); }
            elseif (isset($_POST['disciplinary_action'])) { $this->handleDisciplinaryAction(); }
            elseif (isset($_POST['performance_action'])) { $this->handlePerformanceAction(); }
            elseif (isset($_POST['credential_action'])) { $this->handleCredentialAction(); }
            elseif (isset($_POST['profile_action'])) { $this->handleProfileAction(); }
            elseif (isset($_POST['notification_action']) && $_POST['notification_action']==='mark_read') {
                $this->notificationModel->markAllAsRead((string)$_SESSION['user']['id']);
                setFlash('All notifications have been marked as read.');
            }
        } catch (PDOException $e) {
            error_log('Request failed: '.$e->getMessage());
            if (in_array((string)$e->getCode(), ['23000', '23505'], true)) {
                $constraint = strtolower((string)($e->errorInfo[2] ?? ''));
                if (str_contains($constraint, 'employees_email_unique')) {
                    setFlash('An account already uses that email address.', 'error');
                } elseif (str_contains($constraint, 'employees_employee_id_unique')) {
                    setFlash('An account already uses that employee ID.', 'error');
                } else {
                    setFlash('An account already uses that employee ID or email address.', 'error');
                }
            } else {
                setFlash('The request could not be completed. Please try again.', 'error');
            }
        } catch (Throwable $e) {
            error_log('Request failed: '.$e->getMessage());
            setFlash('The request could not be completed. Please try again.', 'error');
        }
        redirect(url('index.php?page='.urlencode($page)));
    }

    private function login(): void
    {
        unset($_SESSION['pending_login_otp']);
        $identifier=strtolower(trim((string)($_POST['email']??'')));
        $password=(string)($_POST['password']??'');
        $lockedUntil=(int)($_SESSION['login_locked_until']??0);
        if($lockedUntil>time()){setFlash('Too many unsuccessful sign-in attempts. Please wait a moment and try again.','error');redirect(url('index.php?page=login'));}
        if ($identifier==='' || $password==='') {
            setFlash('Invalid email/employee ID or password.','error'); redirect(url('index.php?page=login'));
        }
        if (!dbReady()) {
            setFlash('The HRMS database is unavailable. Please start the database service and try again.','error');
            redirect(url('index.php?page=login'));
        }
        $user = filter_var($identifier, FILTER_VALIDATE_EMAIL)
            ? $this->employeeModel->findByEmail($identifier)
            : $this->employeeModel->findByEmployeeId($identifier);
        if (!$user || empty($user['account_enabled']) || ($user['status'] ?? 'Resigned') === 'Resigned' || !password_verify($password,(string)$user['password'])) {
            $failures=(int)($_SESSION['login_failures']??0)+1; $_SESSION['login_failures']=$failures;
            if($failures>=5){$_SESSION['login_failures']=0;$_SESSION['login_locked_until']=time()+30;setFlash('Too many unsuccessful sign-in attempts. Please wait 30 seconds before trying again.','error');}
            else{setFlash('Invalid email/employee ID or password.','error');}
            redirect(url('index.php?page=login'));
        }
        unset($_SESSION['login_failures'],$_SESSION['login_locked_until']);
        if (password_needs_rehash((string)$user['password'], PASSWORD_DEFAULT)) {
            $user['password_changed_at'] = $this->employeeModel->updatePassword((string)$user['id'], $password);
        }
        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        if (!filter_var((string)($user['email'] ?? ''), FILTER_VALIDATE_EMAIL)) {
            setFlash('Your account needs a valid email address before you can sign in. Contact an administrator.','error');
            redirect(url('index.php?page=login'));
        }
        $this->sendLoginOtp($user, 0, 0);
    }

    private function requestPasswordReset(): void
    {
        $now = time();
        $requests = $_SESSION['password_reset_requests'] ?? [];
        $requests = array_values(array_filter(
            is_array($requests) ? $requests : [],
            static fn(mixed $timestamp): bool => is_int($timestamp) && $timestamp > $now - 900
        ));
        if (count($requests) >= 5) {
            setFlash('Too many password reset requests. Please wait 15 minutes and try again.', 'error');
            redirect(url('index.php?page=forgot_password'));
        }
        $requests[] = $now;
        $_SESSION['password_reset_requests'] = $requests;

        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        if (strlen($email) <= 255 && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $token = bin2hex(random_bytes(32));
            try {
                $resetUrl = absoluteAppUrl('index.php?page=reset_password&token='.rawurlencode($token));
                $recipient = $this->employeeModel->issuePasswordResetToken($email, $token);
                if ($recipient !== null) {
                    $this->mailer->send(
                        $recipient,
                        'Reset your St. Agnes Academy HRMS password',
                        "A password reset was requested for your HRMS account.\n\n"
                        ."Use the link below within 30 minutes to choose a new password. The link can only be used once:\n"
                        .$resetUrl
                        ."\n\nIf you did not request this change, you can ignore this email."
                    );
                }
            } catch (Throwable $e) {
                error_log('Password reset request failed: '.$e->getMessage());
            }
        }

        setFlash('If an active account uses that email, a password reset link will be sent. Check your inbox and spam folder.');
        redirect(url('index.php?page=forgot_password'));
    }

    private function completePasswordReset(): void
    {
        $token = trim((string)($_POST['token'] ?? ''));
        $newPassword = (string)($_POST['new_password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');
        $resetUrl = url('index.php?page=reset_password&token='.rawurlencode($token));

        if (
            preg_match('/^[a-f0-9]{64}$/i', $token) !== 1
            || strlen($newPassword) < 12
            || strlen($newPassword) > 72
            || !preg_match('/[A-Z]/', $newPassword)
            || !preg_match('/[a-z]/', $newPassword)
            || !preg_match('/\d/', $newPassword)
            || !hash_equals($newPassword, $confirmPassword)
        ) {
            setFlash('Use a matching password of 12–72 characters with uppercase, lowercase, and a number.', 'error');
            redirect($resetUrl);
        }

        if (!$this->employeeModel->resetPasswordWithToken($token, $newPassword)) {
            unset($_SESSION['pending_login_otp']);
            setFlash('This password reset link is invalid or expired. Request a new link.', 'error');
            redirect(url('index.php?page=forgot_password'));
        }

        unset($_SESSION['user'], $_SESSION['pending_login_otp'], $_SESSION['login_failures'], $_SESSION['login_locked_until']);
        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        setFlash('Your password has been reset. Sign in with your new password.');
        redirect(url('index.php?page=login'));
    }

    private function sendLoginOtp(array $user, int $resends, int $attempts): void
    {
        $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        try {
            $this->mailer->send(
                (string)$user['email'],
                'Your St. Agnes Academy HRMS verification code',
                "Your sign-in verification code is: {$code}\n\nThis code expires in 5 minutes. Do not share it with anyone.\n\nIf you did not try to sign in, you can ignore this email."
            );
        } catch (Throwable $e) {
            error_log('Login OTP email delivery failed: '.$e->getMessage());
            unset($_SESSION['pending_login_otp']);
           setFlash('We could not send your verification code. Please try again later.','error');
            redirect(url('index.php?page=login'));
        }

        $_SESSION['pending_login_otp'] = [
            'user_id' => (string)$user['id'],
            'email' => strtolower((string)$user['email']),
            'code_hash' => password_hash($code, PASSWORD_DEFAULT),
            'expires_at' => time() + 300,
            'sent_at' => time(),
            'attempts' => $attempts,
            'resends' => $resends,
            'password_changed_at' => (string)($user['password_changed_at'] ?? ''),
        ];
        setFlash('A 6-digit verification code was sent to your registered email address.');
        redirect(url('index.php?page=login'));
    }

    private function verifyLoginOtp(): void
    {
        $challenge = $_SESSION['pending_login_otp'] ?? null;
        if (!is_array($challenge) || empty($challenge['user_id']) || empty($challenge['code_hash'])) {
            unset($_SESSION['pending_login_otp']);
            setFlash('Your verification request expired. Please sign in again.','error');
            redirect(url('index.php?page=login'));
        }
        if ((int)($challenge['expires_at'] ?? 0) <= time()) {
            setFlash('Your verification code expired. Request a new code or sign in again.','error');
            redirect(url('index.php?page=login'));
        }

        $code = trim((string)($_POST['otp_code'] ?? ''));
        if (!preg_match('/^\d{6}$/', $code) || !password_verify($code, (string)$challenge['code_hash'])) {
            $challenge['attempts'] = (int)($challenge['attempts'] ?? 0) + 1;
            if ($challenge['attempts'] >= 5) {
                unset($_SESSION['pending_login_otp']);
                setFlash('Too many incorrect verification codes. Please sign in again.','error');
            } else {
                $_SESSION['pending_login_otp'] = $challenge;
                setFlash('The verification code is invalid. Please try again.','error');
            }
            redirect(url('index.php?page=login'));
        }

        $user = $this->employeeModel->findById((string)$challenge['user_id']);
        if (
            !$user ||
            empty($user['account_enabled']) ||
            ($user['status'] ?? 'Resigned') === 'Resigned' ||
            strtolower((string)($user['email'] ?? '')) !== (string)$challenge['email'] ||
            (string)($user['password_changed_at'] ?? '') !== (string)($challenge['password_changed_at'] ?? '')
        ) {
            unset($_SESSION['pending_login_otp']);
            setFlash('Your account could not be verified. Please sign in again or contact an administrator.','error');
            redirect(url('index.php?page=login'));
        }

        unset($_SESSION['pending_login_otp']);
        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['last_activity'] = time();
        $_SESSION['user'] = [
            'id'=>$user['id'],'name'=>$user['full_name'],'email'=>$user['email'],
            'role'=>$user['role'] ?? 'Employee','phone'=>$user['phone']??'','department'=>$user['department']??'','position'=>$user['position']??'',
            'password_changed_at'=>(string)$user['password_changed_at']
        ];
        $this->auditLog->record((string)$user['id'], 'login', 'session', (string)$user['id']);
        setFlash('Welcome back to the HRMS dashboard.');
        redirect(url('index.php?page=dashboard'));
    }

    private function resendLoginOtp(): void
    {
        $challenge = $_SESSION['pending_login_otp'] ?? null;
        if (!is_array($challenge) || empty($challenge['user_id'])) {
            unset($_SESSION['pending_login_otp']);
            setFlash('Your verification request expired. Please sign in again.','error');
            redirect(url('index.php?page=login'));
        }
        if (time() - (int)($challenge['sent_at'] ?? 0) < 60) {
            setFlash('Please wait one minute before requesting another code.','error');
            redirect(url('index.php?page=login'));
        }
        $resends = (int)($challenge['resends'] ?? 0);
        if ($resends >= 3) {
            unset($_SESSION['pending_login_otp']);
            setFlash('The maximum number of code requests was reached. Please sign in again.','error');
            redirect(url('index.php?page=login'));
        }
        $user = $this->employeeModel->findById((string)$challenge['user_id']);
        if (
            !$user ||
            empty($user['account_enabled']) ||
            ($user['status'] ?? 'Resigned') === 'Resigned' ||
            strtolower((string)($user['email'] ?? '')) !== (string)($challenge['email'] ?? '') ||
            (string)($user['password_changed_at'] ?? '') !== (string)($challenge['password_changed_at'] ?? '')
        ) {
            unset($_SESSION['pending_login_otp']);
            setFlash('Your account email changed. Please sign in again.','error');
            redirect(url('index.php?page=login'));
        }
        $this->sendLoginOtp($user, $resends + 1, (int)($challenge['attempts'] ?? 0));
    }

    private function handleAttendanceAction(): void
    {
        $role=(string)($_SESSION['user']['role']??'');
        if (!hasAccess('attendance',$role)) { $this->deny(); }
        $id=(string)$_SESSION['user']['id'];
        $action=(string)($_POST['attendance_action']??'');
        if (!canPerform('attendance',$action,$role)) { $this->deny(); }
        if ($action==='clock_in') { $this->employeeModel->clockIn($id); $this->auditLog->record($id,'clock_in','attendance',$id); setFlash('Your attendance has been clocked in successfully.'); }
        elseif ($action==='clock_out') { $this->employeeModel->clockOut($id); $this->auditLog->record($id,'clock_out','attendance',$id); setFlash('Your attendance has been clocked out successfully.'); }
        else { setFlash('Unknown attendance action.','error'); }
    }

    private function handleLeaveAction(): void
    {
        $role=(string)($_SESSION['user']['role']??'');
        if (!hasAccess('leave',$role)) { $this->deny(); }
        $action=(string)($_POST['leave_action']??'');
        if ($action==='request') {
            if (!canPerform('leave','request',$role)) $this->deny();
            $type=(string)($_POST['leave_type']??'Vacation');$start=(string)($_POST['start_date']??'');$end=(string)($_POST['end_date']??'');$reason=substr(trim((string)($_POST['reason']??'')),0,1000);
            $allowed=['Vacation','Sick Leave','Emergency Leave','Personal Leave','Other'];
            $validDate=fn($v)=>preg_match('/^\d{4}-\d{2}-\d{2}$/',$v)===1;
            if(!in_array($type,$allowed,true)||!$validDate($start)||!$validDate($end)||$end<$start||$reason===''){setFlash('Please provide a valid leave type, date range, and reason.','error');return;}
            $employeeId = (string)$_SESSION['user']['id'];
            $this->employeeModel->createLeaveRequest($employeeId, $type, $start, $end, $reason);
            $employee = $this->employeeModel->findById($employeeId);
            $this->notificationModel->create($employeeId, 'Your leave request has been submitted for HR review.', 'leave');
            $name = (string)($employee['full_name'] ?? 'An employee');
            $hrMessage = $name.' submitted a '.$type.' request for '.$start.' to '.$end.'.';
            foreach ($this->notificationModel->activeUsersByRoles(['Admin','HR II']) as $recipient) {
                $this->notificationModel->create((string)$recipient['id'], $hrMessage, 'leave');
                if (!empty($recipient['phone'])) {
                    $this->sms->send((string)$recipient['phone'], 'St. Agnes Academy HR: '.$hrMessage, 'leave_request');
                }
            }
            $this->auditLog->record($employeeId, 'create', 'leave_request');
            setFlash('Leave request submitted successfully.');
            return;
        }
        if($action==='overtime_request'){
            if(!canPerform('leave','overtime_request',$role)) $this->deny();
            $date=trim((string)($_POST['overtime_date']??''));$hours=(float)($_POST['overtime_hours']??0);$reason=substr(trim((string)($_POST['overtime_reason']??'')),0,1000);
            if(!$this->validDateValue($date)||$hours<=0||$hours>24||$reason===''){setFlash('Provide a valid overtime date, hours, and reason.','error');return;}
            $employeeId = (string)$_SESSION['user']['id'];
            $id = $this->employeeModel->createOvertimeRequest($employeeId, $date, $hours, $reason);
            $this->notificationModel->create($employeeId, 'Your overtime request has been submitted for review.', 'overtime');
            $employee = $this->employeeModel->findById($employeeId);
            $message = (string)($employee['full_name'] ?? 'An employee').' submitted an overtime request for '.$date.' ('.$hours.' hours).';
            foreach ($this->notificationModel->activeUsersByRoles(['Admin','HR II']) as $recipient) {
                $this->notificationModel->create((string)$recipient['id'], $message, 'overtime');
                if (!empty($recipient['phone'])) {
                    $this->sms->send((string)$recipient['phone'], 'St. Agnes Academy HR: '.$message, 'overtime_request');
                }
            }
            $this->auditLog->record($employeeId, 'create', 'overtime_request', $id);
            setFlash('Overtime request submitted successfully.');
            return;
        }
        if(in_array($action,['overtime_approve','overtime_reject'],true)){
            if(!canPerform('leave',$action,$role)) $this->deny(); $id=$this->assertUuid((string)($_POST['overtime_id']??''),'overtime request');$status=$action==='overtime_approve'?'Approved':'Rejected';$employeeId=$this->employeeModel->updateOvertimeStatus($id,$status);$msg='Your overtime request was '.strtolower($status).'.';$this->notificationModel->create($employeeId,$msg,'overtime');
            $employee=$this->employeeModel->findById((string)$employeeId);
            if($employee && !empty($employee['phone'])) $this->sms->send((string)$employee['phone'],'St. Agnes Academy: your overtime request was '.strtolower($status).'.','overtime_status');
            $this->auditLog->record((string)$_SESSION['user']['id'],strtolower($status),'overtime_request',$id,['status'=>$status]);setFlash('Overtime request '.$status.'.');return;
        }

        if(in_array($action,['approve','reject'],true)){
            if(!canPerform('leave',$action,$role)){$this->deny();}
            $id=trim((string)($_POST['leave_id']??''));if(!preg_match('/^[0-9a-fA-F-]{36}$/',$id)){setFlash('Invalid leave request.','error');return;}
            $status=$action==='approve'?'Approved':'Rejected';
            $employeeId=$this->employeeModel->updateLeaveStatus($id,$status);
            $message='Your leave request was '.strtolower($status).'.';
            $this->notificationModel->create($employeeId,$message,'leave');
            $employee=$this->employeeModel->findById((string)$employeeId);
            if($employee && !empty($employee['phone'])) $this->sms->send((string)$employee['phone'],'St. Agnes Academy: your leave request was '.strtolower($status).'.','leave_status');
            $this->auditLog->record((string)$_SESSION['user']['id'],'update','leave_request',$id,['status'=>$status]);
            setFlash('Leave request '.$status.'.');
            return;
        }
        setFlash('Unknown leave action.','error');
    }

    private function handleProfileAction(): void
    {
        $action=(string)($_POST['profile_action']??'');
        if ($action==='change_password') {
            $new=(string)($_POST['new_password']??'');
            $confirm=(string)($_POST['confirm_password']??'');
            if (strlen($new)<12 || !preg_match('/[A-Z]/',$new) || !preg_match('/[a-z]/',$new) || !preg_match('/\d/',$new) || $new!==$confirm) {
                setFlash('Password must be at least 12 characters and include upper/lowercase letters and a number.','error');
            } else {
                $_SESSION['user']['password_changed_at'] = $this->employeeModel->updatePassword((string)$_SESSION['user']['id'],$new);
                $this->auditLog->record((string)$_SESSION['user']['id'],'change_password','employee',(string)$_SESSION['user']['id']);
                $this->notificationModel->create((string)$_SESSION['user']['id'],'Your password was changed successfully.','security');
                setFlash('Your password has been updated successfully.');
            }
            redirect(url('index.php?page=profile'));
        }
        if ($action==='update') {
            $fullName=trim((string)($_POST['full_name']??''));
            $phone=trim((string)($_POST['phone']??''));
            if ($fullName==='' || strlen($fullName)>200) { setFlash('Please enter a valid full name.','error'); redirect(url('index.php?page=profile')); }
            $parts=preg_split('/\s+/',$fullName,2);
            $this->employeeModel->updateProfile((string)$_SESSION['user']['id'],[
                'first_name'=>$parts[0]??'','last_name'=>$parts[1]??'','phone'=>substr($phone,0,50)
            ]);
            $_SESSION['user']['name']=$fullName; $_SESSION['user']['phone']=$phone;
            setFlash('Your profile has been updated.');
        }
        redirect(url('index.php?page=profile'));
    }

    private function handleEmployeeAction(): void
    {
        $role=(string)($_SESSION['user']['role']??'');
        $action=(string)$_POST['employee_action'];
        if (!canPerform('employees',$action,$role)) { $this->deny(); }
        if ($action==='delete') {
            $id=trim((string)($_POST['employee_id_field']??''));
            if ($id==='' || !preg_match('/^[0-9a-fA-F-]{36}$/',$id)) { setFlash('Invalid employee record.','error'); return; }
            if ($id === (string)($_SESSION['user']['id'] ?? '')) {
                setFlash('You cannot delete your own signed-in account.', 'error');
                return;
            }

            $target = $this->employeeModel->findById($id);
            if (!$target) {
                setFlash('Employee record was not found.', 'error');
                return;
            }

            if (!canPerform('employees','assign_role',$role) && strcasecmp(trim((string)($target['role'] ?? 'Employee')), 'Employee') !== 0) {
                $this->deny();
            }

            if (($target['role'] ?? '') === 'Admin' && $this->employeeModel->countActiveAdmins() <= 1) {
                setFlash('The last active Admin account cannot be deleted.', 'error');
                return;
            }

            $this->employeeModel->delete($id);
            $this->auditLog->record((string)$_SESSION['user']['id'], 'delete', 'employee', $id);
            setFlash('Employee profile removed successfully.');
            return;
        }
        $name=trim((string)($_POST['full_name']??''));
        $parts=preg_split('/\s+/',$name,2);
        $allowedStatus=['Active','On Leave','Resigned'];
        $payload=[
            'employee_id'=>substr(trim((string)($_POST['employee_id']??'')),0,20),
            'first_name'=>substr($parts[0]??'',0,100),'last_name'=>substr($parts[1]??'',0,100),
            'gender'=>in_array($_POST['gender']??'', ['Female','Male','Other'],true)?$_POST['gender']:'Other',
            'birthday'=>trim((string)($_POST['birthday']??'')),
            'department'=>substr(trim((string)($_POST['department']??'')),0,100),
            'position'=>substr(trim((string)($_POST['position']??'')),0,100),
            // Only Admin may assign privileged roles. HR can create/update ordinary employee records.
            'role'=>'Employee',
            'employment_status'=>substr(trim((string)($_POST['employment_status']??'')),0,50),
            'email'=>strtolower(trim((string)($_POST['email']??''))),
            'phone'=>substr(trim((string)($_POST['phone']??'')),0,50),
            'address'=>substr(trim((string)($_POST['address']??'')),0,500),
            'emergency_contact'=>substr(trim((string)($_POST['emergency_contact']??'')),0,100),
            'date_hired'=>trim((string)($_POST['date_hired']??'')),
            'salary_grade'=>substr(trim((string)($_POST['salary_grade']??'')),0,20),
            'status'=>in_array($_POST['status']??'', $allowedStatus,true)?$_POST['status']:'Active',
            'account_enabled'=>1,
            'photo'=>null,'password'=>''
        ];
        $validDate=function(string $value,bool $allowEmpty=true):bool{if($value===''&&$allowEmpty)return true;if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$value))return false;[$y,$m,$d]=array_map('intval',explode('-',$value));return checkdate($m,$d,$y);};
        if ($payload['first_name']==='' || $payload['employee_id']==='' || $payload['department']==='' || $payload['position']==='' || strlen($payload['email'])>255 || !filter_var($payload['email'],FILTER_VALIDATE_EMAIL) || !$validDate($payload['birthday']) || !$validDate($payload['date_hired'])) {
            setFlash('Employee ID, name, department, position, valid email, and valid dates are required.','error'); return;
        }
        if ($action==='create' && $payload['status']==='Resigned' && !canPerform('employees','resign',$role)) $this->deny();

        if (isset($_FILES['photo']) && $_FILES['photo']['error']!==UPLOAD_ERR_NO_FILE) {
            $file=$_FILES['photo'];
            if ($file['error']!==UPLOAD_ERR_OK || $file['size']>2*1024*1024) throw new RuntimeException('Invalid or oversized photo.');
            $finfo=new finfo(FILEINFO_MIME_TYPE); $mime=$finfo->file($file['tmp_name']);
            $ext=['image/jpeg'=>'jpg','image/png'=>'png'][$mime]??null;
            if (!$ext) throw new RuntimeException('Only JPG and PNG images are allowed.');
            $dir=APP_ROOT.'/uploads'; if (!is_dir($dir)) mkdir($dir,0755,true);
            $name=bin2hex(random_bytes(16)).'.'.$ext;
            if (!move_uploaded_file($file['tmp_name'],$dir.'/'.$name)) throw new RuntimeException('Photo upload failed.');
            $payload['photo']='uploads/'.$name;
        }

        if ($action === 'update') {
            $targetId = $this->assertUuid((string)($_POST['employee_id_field'] ?? ''), 'employee record');
            $existing = $this->employeeModel->findById($targetId);
            if (!$existing) {
                setFlash('Employee record was not found.', 'error');
                return;
            }
            if (!canPerform('employees','resign',$role)) {
                if (!array_key_exists('status', $_POST)) $payload['status'] = (string)($existing['status'] ?? 'Active');
                if ($payload['status'] === 'Resigned' && ($existing['status'] ?? '') !== 'Resigned') $this->deny();
            }

            $payload['role'] = (string)($existing['role'] ?? 'Employee');
            $payload['account_enabled'] = (int)($existing['account_enabled'] ?? 1);

            if (canPerform('employees','assign_role',$role)) {
                $requestedRole = (string)($_POST['role'] ?? $payload['role']);
                if (!in_array($requestedRole, ['Admin',RECRUITMENT_ADMIN_ROLE,'HR I','HR II','HR III','HR IV','Employee'], true)) {
                    setFlash('Select a valid system role.', 'error');
                    return;
                }
                $payload['role'] = $requestedRole;
                $enabled = (string)($_POST['account_enabled'] ?? '');
                if (!in_array($enabled, ['0','1'], true)) {
                    setFlash('Select whether this account can sign in.', 'error');
                    return;
                }
                $payload['account_enabled'] = (int)$enabled;
            } elseif (in_array($role, ['HR I', RECRUITMENT_ADMIN_ROLE], true) && array_key_exists('role', $_POST)) {
                $hrOneAssignableRoles = ['Employee', 'HR I', 'HR II', 'HR III', 'HR IV'];
                $requestedRole = (string)$_POST['role'];
                if (!in_array((string)($existing['role'] ?? ''), $hrOneAssignableRoles, true)
                    || !in_array($requestedRole, $hrOneAssignableRoles, true)) {
                    $this->deny();
                }
                $payload['role'] = $requestedRole;
            }

            if ($targetId === (string)($_SESSION['user']['id'] ?? '')) {
                $payload['account_enabled'] = 1;
            }

            if (
                ($existing['role'] ?? '') === 'Admin'
                && $this->employeeModel->countActiveAdmins() <= 1
                && ($payload['role'] !== 'Admin' || $payload['account_enabled'] !== 1 || $payload['status'] === 'Resigned')
            ) {
                setFlash('The last sign-in-capable Admin account cannot be disabled, resigned, or assigned another role.', 'error');
                return;
            }
        }
        elseif (canPerform('employees','assign_role',$role)) {
            $requestedRole = (string)($_POST['role'] ?? 'Employee');
            if (!in_array($requestedRole, ['Admin',RECRUITMENT_ADMIN_ROLE,'HR I','HR II','HR III','HR IV','Employee'], true)) {
                setFlash('Select a valid system role.', 'error');
                return;
            }
            $payload['role'] = $requestedRole;
            $enabled = (string)($_POST['account_enabled'] ?? '1');
            if (!in_array($enabled, ['0','1'], true)) {
                setFlash('Select whether this account can sign in.', 'error');
                return;
            }
            $payload['account_enabled'] = (int)$enabled;
        } elseif (in_array($role, ['HR I', RECRUITMENT_ADMIN_ROLE], true) && array_key_exists('role', $_POST)) {
            $requestedRole = (string)$_POST['role'];
            $hrOneAssignableRoles = ['Employee', 'HR I', 'HR II', 'HR III', 'HR IV'];
            if (!in_array($requestedRole, $hrOneAssignableRoles, true)) {
                setFlash('Select a valid employee system role.', 'error');
                return;
            }
            $payload['role'] = $requestedRole;
        }

        if ($action === 'create') {
            $temporaryPassword = (string) ($_POST['temporary_password'] ?? '');
            if (strlen($temporaryPassword) < 12 || !preg_match('/[A-Z]/', $temporaryPassword) || !preg_match('/[a-z]/', $temporaryPassword) || !preg_match('/\d/', $temporaryPassword)) {
                setFlash('Set a temporary password of at least 12 characters with upper/lowercase letters and a number.', 'error');
                return;
            }
            $payload['password'] = $temporaryPassword;
            $newId = $this->employeeModel->create($payload);
            $this->auditLog->record((string)$_SESSION['user']['id'],'create','employee',$payload['employee_id']);
            setFlash('Employee profile created successfully.');
        } elseif ($action === 'update') {
            $id=$this->assertUuid((string)($_POST['employee_id_field']??''),'employee record');
            $resetPassword = (string)($_POST['reset_password'] ?? '');
            if ($resetPassword !== '') {
                if (!canPerform('employees', 'reset_password', $role)) $this->deny();
                if (strlen($resetPassword) < 12 || !preg_match('/[A-Z]/', $resetPassword) || !preg_match('/[a-z]/', $resetPassword) || !preg_match('/\d/', $resetPassword)) {
                    setFlash('Reset password must be at least 12 characters with upper/lowercase letters and a number.', 'error');
                    return;
                }
                $payload['password'] = $resetPassword;
            }
            $this->employeeModel->update($id,$payload);
            if ($id === (string)($_SESSION['user']['id'] ?? '')) {
                $_SESSION['user']['name'] = trim($payload['first_name'].' '.$payload['last_name']);
                $_SESSION['user']['email'] = $payload['email'];
                $_SESSION['user']['phone'] = $payload['phone'];
                $_SESSION['user']['role'] = $payload['role'];
                $_SESSION['user']['department'] = $payload['department'];
                $_SESSION['user']['position'] = $payload['position'];
                $_SESSION['user']['password_changed_at'] = $this->employeeModel->passwordChangedAt($id);
            }
            $this->auditLog->record((string)$_SESSION['user']['id'],'update','employee',$id);
            if ($resetPassword !== '') $this->auditLog->record((string)$_SESSION['user']['id'],'reset_password','employee',$id);
            setFlash('Employee profile updated successfully.');
        }
    }

    private function handlePublicJobApplication(): void
    {
        $wantsJson = str_contains(strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json')
            || (string)($_POST['ajax'] ?? '') === '1';

        $respond = static function (bool $ok, string $message, int $status = 200, array $extra = []) use ($wantsJson): never {
            if ($wantsJson) {
                http_response_code($status);
                header('Content-Type: application/json; charset=utf-8');
                header('Cache-Control: no-store');
                echo json_encode(['ok'=>$ok, 'message'=>$message, ...$extra], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
                exit;
            }
            setFlash($message, $ok ? 'success' : 'error');
            redirect(url('index.php#careers'));
        };

        if (!empty($_POST['website'] ?? '')) {
            $respond(false, 'Your application could not be submitted.', 400);
        }

        $applicationNonce = (string)($_POST['application_nonce'] ?? '');
        if (!validFormNonce('public_job_application', $applicationNonce)) {
            $respond(false, 'This application form has already been submitted or has expired. Please start a new application.', 409);
        }

        $name = trim((string)($_POST['candidate_name'] ?? ''));
        $emailValidation = $this->emailValidation->validate((string)($_POST['email'] ?? ''));
        if (!$emailValidation['valid']) {
            if ($emailValidation['reason'] === 'invalid_format') {
                $respond(false, 'Please enter a valid email address.', 422);
            }
            if ($emailValidation['reason'] === 'no_mail_server') {
                $respond(false, 'The email domain is invalid or cannot receive emails.', 422);
            }
            $respond(false, 'We could not verify the email domain right now. Please try again.', 503);
        }
        $email = $emailValidation['email'];
        $phone = trim((string)($_POST['phone'] ?? ''));
        $position = trim((string)($_POST['position'] ?? ''));
        $message = trim((string)($_POST['cover_message'] ?? ''));
        $department = trim((string)($_POST['department'] ?? 'Administration'));
        $allowedPositions = ['Teacher','Administrative Staff','Guidance Counselor','IT / Systems','Finance / Accounting','Facilities / Support'];

        if (
            $name === '' || strlen($name) > 255 ||
            strlen($phone) > 50 ||
            !in_array($position, $allowedPositions, true) ||
            strlen($message) > 2000
        ) {
            $respond(false, 'Please complete the application with valid information.', 422);
        }

        $db = getDatabaseConnection();
        if (!$db) {
            $respond(false, 'We could not submit your application right now. Please try again.', 503);
        }

        // Defense in depth: the session throttle is useful for browsers, while this
        // database check also limits rapid duplicate submissions across sessions.
        try {
            $recent = $db->prepare('SELECT id FROM recruitment WHERE email=:email AND created_at>=:recent_since LIMIT 1');
            $recent->execute([
                'email'=>$email,
                'recent_since'=>(new DateTimeImmutable())->modify('-20 seconds')->format('Y-m-d H:i:s'),
            ]);
            if ($recent->fetchColumn()) {
                $respond(false, 'An application from this email was just received. Please wait before submitting another one.', 429);
            }
        } catch (Throwable $e) {
            error_log('Recruitment duplicate check failed: '.$e->getMessage());
        }

        try {
            $resumeUpload = $this->storePublicResumeUpload();
        } catch (InvalidArgumentException $e) {
            $respond(false, $e->getMessage(), 422);
        } catch (Throwable $e) {
            error_log('Public recruitment resume upload failed: '.$e->getMessage());
            $respond(false, 'The resume could not be uploaded. Please try again.', 500);
        }

        try {
            $db->beginTransaction();
            $applicationId = $this->recruitmentModel->create([
                'candidate_name'=>$name,
                'department'=>substr($department, 0, 100),
                'status'=>'New',
                'email'=>$email,
                'phone'=>$phone,
                'position'=>$position,
                'cover_message'=>$message,
                'resume_path'=>$resumeUpload['path'] ?? null,
                'resume_name'=>$resumeUpload['name'] ?? null
            ]);
            $notificationCount = $this->notificationModel->createForRoles(
                ['Admin','HR I',RECRUITMENT_ADMIN_ROLE],
                'New job application received from '.$name.'.',
                'recruitment'
            );
            if ($notificationCount === 0) {
                error_log('Public recruitment application '.$applicationId.' was saved without notifications: no eligible recruitment recipients were found.');
            }
            $db->commit();

            // Audit logging is non-blocking for the public application response.
            // The recruitment transaction has already committed, so an audit-log
            // outage must never tell the applicant that a successful application failed.
            try {
                $this->auditLog->record(null,'create','recruitment',$applicationId,['source'=>'public_application','status'=>'New']);
            } catch (Throwable $auditError) {
                error_log('Public recruitment audit log failed: '.$auditError->getMessage());
            }
            consumeFormNonce('public_job_application', $applicationNonce);
            $nextApplicationNonce = formNonce('public_job_application');

            $respond(true, 'Application submitted successfully. Thank you for applying to St. Agnes Academy.', 201, [
                'application_id'=>$applicationId,
                'notification_recipients'=>$notificationCount,
                'status'=>'New',
                'next_application_nonce'=>$nextApplicationNonce
            ]);
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            if (isset($resumeUpload['path'])) $this->removeStoredResume($resumeUpload['path']);
            error_log('Public job application failed: '.$e->getMessage());
            $respond(false, 'We could not submit your application right now. Please try again.', 500);
        }
    }

    private function storePublicResumeUpload(): ?array
    {
        $file = $_FILES['resume'] ?? null;
        if (!is_array($file) || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;

        $uploadError = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
            throw new InvalidArgumentException('Resume PDF must be 5 MB or smaller.');
        }
        if ($uploadError !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])) {
            throw new RuntimeException('Resume upload did not complete successfully.');
        }

        $maxBytes = 5 * 1024 * 1024;
        if ((int)($file['size'] ?? 0) < 1 || (int)$file['size'] > $maxBytes) {
            throw new InvalidArgumentException('Resume PDF must be 5 MB or smaller.');
        }
        if (strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION)) !== 'pdf') {
            throw new InvalidArgumentException('Please attach your resume as a PDF file.');
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $handle = fopen($file['tmp_name'], 'rb');
        $signature = $handle === false ? false : fread($handle, 5);
        if (is_resource($handle)) fclose($handle);
        if ($mime !== 'application/pdf' || $signature !== '%PDF-') {
            throw new InvalidArgumentException('The uploaded file is not a valid PDF.');
        }

        $directory = APP_ROOT.'/uploads/recruitment';
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new RuntimeException('The private resume directory could not be created.');
        }
        $storedName = bin2hex(random_bytes(16)).'.pdf';
        if (!move_uploaded_file($file['tmp_name'], $directory.'/'.$storedName)) {
            throw new RuntimeException('The uploaded resume could not be saved.');
        }

        return [
            'path'=>$storedName,
            'name'=>substr(basename((string)$file['name']), 0, 255),
        ];
    }

    private function removeStoredResume(string $storedName): void
    {
        if (!preg_match('/^[a-f0-9]{32}\.pdf$/', $storedName)) return;
        $path = APP_ROOT.'/uploads/recruitment/'.$storedName;
        if (is_file($path) && !unlink($path)) {
            error_log('Could not remove stored recruitment resume: '.$storedName);
        }
    }

    private function downloadRecruitmentResume(): void
    {
        header('Cache-Control: private, no-store');
        $id = trim((string)($_GET['id'] ?? ''));
        if (!preg_match('/^[0-9a-fA-F-]{36}$/', $id)) {
            http_response_code(404);
            exit('Resume not found.');
        }
        $resume = $this->recruitmentModel->resumeForApplicant($id);
        $storedName = (string)($resume['resume_path'] ?? '');
        if (!$resume || !preg_match('/^[a-f0-9]{32}\.pdf$/', $storedName)) {
            http_response_code(404);
            exit('Resume not found.');
        }

        $path = APP_ROOT.'/uploads/recruitment/'.$storedName;
        if (!is_file($path)) {
            http_response_code(404);
            exit('Resume not found.');
        }
        $downloadName = preg_replace('/[^A-Za-z0-9._-]/', '_', basename((string)($resume['resume_name'] ?? 'resume.pdf')));
        if ($downloadName === '' || !str_ends_with(strtolower($downloadName), '.pdf')) $downloadName = 'resume.pdf';

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="'.$downloadName.'"');
        header('Content-Length: '.(string)filesize($path));
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    private function handleRecruitmentAction(): void
    {
        $role=(string)($_SESSION['user']['role']??'');
        $action=(string)$_POST['recruitment_action'];
        $applicantId=trim((string)($_POST['recruitment_id']??''));

        if (!in_array($action, ['create','update','delete'], true)) {
            setFlash('Invalid applicant action.', 'error');
            return;
        }

        if ($action === 'delete') {
            if (!canPerform('recruitment', 'delete', $role)) $this->deny();
            if (!preg_match('/^[0-9a-fA-F-]{36}$/', $applicantId)) {
                setFlash('Invalid applicant record.', 'error');
                return;
            }
            $resume = $this->recruitmentModel->resumeForApplicant($applicantId);
            $this->recruitmentModel->delete($applicantId);
            if (is_string($resume['resume_path'] ?? null)) $this->removeStoredResume($resume['resume_path']);
            $this->auditLog->record((string)$_SESSION['user']['id'], 'delete', 'recruitment', $applicantId);
            setFlash('Applicant record has been removed.');
            return;
        }

        if (!canPerform('recruitment', $action, $role)) $this->deny();
        if ($action === 'update' && !preg_match('/^[0-9a-fA-F-]{36}$/', $applicantId)) {
            setFlash('Invalid applicant record.', 'error');
            return;
        }

        $requestedStatus=(string)($_POST['status']??'New');
        $allowedStatuses=['New','Shortlisted','Interview','Accepted','Rejected'];
        if (!in_array($requestedStatus, $allowedStatuses, true)) {
            setFlash('Please choose a valid applicant status.', 'error');
            return;
        }
        if ($requestedStatus === 'Accepted' && !canPerform('recruitment', 'accept', $role)) $this->deny();

        $payload=[
            'candidate_name'=>substr(trim((string)($_POST['candidate_name']??'')),0,255),
            'department'=>substr(trim((string)($_POST['department']??'')),0,100),
            'status'=>$requestedStatus,
            'email'=>strtolower(trim((string)($_POST['email']??''))),
            'phone'=>substr(trim((string)($_POST['phone']??'')),0,50),
            'position'=>substr(trim((string)($_POST['position']??'Teacher')),0,100),
            'cover_message'=>substr(trim((string)($_POST['cover_message']??'')),0,2000)
        ];
        $allowedPositions = ['Teacher','Administrative Staff','Guidance Counselor','IT / Systems','Finance / Accounting','Facilities / Support'];
        if (
            $payload['candidate_name'] === '' ||
            strlen($payload['candidate_name']) > 255 ||
            !filter_var($payload['email'], FILTER_VALIDATE_EMAIL) ||
            strlen($payload['email']) > 255 ||
            strlen($payload['department']) > 100 ||
            !in_array($payload['position'], $allowedPositions, true) ||
            strlen($payload['phone']) > 50 ||
            strlen($payload['cover_message']) > 2000
        ) {
            setFlash('Please enter valid applicant details before saving.', 'error');
            return;
        }
        if ($action==='create') {
            $id=$this->recruitmentModel->create($payload);
            $this->auditLog->record((string)$_SESSION['user']['id'],'create','recruitment',$id);
            setFlash('Applicant added to the recruitment pipeline.');
        } else {
            $this->recruitmentModel->update($applicantId,$payload);
            $this->auditLog->record((string)$_SESSION['user']['id'],'update','recruitment',$applicantId,['status'=>$payload['status']]);
            setFlash('Applicant record has been updated.');
        }
    }


    private function assertUuid(string $id, string $label): string
    {
        $id=trim($id); if(!preg_match('/^[0-9a-fA-F-]{36}$/',$id)) throw new RuntimeException('Invalid '.$label.'.'); return $id;
    }

    private function validDateValue(string $value, bool $allowEmpty=false): bool
    {
        if($value==='' && $allowEmpty) return true; if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$value)) return false; [$y,$m,$d]=array_map('intval',explode('-',$value)); return checkdate($m,$d,$y);
    }

    private function handlePayrollAction(): void
    {
        $role=(string)($_SESSION['user']['role']??'');
        $action=(string)($_POST['payroll_action']??'');
        if(!canPerform('payroll',$action,$role))$this->deny();
        if($action==='delete'){$id=$this->assertUuid((string)($_POST['payroll_id']??''),'payroll record');$this->employeeModel->deletePayroll($id);$this->auditLog->record((string)$_SESSION['user']['id'],'delete','payroll',$id);setFlash('Payroll record removed successfully.');return;}
        if($action==='archive'){$id=$this->assertUuid((string)($_POST['payroll_id']??''),'payroll record');$this->employeeModel->archivePayroll($id);$this->auditLog->record((string)$_SESSION['user']['id'],'archive','payroll',$id);setFlash('Payroll record archived successfully.');return;}
        if($action==='unarchive'){$id=$this->assertUuid((string)($_POST['payroll_id']??''),'payroll record');$this->employeeModel->unarchivePayroll($id);$this->auditLog->record((string)$_SESSION['user']['id'],'unarchive','payroll',$id);setFlash('Payroll record restored successfully.');return;}
        if($action==='update'&&!canFinalizeHrActions($role)){
            $existing=$this->employeeModel->payrollRecord($this->assertUuid((string)($_POST['payroll_id']??''),'payroll record'));
            if(!$existing||($existing['status']??'')==='Archived')$this->deny();
        }
        $employeeId=$this->assertUuid((string)($_POST['employee_id']??''),'employee'); $period=trim((string)($_POST['pay_period']??'')); $basic=(float)($_POST['basic_salary']??0); $deductions=(float)($_POST['deductions']??0); $status=in_array($_POST['status']??'', ['Ready','Processing','Paid','On Hold'],true)?(string)$_POST['status']:'Ready'; $position=trim((string)($_POST['position']??''));
        if (!canFinalizeHrActions($role) && in_array((string)($_POST['status']??''), ['Paid','Archived'], true)) $this->deny();
        $period=$this->normalizePayrollPeriod($period);
        if($period===null||$basic<0||$deductions<0||$deductions>$basic){setFlash('Enter a valid monthly pay period and non-negative amounts; deductions cannot exceed basic salary.','error');return;}
        if(!$this->employeeModel->findById($employeeId)){setFlash('Employee record was not found.','error');return;}
        if($position!=='' && strlen($position)>100){setFlash('Role must be 100 characters or fewer.','error');return;}
        if (!canFinalizeHrActions($role) && $status==='Paid') $this->deny();
        $payload=['pay_period'=>$period,'basic_salary'=>number_format($basic,2,'.',''),'deductions'=>number_format($deductions,2,'.',''),'sss_contribution'=>'0.00','philhealth_contribution'=>'0.00','pagibig_contribution'=>'0.00','other_deductions'=>number_format($deductions,2,'.',''),'status'=>$status];
        if($action==='create'){$payload['employee_id']=$employeeId;if($position!==''){$this->employeeModel->updateEmployeePosition($employeeId,$position);} $id=$this->employeeModel->createPayroll($payload);$this->auditLog->record((string)$_SESSION['user']['id'],'create','payroll',$id);setFlash('Payroll record added successfully.');return;}
        if($action==='update'){$id=$this->assertUuid((string)($_POST['payroll_id']??''),'payroll record');$payload['employee_id']=$employeeId;if($position!==''){$this->employeeModel->updateEmployeePosition($employeeId,$position);} $this->employeeModel->updatePayroll($id,$payload);$this->auditLog->record((string)$_SESSION['user']['id'],'update','payroll',$id);setFlash('Payroll record updated successfully.');return;}
        setFlash('Unknown payroll action.','error');
    }

    private function handlePayrollApi(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if (!isset($_SESSION['user'])) {
            $this->payrollApiResponse(401, ['error' => 'Authentication required.']);
        }
        $role=(string)($_SESSION['user']['role']??'');
        $canManage=canPerform('payroll','create',$role);
        $isEmployee=$role==='Employee';
        if (!$canManage && !$isEmployee) {
            $this->payrollApiResponse(403, ['error' => 'Insufficient permissions.']);
        }

        $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $id = trim((string)($_GET['id'] ?? ''));
        if (!in_array($method, ['GET', 'POST', 'PATCH', 'DELETE'], true)) {
            header('Allow: GET, POST, PATCH, DELETE');
            $this->payrollApiResponse(405, ['error' => 'Method not allowed.']);
        }
        $requiredAction = ['GET'=>'view','POST'=>'create','PATCH'=>'update','DELETE'=>'archive'][$method];
        if (!canPerform('payroll', $requiredAction, $role)) {
            $this->payrollApiResponse(403, ['error' => 'Insufficient permissions.']);
        }
        if ($method !== 'GET') {
            $csrfToken = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
            if ($csrfToken === '' || !hash_equals((string)($_SESSION['csrf_token'] ?? ''), $csrfToken)) {
                $this->payrollApiResponse(403, ['error' => 'Invalid CSRF token.']);
            }
        }

        try {
            if ($method === 'GET') {
                if ($id === '') {
                    $records=$canManage?$this->employeeModel->payrollRecords():$this->employeeModel->payrollRecordsForEmployee((string)$_SESSION['user']['id']);
                    $this->payrollApiResponse(200, ['data' => $records]);
                }
                $id = $this->payrollApiUuid($id, 'payroll record');
                $record = $this->employeeModel->payrollRecord($id);
                if ($isEmployee && ($record['employee_id'] ?? '') !== (string)$_SESSION['user']['id']) $record=null;
                $this->payrollApiResponse($record ? 200 : 404, $record ? ['data' => $record] : ['error' => 'Payroll record not found.']);
            }

            if (!$canManage) {
                $this->payrollApiResponse(403, ['error' => 'Employees may only view their own payroll records.']);
            }

            if ($method === 'POST' && $id !== '') {
                $this->payrollApiResponse(405, ['error' => 'POST is only supported on the payroll collection.']);
            }
            if ($method !== 'POST' && $id === '') {
                $this->payrollApiResponse(400, ['error' => 'A payroll record ID is required.']);
            }

            $body = [];
            if ($method !== 'DELETE') {
                $body = json_decode((string)file_get_contents('php://input'), true);
                if (!is_array($body)) {
                    $this->payrollApiResponse(400, ['error' => 'Request body must be a JSON object.']);
                }
            }

            if ($method === 'POST') {
                if (!canFinalizeHrActions((string)$_SESSION['user']['role']) && (string)($body['status'] ?? '') === 'Paid') {
                    $this->payrollApiResponse(403, ['error' => 'Only Admin can give final payroll approval.']);
                }
                $employeeId = $this->payrollApiUuid((string)($body['employee_id'] ?? ''), 'employee');
                $payload = $this->validatedPayrollApiPayload($body);
                $payload['employee_id'] = $employeeId;
                if (!$this->employeeModel->findById($employeeId)) {
                    $this->payrollApiResponse(422, ['error' => 'Employee record was not found.']);
                }
                $recordId = $this->employeeModel->createPayroll($payload);
                $this->auditLog->record((string)$_SESSION['user']['id'], 'create', 'payroll', $recordId);
                header('Location: /api/payroll/'.$recordId);
                $this->payrollApiResponse(201, ['data' => $this->employeeModel->payrollRecord($recordId)]);
            }

            $id = $this->payrollApiUuid($id, 'payroll record');
            $existing = $this->employeeModel->payrollRecord($id);
            if (!$existing) {
                $this->payrollApiResponse(404, ['error' => 'Payroll record not found.']);
            }
            if (!canFinalizeHrActions((string)$_SESSION['user']['role'])) {
                if (($existing['status'] ?? '') === 'Archived') {
                    if ($method === 'PATCH' && (string)($body['status'] ?? '') === 'Ready'
                        && canPerform('payroll', 'unarchive', $role)) {
                        $this->employeeModel->unarchivePayroll($id);
                        $this->auditLog->record((string)$_SESSION['user']['id'], 'unarchive', 'payroll', $id);
                        $this->payrollApiResponse(200, ['data' => $this->employeeModel->payrollRecord($id)]);
                    }
                    $this->payrollApiResponse(403, ['error' => 'Restore this archived record before editing it.']);
                }
                if (array_key_exists('status', $body) && in_array((string)$body['status'], ['Paid','Archived'], true)) {
                    $this->payrollApiResponse(403, ['error' => 'Only Admin can finalize payroll records.']);
                }
            }
            if ($method === 'DELETE') {
                if (!canPerform('payroll', 'archive', $role)) {
                    $this->payrollApiResponse(403, ['error' => 'Insufficient permissions to archive payroll records.']);
                }
                $this->employeeModel->archivePayroll($id);
                $this->auditLog->record((string)$_SESSION['user']['id'], 'archive', 'payroll', $id);
                $this->payrollApiResponse(200, ['data' => $this->employeeModel->payrollRecord($id)]);
            }

            $merged = array_merge($existing, $body);
            $employeeId = $this->payrollApiUuid((string)($merged['employee_id'] ?? ''), 'employee');
            $payload = $this->validatedPayrollApiPayload($merged);
            $payload['employee_id'] = $employeeId;
            if (substr((string)$existing['pay_period'], 0, 7) === substr($payload['pay_period'], 0, 7)) {
                $payload['pay_period'] = (string)$existing['pay_period'];
            }
            if (!$this->employeeModel->findById($employeeId)) {
                $this->payrollApiResponse(422, ['error' => 'Employee record was not found.']);
            }
            $this->employeeModel->updatePayroll($id, $payload);
            $this->auditLog->record((string)$_SESSION['user']['id'], 'update', 'payroll', $id);
            $this->payrollApiResponse(200, ['data' => $this->employeeModel->payrollRecord($id)]);
        } catch (InvalidArgumentException $e) {
            $this->payrollApiResponse(422, ['error' => $e->getMessage()]);
        } catch (PDOException $e) {
            error_log('Payroll API database request failed: '.$e->getMessage());
            if ($e->getCode() === '23000') {
                $this->payrollApiResponse(409, ['error' => 'This employee already has a payroll record for the selected month.']);
            }
            $message = 'The payroll request could not be completed.';
            if ((getenv('APP_ENV') ?: 'development') !== 'production') $message .= ' '.$e->getMessage();
            $this->payrollApiResponse(500, ['error' => $message]);
        } catch (Throwable $e) {
            error_log('Payroll API request failed: '.$e->getMessage());
            $message = 'The payroll request could not be completed.';
            if ((getenv('APP_ENV') ?: 'development') !== 'production') $message .= ' '.$e->getMessage();
            $this->payrollApiResponse(500, ['error' => $message]);
        }
    }

    private function validatedPayrollApiPayload(array $input): array
    {
        $period = $this->normalizePayrollPeriod(trim((string)($input['pay_period'] ?? '')));
        $basic = filter_var($input['basic_salary'] ?? null, FILTER_VALIDATE_FLOAT);
        $componentNames = ['sss_contribution', 'philhealth_contribution', 'pagibig_contribution', 'other_deductions'];
        $components = [];
        $hasComponents = false;
        foreach ($componentNames as $name) {
            $hasComponents = $hasComponents || array_key_exists($name, $input);
            $amount = filter_var($input[$name] ?? 0, FILTER_VALIDATE_FLOAT);
            if ($amount === false || !is_finite((float)$amount) || $amount < 0) {
                throw new InvalidArgumentException('Payroll deductions must be valid non-negative amounts.');
            }
            $components[$name] = (float)number_format((float)$amount, 2, '.', '');
        }
        if (!$hasComponents) {
            $legacyDeductions = filter_var($input['deductions'] ?? 0, FILTER_VALIDATE_FLOAT);
            if ($legacyDeductions === false || !is_finite((float)$legacyDeductions) || $legacyDeductions < 0) {
                throw new InvalidArgumentException('Payroll deductions must be valid non-negative amounts.');
            }
            $components['other_deductions'] = (float)$legacyDeductions;
        }
        $deductions = round(array_sum($components), 2);
        $status = (string)($input['status'] ?? 'Ready');
        if ($period === null || $basic === false || !is_finite((float)$basic) || $basic < 0 || $deductions > $basic) {
            throw new InvalidArgumentException('Provide a valid monthly pay period and non-negative amounts; deductions cannot exceed basic salary.');
        }
        if (!in_array($status, ['Ready', 'Processing', 'Paid', 'On Hold', 'Archived'], true)) {
            throw new InvalidArgumentException('Invalid payroll status.');
        }
        return [
            'pay_period' => $period,
            'basic_salary' => number_format((float)$basic, 2, '.', ''),
            'deductions' => number_format($deductions, 2, '.', ''),
            'sss_contribution' => number_format($components['sss_contribution'], 2, '.', ''),
            'philhealth_contribution' => number_format($components['philhealth_contribution'], 2, '.', ''),
            'pagibig_contribution' => number_format($components['pagibig_contribution'], 2, '.', ''),
            'other_deductions' => number_format($components['other_deductions'], 2, '.', ''),
            'status' => $status,
        ];
    }

    private function normalizePayrollPeriod(string $period): ?string
    {
        if (preg_match('/^(\d{4})-(\d{2})$/', $period, $matches)) {
            $year = (int)$matches[1];
            $month = (int)$matches[2];
            return checkdate($month, 1, $year) ? sprintf('%04d-%02d-01', $year, $month) : null;
        }
        if ($this->validDateValue($period)) {
            return substr($period, 0, 7).'-01';
        }
        return null;
    }

    private function payrollApiUuid(string $id, string $label): string
    {
        $id = trim($id);
        if (!preg_match('/^[0-9a-fA-F-]{36}$/', $id)) {
            throw new InvalidArgumentException('Invalid '.$label.'.');
        }
        return $id;
    }

    private function payrollApiResponse(int $status, array $body): never
    {
        http_response_code($status);
        echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function handleBenefitAction(): void
    {
        $role=(string)($_SESSION['user']['role']??'');
        $action=(string)($_POST['benefit_action']??'');
        if(!canPerform('benefits',$action,$role)) $this->deny();
        if($action==='delete'){$id=$this->assertUuid((string)($_POST['benefit_id']??''),'benefit record');$this->employeeModel->deleteBenefit($id);$this->auditLog->record((string)$_SESSION['user']['id'],'delete','benefit',$id);setFlash('Benefit enrollment removed.');return;}
        $employeeId=$this->assertUuid((string)($_POST['employee_id']??''),'employee');$name=substr(trim((string)($_POST['benefit_name']??'')),0,100);$status=in_array($_POST['status']??'', ['Active','Inactive','Pending'],true)?(string)$_POST['status']:'Active';$date=trim((string)($_POST['enrolled_on']??date('Y-m-d')));
        if($name===''||!$this->validDateValue($date)){setFlash('Benefit name and valid enrollment date are required.','error');return;}
        $payload=['employee_id'=>$employeeId,'benefit_name'=>$name,'status'=>$status,'enrolled_on'=>$date];
        if($action==='create'){$id=$this->employeeModel->createBenefit($payload);$this->auditLog->record((string)$_SESSION['user']['id'],'create','benefit',$id);setFlash('Benefit enrollment added.');return;}
        if($action==='update'){$id=$this->assertUuid((string)($_POST['benefit_id']??''),'benefit record');$this->employeeModel->updateBenefit($id,$payload);$this->auditLog->record((string)$_SESSION['user']['id'],'update','benefit',$id);setFlash('Benefit enrollment updated.');return;}
        setFlash('Unknown benefits action.','error');
    }

    private function handleTrainingAction(): void
    {
        $role=(string)($_SESSION['user']['role']??'');
        $action=(string)($_POST['training_action']??'');
        if(!canPerform('training',$action,$role)) $this->deny();
        if($action==='delete'){$id=$this->assertUuid((string)($_POST['training_id']??''),'training record');$this->employeeModel->deleteTraining($id);$this->auditLog->record((string)$_SESSION['user']['id'],'delete','training',$id);setFlash('Training record removed.');return;}
        $employeeId=trim((string)($_POST['employee_id']??''));if($employeeId!=='')$employeeId=$this->assertUuid($employeeId,'employee');$program=substr(trim((string)($_POST['program_name']??'')),0,200);$date=trim((string)($_POST['training_date']??''));$facilitator=substr(trim((string)($_POST['facilitator']??'HR Department')),0,150);$status=in_array($_POST['status']??'', ['Scheduled','Completed','Cancelled'],true)?(string)$_POST['status']:'Scheduled';
        if($program===''||!$this->validDateValue($date)||$facilitator===''){setFlash('Training program, date, and facilitator are required.','error');return;}
        $payload=['employee_id'=>$employeeId,'program_name'=>$program,'training_date'=>$date,'facilitator'=>$facilitator,'status'=>$status];
        if($action==='create'){$id=$this->employeeModel->createTraining($payload);$this->auditLog->record((string)$_SESSION['user']['id'],'create','training',$id);setFlash('Training record added.');return;}
        if($action==='update'){$id=$this->assertUuid((string)($_POST['training_id']??''),'training record');$this->employeeModel->updateTraining($id,$payload);$this->auditLog->record((string)$_SESSION['user']['id'],'update','training',$id);setFlash('Training record updated.');return;}
        setFlash('Unknown training action.','error');
    }

    private function handleDisciplinaryAction(): void
    {
        $role=(string)($_SESSION['user']['role']??''); $isEmployee=$role==='Employee';
        $action=(string)($_POST['disciplinary_action']??'');
        if(!canPerform('disciplinary',$action,$role))$this->deny();
        $disciplinaryId=trim((string)($_POST['disciplinary_id']??''));
        $existingStatus=null;
        if ($action==='update' && !array_key_exists('status', $_POST)) {
            $disciplinaryId=$this->assertUuid($disciplinaryId,'case record');
            $existingStatus=$this->employeeModel->disciplinaryStatus($disciplinaryId);
        }
        if($action==='delete'){$id=$this->assertUuid((string)($_POST['disciplinary_id']??''),'case record');$this->employeeModel->deleteDisciplinary($id);$this->auditLog->record((string)$_SESSION['user']['id'],'delete','disciplinary_action',$id);setFlash('Case record removed.');return;}
        $requestedStatus=$isEmployee?'Open':(string)($_POST['status']??$existingStatus??'Open');
        if (array_key_exists('status', $_POST) && in_array($requestedStatus,['Resolved','Closed'],true)
            && !canPerform('disciplinary',$requestedStatus==='Resolved'?'resolve':'close',$role)) $this->deny();
        $employeeId=$isEmployee?(string)$_SESSION['user']['id']:$this->assertUuid((string)($_POST['employee_id']??''),'employee');$date=trim((string)($_POST['case_date']??date('Y-m-d')));$type=substr(trim((string)($_POST['case_type']??'')),0,100);$status=in_array($requestedStatus, ['Open','Under Review','Resolved','Closed'],true)?$requestedStatus:'Open';$notes=substr(trim((string)($_POST['notes']??'')),0,1000);
        if($type===''||!$this->validDateValue($date)){setFlash('Case type and valid case date are required.','error');return;}
        $payload=['employee_id'=>$employeeId,'case_date'=>$date,'case_type'=>$type,'status'=>$status,'notes'=>$notes];
        if($action==='create'){$id=$this->employeeModel->createDisciplinary($payload);$this->auditLog->record((string)$_SESSION['user']['id'],'create','disciplinary_action',$id);setFlash('Disciplinary/grievance case added.');return;}
        if($action==='update'){$id=$this->assertUuid($disciplinaryId,'case record');$this->employeeModel->updateDisciplinary($id,$payload);$this->auditLog->record((string)$_SESSION['user']['id'],'update','disciplinary_action',$id);setFlash('Case record updated.');return;}
        setFlash('Unknown disciplinary action.','error');
    }

    private function handlePerformanceAction(): void
    {
        $role=(string)($_SESSION['user']['role']??'');
        if(!hasAccess('performance',$role)){$this->deny();}
        $action=(string)($_POST['performance_action']??'');
        if($action==='create'){
            if(!canPerform('performance','create',$role)){$this->deny();}
            $employeeId=trim((string)($_POST['employee_id']??''));
            $reviewDate=trim((string)($_POST['review_date']??date('Y-m-d')));
            $rating=(float)($_POST['rating']??0);
            if(!preg_match('/^[0-9a-fA-F-]{36}$/',$employeeId)||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$reviewDate)||$rating<0||$rating>5){setFlash('Please provide valid performance review details.','error');return;}
            $target=$this->employeeModel->findById($employeeId);
            if(!$target){setFlash('Employee record was not found.','error');return;}
            $feedback=[];
            foreach(['Student','Peer','Supervisor'] as $type){
                $feedbackRating=(float)($_POST[strtolower($type).'_rating']??0);
                if($feedbackRating<0 || $feedbackRating>5){
                    setFlash('Each performance rating must be between 0 and 5.', 'error');
                    return;
                }
                $feedback[$type]=[
                    'rating'=>$feedbackRating,
                    'comments'=>substr(trim((string)($_POST[strtolower($type).'_comments']??'')),0,2000)
                ];
            }
            $id=$this->employeeModel->createPerformanceReview(['employee_id'=>$employeeId,'review_date'=>$reviewDate,'rating'=>$rating,'status'=>'Draft','comments'=>substr(trim((string)($_POST['comments']??'')),0,1000),'feedback'=>$feedback]);
            $this->auditLog->record((string)$_SESSION['user']['id'],'create','performance_review',$id);
            $this->notificationModel->create($employeeId,'A new performance evaluation has been recorded for your HR profile.','performance');
        }
        if($action==='ai_analyze'){
            if(!canPerform('performance','analyze',$role)){$this->deny();}
            $reviewId=trim((string)($_POST['review_id']??''));
            if(!preg_match('/^[0-9a-fA-F-]{36}$/',$reviewId)){setFlash('Invalid performance review.','error');return;}
            $reviewOwner=$this->employeeModel->performanceReviewEmployee($reviewId);
            if(!$reviewOwner){setFlash('Performance review was not found.','error');return;}
            $feedback=$this->employeeModel->getPerformanceFeedback($reviewId);
            $workload=$this->employeeModel->workloadForReview($reviewId);
            $analysis=$this->claude->analyze($feedback,$workload);
            $this->employeeModel->updatePerformanceAnalysis($reviewId,$analysis);
            $this->auditLog->record((string)$_SESSION['user']['id'],'ai_analyze','performance_review',$reviewId,['provider'=>$analysis['provider']]);
            setFlash('AI-assisted performance summary updated. Human review remains required.');return;
        }
        setFlash('Unknown performance action.','error');
    }

    private function handleCredentialAction(): void
    {
        $role=(string)($_SESSION['user']['role']??'');
        if(!hasAccess('credentials',$role)){$this->deny();}
        $action=(string)($_POST['credential_action']??'');
        if(!canPerform('credentials',$action,$role)){$this->deny();}
        $payload=[
            'employee_id'=>trim((string)($_POST['employee_id']??'')),
            'credential_type'=>substr(trim((string)($_POST['credential_type']??'')),0,120),
            'credential_name'=>substr(trim((string)($_POST['credential_name']??'')),0,200),
            'issued_date'=>trim((string)($_POST['issued_date']??'')),
            'expiry_date'=>trim((string)($_POST['expiry_date']??'')),
            'verification_status'=>in_array($_POST['verification_status']??'', ['Pending','Verified','Expired'],true)?$_POST['verification_status']:'Pending',
            'reference_no'=>substr(trim((string)($_POST['reference_no']??'')),0,120),
            'notes'=>substr(trim((string)($_POST['notes']??'')),0,1000),
        ];
        if($action==='create'){$id=$this->employeeModel->createCredential($payload);$this->auditLog->record((string)$_SESSION['user']['id'],'create','credential',$id);setFlash('Credential record added.');return;}
        if($action==='update'){$id=trim((string)($_POST['credential_id']??''));if(!preg_match('/^[0-9a-fA-F-]{36}$/',$id)){setFlash('Invalid credential record.','error');return;}$this->employeeModel->updateCredential($id,$payload);$this->auditLog->record((string)$_SESSION['user']['id'],'update','credential',$id);setFlash('Credential record updated.');return;}
        if($action==='delete'){$id=trim((string)($_POST['credential_id']??''));if(!preg_match('/^[0-9a-fA-F-]{36}$/',$id)){setFlash('Invalid credential record.','error');return;}$this->employeeModel->deleteCredential($id);$this->auditLog->record((string)$_SESSION['user']['id'],'delete','credential',$id);setFlash('Credential record removed.');return;}
        setFlash('Unknown credential action.','error');
    }

    private function renderJsonFeed(string $page): never
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        $role=(string)($_SESSION['user']['role']??'');
        if (!hasAccess('dashboard',$role)) { http_response_code(403); echo json_encode(['error'=>'Forbidden']); exit; }
        $userId=(string)$_SESSION['user']['id'];
        $isPrivileged=$role==='Admin' || in_array($role,HR_ROLES,true);
        $canRecruit=hasAccess('recruitment',$role);
        $canViewAnalytics=canPerform('analytics','view',$role);
        $canViewMonthlyActivity=$this->canViewMonthlyDashboardActivity($role);
        if ($page==='notification_feed') {
            echo json_encode(['notifications'=>$this->notificationModel->getUnreadForUser($userId),'unread_count'=>$this->notificationModel->getUnreadCount($userId)], JSON_UNESCAPED_SLASHES);
            exit;
        }
        $stats=$this->employeeModel->dashboardStats($userId,$isPrivileged);
        $applicants=$canRecruit?$this->recruitmentModel->all():[];
        $stats=array_merge($stats,$this->recruitmentDashboardStats($applicants));
        if ($role === 'HR II') {
            $stats['attendance_rate_label'] = number_format((float)($stats['attendance'] ?? 0), 1).'%';
            try {
                $payrollOverview = $this->employeeModel->hr2PayrollOverview();
                $stats['payroll_period_label'] = (string)$payrollOverview['current_period_label'];
                $stats['payroll_gross'] = (float)$payrollOverview['gross_salary'];
                $stats['payroll_gross_label'] = (string)$payrollOverview['gross_label'];
            } catch (Throwable $e) {
                error_log('HR II payroll feed load failed: '.$e->getMessage());
            }
        }
        $recruitmentTrend=$canViewAnalytics?$this->buildRecruitmentTrend($applicants):[];
        $monthlyActivity=$canViewMonthlyActivity?$this->employeeModel->dashboardActivityForMonth(date('Y-m')):null;
        $monthlyActivityByMonth=$canViewMonthlyActivity?$this->employeeModel->dashboardActivityForYear((int)date('Y')):[];
        $recent=array_slice($applicants,0,5);
        echo json_encode([
            'stats' => $stats,
            'notifications' => $this->notificationModel->getUnreadForUser($userId),
            'unread_count' => $this->notificationModel->getUnreadCount($userId),
            'recent_recruitment' => $recent,
            'recruitment_over_time' => $recruitmentTrend,
            'monthly_activity' => $monthlyActivity,
            'monthly_activity_by_month' => $monthlyActivityByMonth,
            'recent_activity' => canPerform('audit','view',$role)
                ? $this->employeeModel->auditRecent(10)
                : [],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function renderSupabaseRealtimeToken(): never
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('X-Content-Type-Options: nosniff');
        $role=(string)($_SESSION['user']['role']??'');
        if (!hasAccess('recruitment',$role)) {
            http_response_code(403);
            echo json_encode(['ok'=>false,'error'=>'Forbidden']);
            exit;
        }
        $jwtSecret=trim((string)(getenv('SUPABASE_JWT_SECRET') ?: ''));
        if ($jwtSecret==='') {
            http_response_code(503);
            echo json_encode(['ok'=>false,'error'=>'Realtime bridge is not configured']);
            exit;
        }
        $now=time();
        $header=self::base64Url(json_encode(['alg'=>'HS256','typ'=>'JWT'],JSON_UNESCAPED_SLASHES));
        $payload=self::base64Url(json_encode([
            'sub'=>(string)$_SESSION['user']['id'],
            'role'=>'authenticated',
            'app_role'=>$role,
            'iat'=>$now,
            'exp'=>$now+600,
        ],JSON_UNESCAPED_SLASHES));
        $signature=self::base64Url(hash_hmac('sha256',$header.'.'.$payload,$jwtSecret,true));
        echo json_encode(['ok'=>true,'token'=>$header.'.'.$payload.'.'.$signature,'expires_at'=>$now+600],JSON_UNESCAPED_SLASHES);
        exit;
    }

    private static function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private static function uuidV4(): string
    {
        $bytes=random_bytes(16);
        $bytes[6]=chr((ord($bytes[6])&0x0f)|0x40);
        $bytes[8]=chr((ord($bytes[8])&0x3f)|0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s',str_split(bin2hex($bytes),4));
    }

    private function renderRealtimeStream(): never
    {
        $role=(string)($_SESSION['user']['role']??'');
        if (!hasAccess('recruitment',$role)) {
            http_response_code(403);
            header('Content-Type: text/event-stream; charset=utf-8');
            echo "event: error\ndata: {\"message\":\"Forbidden\"}\n\n";
            exit;
        }
        $canViewAnalytics=canPerform('analytics','view',$role);
        $canViewMonthlyActivity=$this->canViewMonthlyDashboardActivity($role);
        $db=getDatabaseConnection();
        if (!$db) {
            http_response_code(503);
            header('Content-Type: text/event-stream; charset=utf-8');
            echo "event: error\ndata: {\"message\":\"Database unavailable\"}\n\n";
            exit;
        }

        header('Content-Type: text/event-stream; charset=utf-8');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no');
        header('Content-Encoding: none');
        header('X-Content-Type-Options: nosniff');
        echo "retry: 2000\n\n";
        flush();
        if (function_exists('session_write_close')) { session_write_close(); }
        @set_time_limit(25);
        @ini_set('output_buffering','off');
        @ini_set('zlib.output_compression','0');
        while (ob_get_level() > 0) { @ob_end_flush(); }
        @ob_implicit_flush(true);

        $snapshot = function () use ($db, $role): array {
            $sql="SELECT
                (SELECT COUNT(*) FROM recruitment) AS recruitment_count,
                (SELECT COALESCE(MAX(updated_at),'1970-01-01 00:00:00') FROM recruitment) AS recruitment_updated,
                (SELECT COUNT(*) FROM notifications WHERE is_read=false) AS unread_notifications,
                (SELECT COALESCE(MAX(created_at),'1970-01-01 00:00:00') FROM notifications) AS notification_created,
                (SELECT COALESCE(MAX(updated_at),'1970-01-01 00:00:00') FROM attendance) AS attendance_updated,
                (SELECT COALESCE(MAX(updated_at),'1970-01-01 00:00:00') FROM leave_requests) AS leave_updated,
                (SELECT COALESCE(MAX(updated_at),'1970-01-01 00:00:00') FROM overtime_requests) AS overtime_updated,
                (SELECT COALESCE(MAX(updated_at),'1970-01-01 00:00:00') FROM payroll) AS payroll_updated,
                (SELECT COALESCE(MAX(updated_at),'1970-01-01 00:00:00') FROM employees) AS employees_updated,
                (SELECT COALESCE(MAX(updated_at),'1970-01-01 00:00:00') FROM benefits) AS benefits_updated,
                (SELECT COALESCE(MAX(updated_at),'1970-01-01 00:00:00') FROM performance_reviews) AS performance_updated,
                (SELECT COALESCE(MAX(updated_at),'1970-01-01 00:00:00') FROM performance_feedback) AS feedback_updated,
                (SELECT COALESCE(MAX(updated_at),'1970-01-01 00:00:00') FROM credentials) AS credentials_updated,
                (SELECT COALESCE(MAX(updated_at),'1970-01-01 00:00:00') FROM training_records) AS training_updated,
                (SELECT COALESCE(MAX(updated_at),'1970-01-01 00:00:00') FROM disciplinary_actions) AS disciplinary_updated,
                (SELECT COALESCE(MAX(created_at),'1970-01-01 00:00:00') FROM audit_logs) AS audit_created";
            $stmt=$db->prepare($sql); $stmt->execute(); return $stmt->fetch() ?: [];
        };
        $lastSignature='';
        $started=microtime(true);
        while (!connection_aborted() && (microtime(true)-$started)<22) {
            $state=$snapshot();
            $signature=hash('sha256',json_encode($state));
            if ($signature!==$lastSignature) {
                $applicants=$this->recruitmentModel->all();
                $stats=array_merge($this->employeeModel->dashboardStats('',true),$this->recruitmentDashboardStats($applicants));
                $payload=[
                    'generated_at'=>gmdate('c'),
                    'stats'=>$stats,
                    'notifications'=>$this->notificationModel->getUnreadForUser((string)($_SESSION['user']['id']??'')),
                    'unread_count'=>$this->notificationModel->getUnreadCount((string)($_SESSION['user']['id']??'')),
                    'recent_recruitment'=>array_slice($applicants,0,5),
                    'recruitment_over_time'=>$canViewAnalytics ? $this->buildRecruitmentTrend($applicants) : [],
                    'monthly_activity'=>$canViewMonthlyActivity ? $this->employeeModel->dashboardActivityForMonth(date('Y-m')) : null,
                    'monthly_activity_by_month'=>$canViewMonthlyActivity ? $this->employeeModel->dashboardActivityForYear((int)date('Y')) : [],
                    'recent_activity'=>canPerform('audit','view',$role) ? $this->employeeModel->auditRecent(10) : [],
                ];
                echo "event: update\n";
                echo 'data: '.json_encode($payload,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE).'\n\n';
                flush();
                $lastSignature=$signature;
            } else {
                echo ": heartbeat\n\n";
                flush();
            }
            usleep(750000);
        }
        echo "event: close\ndata: {\"reason\":\"reconnect\"}\n\n";
        flush();
        exit;
    }

    private function generateEmployeeReport(): never
    {
        $pdfText=static function(mixed $value): string {
            $text=(string)$value;
            if(function_exists('iconv')) {
                $converted=@iconv('UTF-8','Windows-1252//TRANSLIT',$text);
                if($converted!==false) return $converted;
            }
            return preg_replace('/[^\x20-\x7E]/','?',$text) ?? '';
        };
        $pdf=new FPDF(); $pdf->AddPage(); $pdf->SetFont('Helvetica','B',16);
        $pdf->Cell(0,10,'St. Agnes Academy - Employee Report',0,1,'C');
        $pdf->SetFont('Helvetica','',10); $pdf->Cell(0,10,'Generated on: '.date('Y-m-d H:i:s'),0,1,'C'); $pdf->Ln(10);
        $pdf->SetFont('Helvetica','B',10);
        foreach ([[30,'Employee ID'],[50,'Name'],[40,'Department'],[40,'Position'],[20,'Status']] as [$width,$label]) $pdf->Cell($width,7,$label,1);
        $pdf->Ln(); $pdf->SetFont('Helvetica','',9);
        $role = (string)($_SESSION['user']['role'] ?? 'Employee');
        $employees = hasAccess('employees',$role)
            ? $this->employeeModel->all()
            : array_filter([$this->employeeModel->findById((string)($_SESSION['user']['id'] ?? ''))]);

        foreach ($employees as $employee) {
            $pdf->Cell(30, 6, $pdfText($employee['employee_id'] ?? 'N/A'), 1);
            $pdf->Cell(50, 6, $pdfText($employee['full_name'] ?? 'N/A'), 1);
            $pdf->Cell(40, 6, $pdfText($employee['department'] ?? 'N/A'), 1);
            $pdf->Cell(40, 6, $pdfText($employee['position'] ?? 'N/A'), 1);
            $pdf->Cell(20, 6, $pdfText($employee['status'] ?? 'N/A'), 1);
            $pdf->Ln();
        }
        $pdf->Output('D','employee-report-'.date('Y-m-d').'.pdf'); exit;
    }

    private function buildPageData(string $page): array
    {
        $user = $_SESSION['user'];
        $role = (string)($user['role'] ?? 'Employee');
        $privileged = hasAccess('employees',$role);
        $canManageModuleData = $role === 'Admin' || in_array($role, HR_ROLES, true);
        $canRecruit = hasAccess('recruitment', $role);

        // Load only what the current page actually needs. This prevents an unrelated
        // module query from breaking login/dashboard rendering and keeps page requests small.
        $needsEmployees = in_array($page, ['employees','performance','credentials','reports','payroll','benefits','training','disciplinary'], true);
        $employees = [];
        if ($needsEmployees) {
            $employees = $canManageModuleData
                ? $this->employeeModel->all()
                : [];
        }
        if ($page === 'employees') {
            $employees = array_values(array_filter($employees, static fn(array $employee): bool =>
                !in_array((string)($employee['role'] ?? 'Employee'), ['Admin', RECRUITMENT_ADMIN_ROLE], true)
            ));
        }

        $search = trim((string)($_GET['q'] ?? ''));
        if ($page === 'employees' && $search !== '') {
            $needle = mb_strtolower($search);
            $employees = array_values(array_filter($employees, static function (array $employee) use ($needle): bool {
                foreach (['full_name','employee_id','email','department','position'] as $field) {
                    if (str_contains(mb_strtolower((string)($employee[$field] ?? '')), $needle)) return true;
                }
                return false;
            }));
        }

        $applicants = ($canRecruit && in_array($page, ['dashboard','recruitment'], true))
            ? $this->recruitmentModel->all()
            : [];

        $stats = [];
        if (in_array($page, ['dashboard','reports'], true)) {
            try {
                $stats = $this->employeeModel->dashboardStats(
                    (string)$user['id'],
                    $privileged || in_array($role, HR_ROLES, true)
                );
            } catch (Throwable $e) {
                error_log('Dashboard statistics load failed: '.$e->getMessage());
                $stats = [];
            }
            $stats = array_merge($stats, $this->recruitmentDashboardStats($applicants));
            $stats['total_employees'] = (int)($stats['total_employees'] ?? count($employees));
            $stats['active_employees'] = (int)($stats['active_employees'] ?? 0);
            $stats['inactive_employees'] = (int)($stats['inactive_employees'] ?? 0);
            $stats['total_teachers'] = (int)($stats['total_teachers'] ?? 0);
            $stats['total_non_teaching'] = max(0, $stats['total_employees'] - $stats['total_teachers']);
            $stats['attendance'] = (float)($stats['attendance'] ?? 0);
            $stats['late_employees'] = (int)($stats['late_employees'] ?? 0);
            $stats['pending_leave'] = (int)($stats['pending_leave'] ?? 0);
            $stats['open_recruitment'] = (int)($stats['open_recruitment'] ?? 0);
            $stats['payroll_ready'] = (int)($stats['payroll_ready'] ?? 0);
            $stats['department_distribution'] = $page === 'dashboard' && $privileged
                ? $this->employeeModel->departmentDistribution()
                : array_count_values(array_map(
                    static fn(array $employee): string => (string)($employee['department'] ?? 'Unknown'),
                    $employees
                ));
            $stats['recruitment_over_time'] = $canRecruit ? $this->buildRecruitmentTrend($applicants) : [];
            $stats['monthly_activity'] = $this->canViewMonthlyDashboardActivity($role) && $page === 'dashboard'
                ? $this->employeeModel->dashboardActivityForMonth(date('Y-m'))
                : null;
            $stats['monthly_activity_by_month'] = $this->canViewMonthlyDashboardActivity($role) && $page === 'dashboard'
                ? $this->employeeModel->dashboardActivityForYear((int)date('Y'))
                : [];
        }

        $workload = [];
        if ($page === 'performance' || $page === 'reports') {
            $workload = $this->employeeModel->workloadRiskSummary(
                $canManageModuleData,
                $canManageModuleData ? '' : (string)$user['id']
            );
        }

        $moduleKeys = [
            'attendance' => ['attendance_records'],
            'leave' => ['leave_requests','overtime_requests'],
            'payroll' => ['payroll_records'],
            'benefits' => ['benefits'],
            'performance' => ['performance'],
            'disciplinary' => ['disciplinary'],
            'training' => ['training'],
            'credentials' => ['credentials'],
            'reports' => ['performance'],
        ];
        $module = $this->employeeModel->moduleData(
            (string)$user['id'],
            $canManageModuleData,
            '',
            $moduleKeys[$page] ?? ['__none__']
        );
        if ($page === 'performance' || $page === 'reports') $module['workload'] = $workload;

        $credentials = [];
        if ($page === 'credentials' && hasAccess('credentials', $role)) {
            $credentials = $canManageModuleData
                ? $this->employeeModel->credentials()
                : $this->employeeModel->credentials((string)$user['id']);
        }

        $attendanceAnalytics = [];
        if ($page === 'reports') {
            $selectedMonth = (string)($_GET['month'] ?? '');
            $selectedRange = (string)($_GET['date_range'] ?? '30');
            $filters = [
                'selected_employee' => trim((string)($_GET['employee'] ?? '')),
                'selected_department' => trim((string)($_GET['department'] ?? '')),
                'selected_week' => trim((string)($_GET['week'] ?? '')),
                'selected_month' => preg_match('/^\d{4}-\d{2}$/', $selectedMonth) ? $selectedMonth : '',
                'selected_range' => in_array($selectedRange, ['7','14','30'], true) ? $selectedRange : '30',
                'departments' => array_values(array_unique(array_map(
                    static fn(array $employee): string => (string)($employee['department'] ?? 'N/A'),
                    $employees
                ))),
                'employees' => array_map(
                    static fn(array $employee): array => ['id' => $employee['id'], 'name' => $employee['full_name']],
                    $employees
                )
            ];
            try {
                $attendanceAnalytics = $this->employeeModel->attendanceAnalytics($employees, $user, $filters);
            } catch (Throwable $e) {
                error_log('Reports analytics load failed: '.$e->getMessage());
                $attendanceAnalytics = [
                    'isAdmin' => $privileged || in_array($role, HR_ROLES, true),
                    'hasAttendanceRecords' => false,
                    'employee' => [],
                    'filters' => $filters,
                    'error' => 'Attendance analytics are temporarily unavailable.'
                ];
            }
        }

        $todayAttendance = null;
        $notifications = [];
        $unreadNotificationCount = 0;
        if ($page !== 'dashboard' || !in_array($role, HR_ROLES, true)) {
            try { $todayAttendance = $this->employeeModel->todayAttendance((string)$user['id']); }
            catch (Throwable $e) { error_log('Today attendance load failed: '.$e->getMessage()); }
        }
        try {
            $notifications = $this->notificationModel->getUnreadForUser((string)$user['id']);
            $unreadNotificationCount = $this->notificationModel->getUnreadCount((string)$user['id']);
        } catch (Throwable $e) { error_log('Notification load failed: '.$e->getMessage()); }

        $hr2Dashboard = [];
        if ($page === 'dashboard' && $role === 'HR II') {
            $today = date('Y-m-d');
            $requestedDate = trim((string)($_GET['hr_date'] ?? ''));
            $selectedDate = $today;
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedDate)) {
                $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $requestedDate);
                if ($parsedDate && $parsedDate->format('Y-m-d') === $requestedDate) $selectedDate = $requestedDate;
            }
            $departments = $this->employeeModel->hr2Departments();
            $requestedDepartment = trim((string)($_GET['hr_department'] ?? ''));
            $selectedDepartment = in_array($requestedDepartment, $departments, true) ? $requestedDepartment : '';
            $attendanceMonitoring = $this->employeeModel->hr2AttendanceMonitoring($selectedDate, $selectedDepartment);
            $leaveOvertime = $this->employeeModel->hr2LeaveOvertime();
            $payrollMonitoring = $this->employeeModel->hr2PayrollMonitoring();
            $hr2Dashboard = [
                'filters' => [
                    'date' => $selectedDate,
                    'department' => $selectedDepartment,
                    'is_filtered' => $selectedDate !== $today || $selectedDepartment !== '',
                ],
                'departments' => $departments,
                'attendance' => $attendanceMonitoring,
                'leave_overtime' => $leaveOvertime,
                'payroll' => $payrollMonitoring,
                'activities' => $this->employeeModel->hr2RecentActivities(12),
            ];
        }

        $supabasePublic = $this->supabase->publicConfig();
        $supabasePublic['token_endpoint'] = url('index.php?page=supabase_realtime_token');
        $supabasePublic['realtime_enabled'] = $privileged && $supabasePublic['enabled'] && trim((string)(getenv('SUPABASE_JWT_SECRET') ?: '')) !== '';

        return array_merge([
            'user' => $user,
            'page' => $page,
            'employees' => $employees,
            'applicants' => $applicants,
            'stats' => $stats,
            'hr2_dashboard' => $hr2Dashboard,
            'search' => $search,
            'today_attendance' => $todayAttendance,
            'attendance_summary' => [],
            'attendance_analytics' => $attendanceAnalytics,
            'credentials' => $credentials,
            'workload' => $workload,
            'notifications' => $notifications,
            'unread_notification_count' => $unreadNotificationCount,
            'recent_activity' => in_array($page, ['dashboard','reports'], true) && canPerform('audit','view',$role)
                ? $this->employeeModel->auditRecent(10)
                : [],
            'dbReady' => dbReady(),
            'supabase_public' => $supabasePublic
        ], $module);
    }

    private function recruitmentDashboardStats(array $applicants): array
    {
        $counts = [
            'recruitment_total' => count($applicants),
            'recruitment_new' => 0,
            'recruitment_shortlisted' => 0,
            'recruitment_interview' => 0,
            'recruitment_accepted' => 0,
            'recruitment_rejected' => 0,
        ];

        foreach ($applicants as $applicant) {
            $key = match ((string)($applicant['status'] ?? '')) {
                'New' => 'recruitment_new',
                'Shortlisted' => 'recruitment_shortlisted',
                'Interview' => 'recruitment_interview',
                'Accepted' => 'recruitment_accepted',
                'Rejected' => 'recruitment_rejected',
                default => null,
            };
            if ($key !== null) $counts[$key]++;
        }

        $counts['recruitment_in_review'] = $counts['recruitment_shortlisted'] + $counts['recruitment_interview'];
        return $counts;
    }

    private function buildRecruitmentTrend(array $applicants): array
    {
        $byMonth=[];
        foreach($applicants as $applicant){
            $createdAt=(string)($applicant['created_at']??'');
            $timestamp=strtotime($createdAt);
            if($timestamp===false) continue;
            $month=date('Y-m',$timestamp);
            $byMonth[$month]=($byMonth[$month]??0)+1;
        }
        ksort($byMonth);
        $trend=[];
        foreach($byMonth as $month=>$count){
            $trend[]=['month'=>date('M Y',strtotime($month.'-01')),'count'=>$count];
        }
        return $trend;
    }

    private function canViewMonthlyDashboardActivity(string $role): bool
    {
        return canPerform('analytics', 'view', $role) || in_array($role, ['HR I', RECRUITMENT_ADMIN_ROLE], true);
    }

    private function render(string $page,array $data): void
    {
        $view=APP_ROOT.'/views/'.$page.'.php';
        if (!is_file($view)) $view=APP_ROOT.'/views/dashboard.php';
        extract($data,EXTR_SKIP); ob_start(); include $view; $content=ob_get_clean();
        if (in_array($page, ['login','forgot_password','reset_password'], true)) { echo $content; return; }
        include APP_ROOT.'/views/layout.php';
    }

    private function deny(): never { http_response_code(403); exit('Forbidden'); }
}
