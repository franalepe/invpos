<?php
require_once __DIR__ . "/../model/User.php";
require_once __DIR__ . "/../helpers/session_helper.php";
require_once __DIR__ . "/../helpers/totp.php";
require_once __DIR__ . "/../helpers/audit_log.php";

class UserController
{
    private $userModel;

    public function __construct()
    {
        $this->userModel = new User;
    }

    private function verifyAdminPassword($password)
    {
        if (!isLoggedIn() || !isAdmin()) return false;
        $admin = $this->userModel->getUserById($_SESSION['userId']);
        return $admin && password_verify($password, $admin->userPwd);
    }

    public function login()
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $username = htmlspecialchars(trim($_POST['username']));
            $password = trim($_POST['password']);

            if (empty($username) || empty($password)) {
                flash('login', 'Por favor, complete todos los campos', 'alert alert-warning');
                redirect('../view/login.php');
                return;
            }

            // Validar reCAPTCHA
            $host = $_SERVER['HTTP_HOST'] ?? '';
            $isLocalHost = preg_match('/^192\.168\.|^10\.|^172\.(1[6-9]|2[0-9]|3[0-1])\.|^127\.|^localhost/', $host) || $host === '::1';

            if (!$isLocalHost) {
                $recaptchaResponse = $_POST['g-recaptcha-response'] ?? '';
                if (empty($recaptchaResponse)) {
                    flash('login', 'Por favor, complete el captcha', 'alert alert-warning');
                    redirect('../view/login.php');
                    return;
                }

                $response = file_get_contents('https://www.google.com/recaptcha/api/siteverify?secret=' . RECAPTCHA_SECRET_KEY . '&response=' . $recaptchaResponse);
                $responseData = json_decode($response);
                
                if (!$responseData->success) {
                    flash('login', 'Verificación de captcha fallida.', 'alert alert-danger');
                    redirect('../view/login.php');
                    return;
                }
            }

            // Buscar usuario
            $user = $this->userModel->findUserByUsername($username);
            
            if (!$user) {
                flash('login', 'Usuario o contraseña incorrectos', 'alert alert-danger');
                redirect('../view/login.php');
                return;
            }

            // Verificar si está bloqueado
            if ($this->userModel->isUserLocked($user->userId)) {
                flash('login', 'Cuenta bloqueada. Debe restablecer su contraseña.', 'alert alert-danger');
                redirect('../view/recuperar.php');
                return;
            }

            // Verificar contraseña
            if (!password_verify($password, $user->userPwd)) {
                // Incrementar intentos fallidos
                $this->userModel->incrementFailedAttempts($user->userId);
                $attempts = $user->failed_attempts + 1;
                
                if ($attempts >= 3) {
                    // Bloquear cuenta
                    $this->userModel->lockUser($user->userId);
                    flash('login', 'Cuenta bloqueada por múltiples intentos fallidos. Debe restablecer su contraseña.', 'alert alert-danger');
                    redirect('../view/recuperar.php');
                } else {
                    $remaining = 3 - $attempts;
                    flash('login', "Usuario o contraseña incorrectos. Intentos restantes: $remaining", 'alert alert-danger');
                    redirect('../view/login.php');
                }
                return;
            }

            // Verificar que el usuario esté activo
            if ($user->IS_ACTIVE == 0) {
                flash('login', 'Usuario inactivo. Contacte al administrador', 'alert alert-warning');
                redirect('../view/recuperar.php');
                return;
            }

            // Verificar si tiene 2FA activado Y no es dispositivo confiable
            if ($user->totp_enabled && !isTrustedDevice($user->userId)) {
                // Guardar usuario pendiente de 2FA
                $_SESSION['pending_2fa_user'] = $user->userId;
                redirect('../view/verificar_2fa.php');
                return;
            }

            // Login exitoso sin 2FA
            $_SESSION['userId'] = $user->userId;
            $_SESSION['userName'] = $user->userName;
            $_SESSION['userUid'] = $user->userUid;
            $_SESSION['isAdmin'] = $user->IS_ADMIN;


            $this->userModel->updateLastLogin($user->userId);
            AuditLog::loginSuccess($user->userId, $user->userName);
            redirect('../view/dashboard.php');
        }
    }

    public function logout()
    {
        AuditLog::logout();
        session_unset();
        session_destroy();
        flash('login', 'Sesión cerrada correctamente', 'alert alert-success');
        redirect('../view/login.php');
    }

    public function register()
    {
        if (!isAdmin()) {
            flash('register', 'No tiene permisos', 'alert alert-danger');
            redirect('../view/dashboard.php');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $adminPassword = trim($_POST['adminPassword'] ?? '');
            if (!$this->verifyAdminPassword($adminPassword)) {
                flash('register', 'Contraseña de administrador incorrecta', 'alert alert-danger');
                redirect('../view/usuarios.php');
                return;
            }

            $data = [
                'userName' => htmlspecialchars(trim($_POST['userName'])),
                'userUid' => htmlspecialchars(trim($_POST['userUid'])),
                'userEmail' => htmlspecialchars(trim($_POST['userEmail'] ?? '')),
                'userPwd' => password_hash(trim($_POST['userPwd']), PASSWORD_DEFAULT),
                'IS_ADMIN' => isset($_POST['IS_ADMIN']) ? 1 : 0,
                'secretWord' => password_hash(strtolower(trim($_POST['secretWord'] ?? '')), PASSWORD_DEFAULT)
            ];

            if (empty($data['userName']) || empty($data['userUid']) || empty($_POST['userPwd']) || empty($_POST['secretWord'])) {
                flash('register', 'Complete todos los campos obligatorios', 'alert alert-warning');
                redirect('../view/usuarios.php');
                return;
            }

            if (strlen($data['userName']) > 120 || strlen($data['userUid']) > 120) {
                flash('register', 'El nombre o usuario excede los 120 caracteres', 'alert alert-warning');
                redirect('../view/usuarios.php');
                return;
            }

            if ($this->userModel->findUserByUsername($data['userUid'])) {
                flash('register', 'El nombre de usuario ya existe', 'alert alert-warning');
                redirect('../view/usuarios.php');
                return;
            }

            if ($this->userModel->register($data)) {
                $newUserId = $this->userModel->findUserByUsername($data['userUid'])->userId;
                AuditLog::log('CREATE', "Usuario creado: " . $data['userUid'], 'users', $newUserId);
                flash('register', 'Usuario registrado correctamente', 'alert alert-success');
            } else {
                flash('register', 'Error al registrar usuario', 'alert alert-danger');
            }
            redirect('../view/usuarios.php');
        }
    }

    public function updateUser()
    {
        if (!isAdmin()) {
            flash('register', 'No autorizado', 'alert alert-danger');
            redirect('../view/usuarios.php');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $adminPassword = trim($_POST['adminPassword'] ?? '');
            if (!$this->verifyAdminPassword($adminPassword)) {
                flash('register', 'Contraseña de administrador incorrecta', 'alert alert-danger');
                redirect('../view/usuarios.php');
                return;
            }

            $userId = htmlspecialchars(trim($_POST['userId']));
            $userName = htmlspecialchars(trim($_POST['userName']));
            $isAdmin = isset($_POST['IS_ADMIN']) ? 1 : 0;

            if (empty($userName) || strlen($userName) > 120) {
                flash('register', 'Nombre inválido o excede límite de caracteres', 'alert alert-warning');
                redirect('../view/usuarios.php');
                return;
            }

            if ($this->userModel->updateUser($userId, $userName, $isAdmin)) {
                AuditLog::log('UPDATE', "Usuario actualizado (ID: $userId). Admin: $isAdmin", 'users', $userId);
                flash('register', 'Usuario actualizado correctamente', 'alert alert-success');
            } else {
                flash('register', 'Error al actualizar usuario', 'alert alert-danger');
            }
            redirect('../view/usuarios.php');
        }
    }

    public function resetPassword()
    {
        if (!isAdmin()) {
            flash('register', 'No autorizado', 'alert alert-danger');
            redirect('../view/usuarios.php');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $adminPassword = trim($_POST['adminPassword'] ?? '');
            if (!$this->verifyAdminPassword($adminPassword)) {
                flash('register', 'Contraseña de administrador incorrecta', 'alert alert-danger');
                redirect('../view/usuarios.php');
                return;
            }

            $userId = htmlspecialchars(trim($_POST['userId']));
            $newPassword = trim($_POST['newPassword']);
            $confirmPassword = trim($_POST['confirmPassword'] ?? '');

            if (empty($newPassword) || strlen($newPassword) < 8) {
                flash('register', 'La contraseña debe tener al menos 8 caracteres', 'alert alert-warning');
                redirect('../view/usuarios.php');
                return;
            }

            if ($newPassword !== $confirmPassword) {
                flash('register', 'Las contraseñas no coinciden', 'alert alert-warning');
                redirect('../view/usuarios.php');
                return;
            }

            if ($this->userModel->updatePassword($userId, $newPassword)) {
                AuditLog::log('PASSWORD_CHANGE', "Contraseña restablecida (ID: $userId) por admin", 'users', $userId);
                flash('register', 'Contraseña restablecida correctamente', 'alert alert-success');
            } else {
                flash('register', 'Error al restablecer contraseña', 'alert alert-danger');
            }
            redirect('../view/usuarios.php');
        }
    }

    public function updatePassword()
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $userId = htmlspecialchars(trim($_POST['userId']));
            $currentPassword = trim($_POST['currentPassword']);
            $newPassword = trim($_POST['newPassword']);
            $confirmPassword = trim($_POST['confirmPassword']);

            if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
                flash('password', 'Complete todos los campos', 'alert alert-warning');
                redirect('../view/perfil.php');
                return;
            }

            if ($newPassword !== $confirmPassword) {
                flash('password', 'Las contraseñas no coinciden', 'alert alert-warning');
                redirect('../view/perfil.php');
                return;
            }

            $user = $this->userModel->getUserById($userId);
            if (!password_verify($currentPassword, $user->userPwd)) {
                flash('password', 'Contraseña actual incorrecta', 'alert alert-danger');
                redirect('../view/perfil.php');
                return;
            }

            if ($this->userModel->updatePassword($userId, $newPassword)) {
                flash('password', 'Contraseña actualizada correctamente', 'alert alert-success');
            } else {
                flash('password', 'Error al actualizar contraseña', 'alert alert-danger');
            }
            redirect('../view/perfil.php');
        }
    }

    public function disableUser()
    {
        header('Content-Type: application/json');
        
        if (!isAdmin()) {
            echo json_encode(['success' => false, 'message' => 'No autorizado']);
            return;
        }

        if (isset($_POST['userId']) && isset($_POST['adminPassword'])) {
            if (!$this->verifyAdminPassword($_POST['adminPassword'])) {
                echo json_encode(['success' => false, 'message' => 'Contraseña incorrecta']);
                return;
            }

            $userId = htmlspecialchars(trim($_POST['userId']));
            if ($this->userModel->disableUser($userId)) {
                AuditLog::log('DISABLE', "Usuario inhabilitado (ID: $userId)", 'users', $userId);
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Error']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
        }
    }

    public function enableUser()
    {
        header('Content-Type: application/json');
        
        if (!isAdmin()) {
            echo json_encode(['success' => false, 'message' => 'No autorizado']);
            return;
        }

        if (isset($_POST['userId']) && isset($_POST['adminPassword'])) {
            if (!$this->verifyAdminPassword($_POST['adminPassword'])) {
                echo json_encode(['success' => false, 'message' => 'Contraseña incorrecta']);
                return;
            }

            $userId = htmlspecialchars(trim($_POST['userId']));
            if ($this->userModel->enableUser($userId)) {
                AuditLog::log('ENABLE', "Usuario habilitado (ID: $userId)", 'users', $userId);
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Error']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
        }
    }

    public function deleteUser()
    {
        header('Content-Type: application/json');
        
        if (!isAdmin()) {
            echo json_encode(['success' => false, 'message' => 'No autorizado']);
            return;
        }

        if (isset($_POST['userId']) && isset($_POST['adminPassword'])) {
            if (!$this->verifyAdminPassword($_POST['adminPassword'])) {
                echo json_encode(['success' => false, 'message' => 'Contraseña incorrecta']);
                return;
            }

            $userId = htmlspecialchars(trim($_POST['userId']));
            if ($this->userModel->deleteUser($userId)) {
                AuditLog::log('DELETE', "Usuario eliminado de la base de datos (ID: $userId)", 'users', $userId);
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Error al eliminar. Posiblemente existan facturas ligadas a este usuario.']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
        }
    }

    public function recoverPassword()
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $username = htmlspecialchars(trim($_POST['username']));
            $method = $_POST['method'] ?? 'secret';
            $newPassword = trim($_POST['newPassword']);
            $confirmPassword = trim($_POST['confirmPassword']);

            if (empty($username) || empty($newPassword) || empty($confirmPassword)) {
                flash('recover', 'Complete todos los campos', 'alert alert-warning');
                redirect('../view/recuperar.php');
                return;
            }

            if ($newPassword !== $confirmPassword) {
                flash('recover', 'Las contraseñas no coinciden', 'alert alert-warning');
                redirect('../view/recuperar.php');
                return;
            }

            if (strlen($newPassword) < 8) {
                flash('recover', 'La contraseña debe tener al menos 8 caracteres', 'alert alert-warning');
                redirect('../view/recuperar.php');
                return;
            }

            $user = $this->userModel->findUserByUsername($username);
            if (!$user) {
                flash('recover', 'Usuario no encontrado', 'alert alert-danger');
                redirect('../view/recuperar.php');
                return;
            }

            $verified = false;

            if ($method === 'secret') {
                $secretWord = strtolower(trim($_POST['secretWord'] ?? ''));
                if (!empty($user->secretWord) && password_verify($secretWord, $user->secretWord)) {
                    $verified = true;
                } else {
                    flash('recover', 'Palabra secreta incorrecta', 'alert alert-danger');
                    redirect('../view/recuperar.php');
                    return;
                }
            } elseif ($method === 'totp') {
                $code = trim($_POST['totpCode'] ?? '');
                if ($user->totp_enabled && $user->totp_secret && TOTP::verifyCode($user->totp_secret, $code)) {
                    $verified = true;
                } else {
                    flash('recover', 'Código de autenticador incorrecto', 'alert alert-danger');
                    redirect('../view/recuperar.php');
                    return;
                }
            }

            if ($verified) {
                if ($this->userModel->updatePassword($user->userId, $newPassword)) {
                    $this->userModel->unlockUser($user->userId);
                    flash('login', 'Contraseña recuperada correctamente. Inicie sesión.', 'alert alert-success');
                    redirect('../view/login.php');
                } else {
                    flash('recover', 'Error al actualizar contraseña', 'alert alert-danger');
                    redirect('../view/recuperar.php');
                }
            }
        }
    }

    public function keepAlive()
    {
        header('Content-Type: application/json');
        if (isLoggedIn()) {
            $_SESSION['last_activity'] = time();
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
    }

    public function getUsers()
    {
        header('Content-Type: application/json');
        echo json_encode($this->userModel->getUsers());
    }

    public function getUserById()
    {
        header('Content-Type: application/json');
        if (isset($_GET['id'])) {
            echo json_encode($this->userModel->getUserById($_GET['id']));
        }
    }
}

$UserController = new UserController;

if (isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'login': $UserController->login(); break;
        case 'logout': $UserController->logout(); break;
        case 'register': $UserController->register(); break;
        case 'updateUser': $UserController->updateUser(); break;
        case 'resetPassword': $UserController->resetPassword(); break;
        case 'updatePassword': $UserController->updatePassword(); break;
        case 'disable': $UserController->disableUser(); break;
        case 'enable': $UserController->enableUser(); break;
        case 'deleteUser': $UserController->deleteUser(); break;
        case 'recover': $UserController->recoverPassword(); break;
        case 'keepAlive': $UserController->keepAlive(); break;
        case 'getAll': $UserController->getUsers(); break;
        case 'getById': $UserController->getUserById(); break;
        default: redirect('../view/login.php');
    }
}
