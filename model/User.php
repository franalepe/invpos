<?php
require_once __DIR__ . '/../lib/db.php';

class User
{
    private $db;

    public function __construct()
    {
        $this->db = new DB;
    }

    // Encontrar usuario por nombre de usuario
    public function findUserByUsername($username)
    {
        $this->db->query('SELECT * FROM users WHERE userUid = :username');
        $this->db->bind(':username', $username);
        $row = $this->db->single();

        if ($this->db->rowCount() > 0) {
            return $row;
        } else {
            return false;
        }
    }

    public function getUsers()
    {
        $this->db->query('SELECT * FROM users');
        return $this->db->resultSet();
    }

    public function getUserById($id)
    {
        $this->db->query('SELECT * FROM users WHERE userId = :id');
        $this->db->bind(':id', $id);
        return $this->db->single();
    }

    public function getInactiveUsers()
    {
        $this->db->query('SELECT * FROM users WHERE IS_ACTIVE = 0');
        return $this->db->resultSet();
    }

    // Registro del usuario en la base de datos
    public function register($data)
    {
        $this->db->query('INSERT INTO users (userName, userUid, userEmail, userPwd, IS_ADMIN, secretWord) VALUES (:name, :Uid, :email, :password, :is_admin, :secretWord)');
        $this->db->bind(':name', $data['userName']);
        $this->db->bind(':Uid', $data['userUid']);
        $this->db->bind(':email', $data['userEmail'] ?? null);
        $this->db->bind(':password', $data['userPwd']);
        $this->db->bind(':is_admin', $data['IS_ADMIN']);
        $this->db->bind(':secretWord', $data['secretWord']);
        return $this->db->execute();
    }

    // Login
    public function login($name, $password)
    {
        $row = $this->findUserByUsername($name);
        if ($row == false) return false;

        $hashedPassword = $row->userPwd;
        if (password_verify($password, $hashedPassword)) {
            return $row;
        } else {
            return false;
        }
    }

    public function updatePassword($userId, $newPassword)
    {
        $this->db->query('UPDATE users SET userPwd = :password, failed_attempts = 0, locked_until = NULL WHERE userId = :userId');
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $this->db->bind(':password', $hashedPassword);
        $this->db->bind(':userId', $userId);
        return $this->db->execute();
    }

    public function disableUser($userId)
    {
        $this->db->query('UPDATE users SET IS_ACTIVE = 0 WHERE userId = :userId');
        $this->db->bind(':userId', $userId);
        return $this->db->execute();
    }

    public function enableUser($userId)
    {
        $this->db->query('UPDATE users SET IS_ACTIVE = 1 WHERE userId = :userId');
        $this->db->bind(':userId', $userId);
        return $this->db->execute();
    }

    public function deleteUser($userId)
    {
        $this->db->query('DELETE FROM users WHERE userId = :userId');
        $this->db->bind(':userId', $userId);
        return $this->db->execute();
    }

    public function updateLastLogin($userId)
    {
        $this->db->query('UPDATE users SET last_login = NOW(), failed_attempts = 0 WHERE userId = :userId');
        $this->db->bind(':userId', $userId);
        return $this->db->execute();
    }

    public function updateUser($userId, $userName, $isAdmin)
    {
        $this->db->query('UPDATE users SET userName = :userName, IS_ADMIN = :isAdmin WHERE userId = :userId');
        $this->db->bind(':userName', $userName);
        $this->db->bind(':isAdmin', $isAdmin);
        $this->db->bind(':userId', $userId);
        return $this->db->execute();
    }

    // ========== MÉTODOS DE SEGURIDAD ==========

    // Incrementar intentos fallidos
    public function incrementFailedAttempts($userId)
    {
        $this->db->query('UPDATE users SET failed_attempts = failed_attempts + 1 WHERE userId = :userId');
        $this->db->bind(':userId', $userId);
        return $this->db->execute();
    }

    // Bloquear usuario
    public function lockUser($userId, $minutes = 30)
    {
        $this->db->query('UPDATE users SET IS_ACTIVE = 0, locked_until = DATE_ADD(NOW(), INTERVAL :minutes MINUTE) WHERE userId = :userId');
        $this->db->bind(':minutes', $minutes);
        $this->db->bind(':userId', $userId);
        return $this->db->execute();
    }

    // Desbloquear usuario (resetear intentos)
    public function unlockUser($userId)
    {
        $this->db->query('UPDATE users SET IS_ACTIVE = 1, failed_attempts = 0, locked_until = NULL WHERE userId = :userId');
        $this->db->bind(':userId', $userId);
        return $this->db->execute();
    }

    // Verificar si usuario está bloqueado
    public function isUserLocked($userId)
    {
        $this->db->query('SELECT locked_until, failed_attempts FROM users WHERE userId = :userId');
        $this->db->bind(':userId', $userId);
        $row = $this->db->single();
        
        if ($row && $row->locked_until) {
            $lockedUntil = strtotime($row->locked_until);
            if ($lockedUntil > time()) {
                return true;
            }
        }
        return false;
    }

    // ========== MÉTODOS 2FA (TOTP) ==========

    // Guardar secreto TOTP
    public function setTotpSecret($userId, $secret)
    {
        $this->db->query('UPDATE users SET totp_secret = :secret WHERE userId = :userId');
        $this->db->bind(':secret', $secret);
        $this->db->bind(':userId', $userId);
        return $this->db->execute();
    }

    // Activar 2FA
    public function enableTotp($userId)
    {
        $this->db->query('UPDATE users SET totp_enabled = 1, last_2fa_verify = NOW() WHERE userId = :userId');
        $this->db->bind(':userId', $userId);
        return $this->db->execute();
    }

    // Desactivar 2FA
    public function disableTotp($userId)
    {
        $this->db->query('UPDATE users SET totp_enabled = 0, totp_secret = NULL WHERE userId = :userId');
        $this->db->bind(':userId', $userId);
        return $this->db->execute();
    }

    // Actualizar última verificación 2FA
    public function updateLast2FAVerify($userId)
    {
        $this->db->query('UPDATE users SET last_2fa_verify = NOW() WHERE userId = :userId');
        $this->db->bind(':userId', $userId);
        return $this->db->execute();
    }

    // Verificar si necesita re-verificar 2FA (cada 1 hora)
    public function needs2FAReVerify($userId, $hoursInterval = 1)
    {
        $this->db->query('SELECT last_2fa_verify, totp_enabled FROM users WHERE userId = :userId');
        $this->db->bind(':userId', $userId);
        $row = $this->db->single();
        
        if (!$row || !$row->totp_enabled) {
            return false;
        }

        if (!$row->last_2fa_verify) {
            return true;
        }

        $lastVerify = strtotime($row->last_2fa_verify);
        $threshold = time() - ($hoursInterval * 3600);
        
        return $lastVerify < $threshold;
    }
}
