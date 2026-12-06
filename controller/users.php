<?php
require_once __DIR__ . '/../model/User.php';
require_once __DIR__ . '/../helpers/session_helper.php';
require_once __DIR__ . '/../helpers/totp.php';
require_once __DIR__ . '/../helpers/audit_log.php';

class UserController
{
    private $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    private function verifyAdminPassword($password)
    {
        if (!isLoggedIn() || !isAdmin()) {
            return false;
        }
        $admin = $this->userModel->getUserById($_SESSION['userId']);
        return $admin && password_verify($password, $admin->userPwd);
    }

    private function verifyRecaptcha($recaptchaResponse)
    {
        if ($recaptchaResponse === '') {
            return false;
        }

        $ch = curl_init('https://www.google.com/recaptcha/api/siteverify');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
            'secret' => RECAPTCHA_SECRET_KEY,
            'response' => $recaptchaResponse,
            'remoteip' => getClientIP()
        ]));

        $response = curl_exec($ch);
        curl_close($ch);

        if (!$response) {
            return null;
        }

        $responseData = json_decode($response);
        return !empty($responseData->success);
    }

    private function isRecoveryRateLimited()
    {
        $windowStart = $_SESSION['recover_window_start'] ?? 0;
        if (time() - $windowStart > 900) {
            $_SESSION['recover_window_start'] = time();
            $_SESSION['recover_attempts'] = 0;
        }
        return ($_SESSION['recover_attempts'] ?? 0) >= 5;
    }

    private function registerRecoveryFailure()
    {
        if (empty($_SESSION['recover_window_start']) || (time() - $_SESSION['recover_window_start'] > 900)) {
            $_SESSION['recover_window_start'] = time();
            $_SESSION['recover_attempts'] = 0;
        }
        $_SESSION['recover_attempts'] = ($_SESSION['recover_attempts'] ?? 0) + 1;
    }

    public function login()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('../view/login.php');
        }
        requireCSRF();

        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            flash('login', 'Por favor, complete todos los campos', 'alert alert-warning');
            redirect('../view/login.php');
        }

        if (!isLocalNetworkHost()) {
            $recaptchaResponse = $_POST['g-recaptcha-response'] ?? '';
            if ($recaptchaResponse === '') {
                flash('login', 'Por favor, complete el captcha', 'alert alert-warning');
                redirect('../view/login.php');
            }

            $captchaValid = $this->verifyRecaptcha($recaptchaResponse);
            if ($captchaValid === null) {
                flash('login', 'No se pudo verificar el captcha. Revise su conexión a internet.', 'alert alert-warning');
                redirect('../view/login.php');
            }
            if (!$captchaValid) {
                flash('login', 'Verificación de captcha fallida.', 'alert alert-danger');
                redirect('../view/login.php');
            }
        }

        $user = $this->userModel->findUserByUsername($username);

        if (!$user) {
            AuditLog::loginFailed($username);
            flash('login', 'Usuario o contraseña incorrectos', 'alert alert-danger');
            redirect('../view/login.php');
        }

        if ($this->userModel->isUserLocked($user->userId)) {
            AuditLog::loginFailed($username);
            flash('login', 'Cuenta bloqueada temporalmente. Puede restablecer su contraseña.', 'alert alert-danger');
            redirect('../view/recuperar.php');
        }

        if (!password_verify($password, $user->userPwd)) {
            $this->userModel->incrementFailedAttempts($user->userId);
            AuditLog::loginFailed($username);
            $attempts = (int)$user->failed_attempts + 1;

            if ($attempts >= 3) {
                $this->userModel->lockUser($user->userId);
                AuditLog::log('LOCK_ACCOUNT', 'Cuenta bloqueada por intentos fallidos: ' . $user->userUid, 'users', $user->userId);
                flash('login', 'Cuenta bloqueada por múltiples intentos fallidos. Debe restablecer su contraseña.', 'alert alert-danger');
                redirect('../view/recuperar.php');
            }

            $remaining = 3 - $attempts;
            flash('login', "Usuario o contraseña incorrectos. Intentos restantes: $remaining", 'alert alert-danger');
            redirect('../view/login.php');
        }

        if ((int)$user->IS_ACTIVE === 0) {
            AuditLog::loginFailed($username);
            flash('login', 'Usuario inactivo. Contacte al administrador', 'alert alert-warning');
            redirect('../view/login.php');
        }

        if ($user->totp_enabled && !isTrustedDevice($user->userId)) {
            if (!headers_sent()) {
                session_regenerate_id(true);
            }
            $_SESSION['pending_2fa_user'] = $user->userId;
            $_SESSION['pending_2fa_attempts'] = 0;
            redirect('../view/verificar_2fa.php');
        }

        if (!headers_sent()) {
            session_regenerate_id(true);
        }
        $_SESSION['created'] = time();
        $_SESSION['userId'] = $user->userId;
        $_SESSION['userName'] = $user->userName;
        $_SESSION['userUid'] = $user->userUid;
        $_SESSION['isAdmin'] = $user->IS_ADMIN;

        $this->userModel->updateLastLogin($user->userId);
        AuditLog::loginSuccess($user->userId, $user->userName);
        redirect('../view/dashboard.php');
    }

    public function verify2fa()
    {
        if (!isset($_SESSION['pending_2fa_user'])) {
            redirect('../view/login.php');
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('../view/verificar_2fa.php');
        }
        requireCSRF();

        $pendingUserId = (int)$_SESSION['pending_2fa_user'];
        $user = $this->userModel->getUserById($pendingUserId);

        if (!$user) {
            unset($_SESSION['pending_2fa_user'], $_SESSION['pending_2fa_attempts']);
            redirect('../view/login.php');
        }

        $attempts = (int)($_SESSION['pending_2fa_attempts'] ?? 0);
        if ($attempts >= 5) {
            unset($_SESSION['pending_2fa_user'], $_SESSION['pending_2fa_attempts']);
            flash('login', 'Demasiados intentos fallidos de verificación 2FA. Inicie sesión nuevamente.', 'alert alert-danger');
            redirect('../view/login.php');
        }

        $code = trim($_POST['code'] ?? '');
        $rememberDevice = isset($_POST['remember_device']);

        if ($code === '') {
            flash('2fa', 'Por favor, ingrese el código de 6 dígitos.', 'alert alert-warning');
            redirect('../view/verificar_2fa.php');
        }

        if (TOTP::verifyCode($user->totp_secret, $code, 2)) {
            if (!headers_sent()) {
                session_regenerate_id(true);
            }
            $_SESSION['created'] = time();
            $_SESSION['userId'] = $user->userId;
            $_SESSION['userName'] = $user->userName;
            $_SESSION['userUid'] = $user->userUid;
            $_SESSION['isAdmin'] = $user->IS_ADMIN;

            $this->userModel->updateLastLogin($user->userId);
            $this->userModel->updateLast2FAVerify($user->userId);

            AuditLog::log('LOGIN_2FA', 'Inicio de sesión con verificación 2FA exitosa', 'users', $user->userId);

            if ($rememberDevice) {
                trustThisDevice($user->userId);
                AuditLog::log('TRUST_DEVICE', 'Dispositivo marcado como confiable por 30 días', 'users', $user->userId);
            }

            unset($_SESSION['pending_2fa_user'], $_SESSION['pending_2fa_attempts']);
            redirect('../view/dashboard.php');
        }

        $_SESSION['pending_2fa_attempts'] = $attempts + 1;
        AuditLog::log('LOGIN_2FA_FAILED', 'Intento fallido de verificación 2FA para usuario: ' . $user->userUid, 'users', $user->userId);
        flash('2fa', 'Código incorrecto. Verifique que la hora de su teléfono esté sincronizada.', 'alert alert-danger');
        redirect('../view/verificar_2fa.php');
    }

    public function configure2fa()
    {
        requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('../view/configurar_2fa.php');
        }
        requireCSRF();

        $userId = (int)$_SESSION['userId'];
        $user = $this->userModel->getUserById($userId);
        if (!$user) {
            redirect('../view/login.php');
        }

        $subAction = $_POST['sub_action'] ?? '';

        if ($subAction === 'regenerate') {
            $_SESSION['pending_totp_secret'] = TOTP::generateSecret();
            flash('2fa_config', 'Se ha generado un nuevo código QR. Escanéelo nuevamente.', 'alert alert-info');
            redirect('../view/configurar_2fa.php');
        }

        if ($subAction === 'enable') {
            $code = trim($_POST['code'] ?? '');
            $password = trim($_POST['password'] ?? '');
            $totpSecret = $_SESSION['pending_totp_secret'] ?? '';

            if ($totpSecret === '') {
                flash('2fa_config', 'Genere nuevamente el código QR e intente otra vez.', 'alert alert-warning');
                redirect('../view/configurar_2fa.php');
            }
            if (!password_verify($password, $user->userPwd)) {
                flash('2fa_config', 'Contraseña incorrecta', 'alert alert-danger');
                redirect('../view/configurar_2fa.php');
            }
            if (!TOTP::verifyCode($totpSecret, $code, 2)) {
                flash('2fa_config', 'Código incorrecto. Verifique que la hora de su teléfono esté sincronizada.', 'alert alert-danger');
                redirect('../view/configurar_2fa.php');
            }

            $this->userModel->setTotpSecret($userId, $totpSecret);
            $this->userModel->enableTotp($userId);
            unset($_SESSION['pending_totp_secret']);

            AuditLog::log('ENABLE_2FA', 'Autenticación de dos factores activada', 'users', $userId);
            flash('2fa_config', 'Autenticación de dos factores activada correctamente', 'alert alert-success');
            redirect('../view/configurar_2fa.php');
        }

        if ($subAction === 'disable') {
            $code = trim($_POST['code'] ?? '');
            $password = trim($_POST['password'] ?? '');

            if (!password_verify($password, $user->userPwd)) {
                flash('2fa_config', 'Contraseña incorrecta', 'alert alert-danger');
                redirect('../view/configurar_2fa.php');
            }
            if (!TOTP::verifyCode($user->totp_secret, $code, 2)) {
                flash('2fa_config', 'Código de verificación incorrecto', 'alert alert-danger');
                redirect('../view/configurar_2fa.php');
            }

            $this->userModel->disableTotp($userId);
            $_SESSION['pending_totp_secret'] = TOTP::generateSecret();

            AuditLog::log('DISABLE_2FA', 'Autenticación de dos factores desactivada', 'users', $userId);
            flash('2fa_config', 'Autenticación de dos factores desactivada', 'alert alert-success');
            redirect('../view/configurar_2fa.php');
        }

        redirect('../view/configurar_2fa.php');
    }

    public function logout()
    {
        if (!isLoggedIn()) {
            redirect('../view/login.php');
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('../view/dashboard.php');
        }
        requireCSRF();

        AuditLog::logout();
        $_SESSION = [];
        session_destroy();

        initSecureSession();
        if (!headers_sent()) {
            session_regenerate_id(true);
        }
        flash('login', 'Sesión cerrada correctamente', 'alert alert-success');
        redirect('../view/login.php');
    }

    public function register()
    {
        requireLogin();
        if (!isAdmin()) {
            flash('register', 'No tiene permisos', 'alert alert-danger');
            redirect('../view/dashboard.php');
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('../view/usuarios.php');
        }
        requireCSRF();

        $adminPassword = trim($_POST['adminPassword'] ?? '');
        if (!$this->verifyAdminPassword($adminPassword)) {
            flash('register', 'Contraseña de administrador incorrecta', 'alert alert-danger');
            redirect('../view/usuarios.php');
        }

        $userName = trim($_POST['userName'] ?? '');
        $userUid = trim($_POST['userUid'] ?? '');
        $userEmail = trim($_POST['userEmail'] ?? '');
        $rawPwd = trim($_POST['userPwd'] ?? '');
        $rawSecret = strtolower(trim($_POST['secretWord'] ?? ''));

        if ($userName === '' || $userUid === '' || $rawPwd === '' || $rawSecret === '') {
            flash('register', 'Complete todos los campos obligatorios', 'alert alert-warning');
            redirect('../view/usuarios.php');
        }

        if (strlen($userName) > 100 || !preg_match('/^[a-zA-Z0-9_.-]{1,50}$/', $userUid)) {
            flash('register', 'Formato de nombre o usuario inválido', 'alert alert-warning');
            redirect('../view/usuarios.php');
        }

        if (strlen($rawPwd) < 8) {
            flash('register', 'La contraseña debe tener al menos 8 caracteres', 'alert alert-warning');
            redirect('../view/usuarios.php');
        }

        if ($userEmail !== '' && !filter_var($userEmail, FILTER_VALIDATE_EMAIL)) {
            flash('register', 'El correo electrónico no es válido', 'alert alert-warning');
            redirect('../view/usuarios.php');
        }

        if ($this->userModel->findUserByUsername($userUid)) {
            flash('register', 'El nombre de usuario ya existe', 'alert alert-warning');
            redirect('../view/usuarios.php');
        }

        $data = [
            'userName' => $userName,
            'userUid' => $userUid,
            'userEmail' => $userEmail,
            'userPwd' => password_hash($rawPwd, PASSWORD_DEFAULT),
            'IS_ADMIN' => isset($_POST['IS_ADMIN']) ? 1 : 0,
            'secretWord' => password_hash($rawSecret, PASSWORD_DEFAULT)
        ];

        if ($this->userModel->register($data)) {
            $created = $this->userModel->findUserByUsername($userUid);
            $newUserId = $created ? $created->userId : null;
            AuditLog::log('CREATE', 'Usuario creado: ' . $userUid, 'users', $newUserId);
            flash('register', 'Usuario registrado correctamente', 'alert alert-success');
        } else {
            flash('register', 'Error al registrar usuario', 'alert alert-danger');
        }

        redirect('../view/usuarios.php');
    }

    public function updateUser()
    {
        requireLogin();
        if (!isAdmin()) {
            flash('register', 'No autorizado', 'alert alert-danger');
            redirect('../view/usuarios.php');
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('../view/usuarios.php');
        }
        requireCSRF();

        $adminPassword = trim($_POST['adminPassword'] ?? '');
        if (!$this->verifyAdminPassword($adminPassword)) {
            flash('register', 'Contraseña de administrador incorrecta', 'alert alert-danger');
            redirect('../view/usuarios.php');
        }

        $userId = (int)($_POST['userId'] ?? 0);
        $userName = trim($_POST['userName'] ?? '');
        $isAdminRole = isset($_POST['IS_ADMIN']) ? 1 : 0;

        if ($userId <= 0 || $userName === '' || strlen($userName) > 100) {
            flash('register', 'Nombre inválido o excede límite de caracteres', 'alert alert-warning');
            redirect('../view/usuarios.php');
        }

        if ($userId === (int)$_SESSION['userId'] && $isAdminRole === 0) {
            flash('register', 'No puede revocar sus propios permisos de administrador', 'alert alert-warning');
            redirect('../view/usuarios.php');
        }

        if ($this->userModel->updateUser($userId, $userName, $isAdminRole)) {
            AuditLog::log('UPDATE', "Usuario actualizado (ID: $userId). Admin: $isAdminRole", 'users', $userId);
            flash('register', 'Usuario actualizado correctamente', 'alert alert-success');
        } else {
            flash('register', 'Error al actualizar usuario', 'alert alert-danger');
        }

        redirect('../view/usuarios.php');
    }

    public function resetPassword()
    {
        requireLogin();
        if (!isAdmin()) {
            flash('register', 'No autorizado', 'alert alert-danger');
            redirect('../view/usuarios.php');
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('../view/usuarios.php');
        }
        requireCSRF();

        $adminPassword = trim($_POST['adminPassword'] ?? '');
        if (!$this->verifyAdminPassword($adminPassword)) {
            flash('register', 'Contraseña de administrador incorrecta', 'alert alert-danger');
            redirect('../view/usuarios.php');
        }

        $userId = (int)($_POST['userId'] ?? 0);
        $newPassword = trim($_POST['newPassword'] ?? '');
        $confirmPassword = trim($_POST['confirmPassword'] ?? '');

        if ($userId <= 0 || strlen($newPassword) < 8) {
            flash('register', 'La contraseña debe tener al menos 8 caracteres', 'alert alert-warning');
            redirect('../view/usuarios.php');
        }

        if ($newPassword !== $confirmPassword) {
            flash('register', 'Las contraseñas no coinciden', 'alert alert-warning');
            redirect('../view/usuarios.php');
        }

        if ($this->userModel->updatePassword($userId, $newPassword)) {
            AuditLog::log('PASSWORD_CHANGE', "Contraseña restablecida (ID: $userId) por administrador", 'users', $userId);
            flash('register', 'Contraseña restablecida correctamente', 'alert alert-success');
        } else {
            flash('register', 'Error al restablecer contraseña', 'alert alert-danger');
        }

        redirect('../view/usuarios.php');
    }

    public function updatePassword()
    {
        requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('../view/perfil.php');
        }
        requireCSRF();

        $userId = (int)$_SESSION['userId'];
        $currentPassword = trim($_POST['currentPassword'] ?? '');
        $newPassword = trim($_POST['newPassword'] ?? '');
        $confirmPassword = trim($_POST['confirmPassword'] ?? '');

        if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
            flash('password', 'Complete todos los campos', 'alert alert-warning');
            redirect('../view/perfil.php');
        }

        if (strlen($newPassword) < 8) {
            flash('password', 'La nueva contraseña debe tener al menos 8 caracteres', 'alert alert-warning');
            redirect('../view/perfil.php');
        }

        if ($newPassword !== $confirmPassword) {
            flash('password', 'Las contraseñas no coinciden', 'alert alert-warning');
            redirect('../view/perfil.php');
        }

        $user = $this->userModel->getUserById($userId);
        if (!$user || !password_verify($currentPassword, $user->userPwd)) {
            flash('password', 'Contraseña actual incorrecta', 'alert alert-danger');
            redirect('../view/perfil.php');
        }

        if ($this->userModel->updatePassword($userId, $newPassword)) {
            AuditLog::passwordChanged($userId);
            flash('password', 'Contraseña actualizada correctamente', 'alert alert-success');
        } else {
            flash('password', 'Error al actualizar contraseña', 'alert alert-danger');
        }

        redirect('../view/perfil.php');
    }

    public function disableUser()
    {
        requireAdminJson();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
        }
        requireCSRF();

        $userId = (int)($_POST['userId'] ?? 0);
        $adminPassword = $_POST['adminPassword'] ?? '';

        if ($userId <= 0 || $adminPassword === '') {
            jsonResponse(['success' => false, 'message' => 'Datos incompletos']);
        }
        if ($userId === (int)$_SESSION['userId']) {
            jsonResponse(['success' => false, 'message' => 'No puede inhabilitar su propia cuenta']);
        }
        if (!$this->verifyAdminPassword($adminPassword)) {
            jsonResponse(['success' => false, 'message' => 'Contraseña incorrecta']);
        }

        if ($this->userModel->disableUser($userId)) {
            AuditLog::log('DISABLE', "Usuario inhabilitado (ID: $userId)", 'users', $userId);
            jsonResponse(['success' => true]);
        }

        jsonResponse(['success' => false, 'message' => 'Error al inhabilitar el usuario']);
    }

    public function enableUser()
    {
        requireAdminJson();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
        }
        requireCSRF();

        $userId = (int)($_POST['userId'] ?? 0);
        $adminPassword = $_POST['adminPassword'] ?? '';

        if ($userId <= 0 || $adminPassword === '') {
            jsonResponse(['success' => false, 'message' => 'Datos incompletos']);
        }
        if (!$this->verifyAdminPassword($adminPassword)) {
            jsonResponse(['success' => false, 'message' => 'Contraseña incorrecta']);
        }

        if ($this->userModel->enableUser($userId)) {
            AuditLog::log('ENABLE', "Usuario habilitado (ID: $userId)", 'users', $userId);
            jsonResponse(['success' => true]);
        }

        jsonResponse(['success' => false, 'message' => 'Error al habilitar el usuario']);
    }

    public function deleteUser()
    {
        requireAdminJson();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
        }
        requireCSRF();

        $userId = (int)($_POST['userId'] ?? 0);
        $adminPassword = $_POST['adminPassword'] ?? '';

        if ($userId <= 0 || $adminPassword === '') {
            jsonResponse(['success' => false, 'message' => 'Datos incompletos']);
        }
        if ($userId === (int)$_SESSION['userId']) {
            jsonResponse(['success' => false, 'message' => 'No puede eliminar su propia cuenta']);
        }
        if (!$this->verifyAdminPassword($adminPassword)) {
            jsonResponse(['success' => false, 'message' => 'Contraseña incorrecta']);
        }

        $targetUser = $this->userModel->getUserById($userId);
        if (!$targetUser || (int)$targetUser->IS_ACTIVE === 1) {
            jsonResponse(['success' => false, 'message' => 'Debe inhabilitar al usuario antes de eliminarlo']);
        }

        try {
            if ($this->userModel->deleteUser($userId)) {
                AuditLog::log('DELETE', "Usuario eliminado de la base de datos (ID: $userId)", 'users', $userId);
                jsonResponse(['success' => true]);
            }
        } catch (Exception $e) {
            jsonResponse(['success' => false, 'message' => 'No se puede eliminar porque existen registros asociados a este usuario']);
        }

        jsonResponse(['success' => false, 'message' => 'Error al eliminar el usuario']);
    }

    public function recoverCheck()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('../view/recuperar.php');
        }
        requireCSRF();

        if ($this->isRecoveryRateLimited()) {
            flash('recover', 'Demasiados intentos. Espere 15 minutos antes de volver a intentar.', 'alert alert-danger');
            redirect('../view/recuperar.php');
        }

        $username = trim($_POST['username'] ?? '');
        $user = $username !== '' ? $this->userModel->findUserByUsername($username) : false;

        if ($user) {
            $_SESSION['recover_username'] = $user->userUid;
        } else {
            $this->registerRecoveryFailure();
            flash('recover', 'No fue posible continuar con el usuario indicado', 'alert alert-danger');
        }

        redirect('../view/recuperar.php');
    }

    public function recoverPassword()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('../view/recuperar.php');
        }
        requireCSRF();

        if ($this->isRecoveryRateLimited()) {
            flash('recover', 'Demasiados intentos fallidos. Espere 15 minutos antes de volver a intentar.', 'alert alert-danger');
            redirect('../view/recuperar.php');
        }

        $username = trim($_POST['username'] ?? '');
        $method = $_POST['method'] ?? 'secret';
        $newPassword = trim($_POST['newPassword'] ?? '');
        $confirmPassword = trim($_POST['confirmPassword'] ?? '');

        if ($username === '' || $newPassword === '' || $confirmPassword === '') {
            flash('recover', 'Complete todos los campos', 'alert alert-warning');
            redirect('../view/recuperar.php');
        }

        if ($newPassword !== $confirmPassword) {
            flash('recover', 'Las contraseñas no coinciden', 'alert alert-warning');
            redirect('../view/recuperar.php');
        }

        if (strlen($newPassword) < 8) {
            flash('recover', 'La contraseña debe tener al menos 8 caracteres', 'alert alert-warning');
            redirect('../view/recuperar.php');
        }

        $user = $this->userModel->findUserByUsername($username);
        if (!$user) {
            $this->registerRecoveryFailure();
            flash('recover', 'Verificación fallida', 'alert alert-danger');
            redirect('../view/recuperar.php');
        }

        $verified = false;

        if ($method === 'secret') {
            $secretWord = strtolower(trim($_POST['secretWord'] ?? ''));
            if (!empty($user->secretWord) && password_verify($secretWord, $user->secretWord)) {
                $verified = true;
            } else {
                $this->registerRecoveryFailure();
                AuditLog::log('RECOVERY_FAILED', 'Intento fallido de recuperación (palabra secreta): ' . $user->userUid, 'users', $user->userId);
                flash('recover', 'Palabra secreta incorrecta', 'alert alert-danger');
                redirect('../view/recuperar.php');
            }
        } elseif ($method === 'totp') {
            $code = trim($_POST['totpCode'] ?? '');
            if ($user->totp_enabled && $user->totp_secret && TOTP::verifyCode($user->totp_secret, $code)) {
                $verified = true;
            } else {
                $this->registerRecoveryFailure();
                AuditLog::log('RECOVERY_FAILED', 'Intento fallido de recuperación (TOTP): ' . $user->userUid, 'users', $user->userId);
                flash('recover', 'Código de autenticador incorrecto', 'alert alert-danger');
                redirect('../view/recuperar.php');
            }
        }

        if ($verified) {
            if ($this->userModel->updatePassword($user->userId, $newPassword)) {
                $this->userModel->unlockUser($user->userId);
                unset($_SESSION['recover_username'], $_SESSION['recover_attempts'], $_SESSION['recover_window_start']);
                AuditLog::passwordReset($user->userId, $user->userUid);
                flash('login', 'Contraseña recuperada correctamente. Inicie sesión.', 'alert alert-success');
                redirect('../view/login.php');
            }
            flash('recover', 'Error al actualizar contraseña', 'alert alert-danger');
        }

        redirect('../view/recuperar.php');
    }

    public function keepAlive()
    {
        if (isLoggedIn()) {
            $_SESSION['last_activity'] = time();
            jsonResponse(['success' => true]);
        }
        jsonResponse(['success' => false]);
    }

    public function getUsers()
    {
        requireAdminJson();
        jsonResponse($this->userModel->getUsers());
    }

    public function getUserById()
    {
        requireAdminJson();
        if (isset($_GET['id'])) {
            jsonResponse($this->userModel->getPublicUserById((int)$_GET['id']));
        }
        jsonResponse(null, 400);
    }
}

$userController = new UserController();
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'login':
        $userController->login();
        break;
    case 'verify2fa':
        $userController->verify2fa();
        break;
    case 'configure2fa':
        $userController->configure2fa();
        break;
    case 'logout':
        $userController->logout();
        break;
    case 'register':
        $userController->register();
        break;
    case 'updateUser':
        $userController->updateUser();
        break;
    case 'resetPassword':
        $userController->resetPassword();
        break;
    case 'updatePassword':
        $userController->updatePassword();
        break;
    case 'disable':
        $userController->disableUser();
        break;
    case 'enable':
        $userController->enableUser();
        break;
    case 'deleteUser':
        $userController->deleteUser();
        break;
    case 'recoverCheck':
        $userController->recoverCheck();
        break;
    case 'recover':
        $userController->recoverPassword();
        break;
    case 'keepAlive':
        $userController->keepAlive();
        break;
    case 'getAll':
        $userController->getUsers();
        break;
    case 'getById':
        $userController->getUserById();
        break;
    default:
        redirect('../view/login.php');
}
