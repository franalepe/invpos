<?php
require_once __DIR__ . '/../lib/db.php';

class User
{
    private $db;

    public function __construct(?DB $db = null)
    {
        $this->db = $db ?? new DB();
    }

    public function findUserByUsername($username)
    {
        $this->db->query('SELECT * FROM users WHERE userUid = :username');
        $this->db->bind(':username', $username);
        $row = $this->db->single();

        return $row ?: false;
    }

    public function getUsers()
    {
        $this->db->query('SELECT userId, userName, userUid, userEmail, IS_ADMIN, IS_ACTIVE, last_login, totp_enabled FROM users ORDER BY userId ASC');
        return $this->db->resultSet();
    }

    public function getPublicUserById($id)
    {
        $this->db->query('SELECT userId, userName, userUid, userEmail, IS_ADMIN, IS_ACTIVE, last_login, totp_enabled FROM users WHERE userId = :id');
        $this->db->bind(':id', (int)$id, PDO::PARAM_INT);
        return $this->db->single();
    }

    public function getUserById($id)
    {
        $this->db->query('SELECT * FROM users WHERE userId = :id');
        $this->db->bind(':id', (int)$id, PDO::PARAM_INT);
        return $this->db->single();
    }

    public function getInactiveUsers()
    {
        $this->db->query('SELECT userId, userName, userUid, userEmail, IS_ADMIN, IS_ACTIVE, last_login FROM users WHERE IS_ACTIVE = 0');
        return $this->db->resultSet();
    }

    public function register($data)
    {
        $this->db->query('INSERT INTO users (userName, userUid, userEmail, userPwd, IS_ADMIN, secretWord) VALUES (:name, :Uid, :email, :password, :is_admin, :secretWord)');
        $this->db->bind(':name', $data['userName']);
        $this->db->bind(':Uid', $data['userUid']);
        $this->db->bind(':email', $data['userEmail'] ?: null);
        $this->db->bind(':password', $data['userPwd']);
        $this->db->bind(':is_admin', (int)$data['IS_ADMIN'], PDO::PARAM_INT);
        $this->db->bind(':secretWord', $data['secretWord']);
        return $this->db->execute();
    }

    public function login($name, $password)
    {
        $row = $this->findUserByUsername($name);
        if (!$row) {
            return false;
        }
        return password_verify($password, $row->userPwd) ? $row : false;
    }

    public function updatePassword($userId, $newPassword)
    {
        $this->db->query('UPDATE users SET userPwd = :password, failed_attempts = 0, locked_until = NULL WHERE userId = :userId');
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $this->db->bind(':password', $hashedPassword);
        $this->db->bind(':userId', (int)$userId, PDO::PARAM_INT);
        return $this->db->execute();
    }

    public function disableUser($userId)
    {
        $this->db->query('UPDATE users SET IS_ACTIVE = 0 WHERE userId = :userId');
        $this->db->bind(':userId', (int)$userId, PDO::PARAM_INT);
        return $this->db->execute();
    }

    public function enableUser($userId)
    {
        $this->db->query('UPDATE users SET IS_ACTIVE = 1, failed_attempts = 0, locked_until = NULL WHERE userId = :userId');
        $this->db->bind(':userId', (int)$userId, PDO::PARAM_INT);
        return $this->db->execute();
    }

    public function deleteUser($userId)
    {
        $this->db->query('DELETE FROM users WHERE userId = :userId');
        $this->db->bind(':userId', (int)$userId, PDO::PARAM_INT);
        return $this->db->execute();
    }

    public function updateLastLogin($userId)
    {
        $this->db->query('UPDATE users SET last_login = NOW(), failed_attempts = 0 WHERE userId = :userId');
        $this->db->bind(':userId', (int)$userId, PDO::PARAM_INT);
        return $this->db->execute();
    }

    public function updateUser($userId, $userName, $isAdmin)
    {
        $this->db->query('UPDATE users SET userName = :userName, IS_ADMIN = :isAdmin WHERE userId = :userId');
        $this->db->bind(':userName', $userName);
        $this->db->bind(':isAdmin', (int)$isAdmin, PDO::PARAM_INT);
        $this->db->bind(':userId', (int)$userId, PDO::PARAM_INT);
        return $this->db->execute();
    }

    public function incrementFailedAttempts($userId)
    {
        $this->db->query('UPDATE users SET failed_attempts = failed_attempts + 1 WHERE userId = :userId');
        $this->db->bind(':userId', (int)$userId, PDO::PARAM_INT);
        return $this->db->execute();
    }

    public function lockUser($userId, $minutes = 30)
    {
        $this->db->query('UPDATE users SET IS_ACTIVE = 0, locked_until = DATE_ADD(NOW(), INTERVAL :minutes MINUTE) WHERE userId = :userId');
        $this->db->bind(':minutes', (int)$minutes, PDO::PARAM_INT);
        $this->db->bind(':userId', (int)$userId, PDO::PARAM_INT);
        return $this->db->execute();
    }

    public function unlockUser($userId)
    {
        $this->db->query('UPDATE users SET IS_ACTIVE = 1, failed_attempts = 0, locked_until = NULL WHERE userId = :userId');
        $this->db->bind(':userId', (int)$userId, PDO::PARAM_INT);
        return $this->db->execute();
    }

    public function isUserLocked($userId)
    {
        $this->db->query('SELECT locked_until FROM users WHERE userId = :userId');
        $this->db->bind(':userId', (int)$userId, PDO::PARAM_INT);
        $row = $this->db->single();

        if ($row && $row->locked_until) {
            return strtotime($row->locked_until) > time();
        }
        return false;
    }

    public function setTotpSecret($userId, $secret)
    {
        $this->db->query('UPDATE users SET totp_secret = :secret WHERE userId = :userId');
        $this->db->bind(':secret', $secret);
        $this->db->bind(':userId', (int)$userId, PDO::PARAM_INT);
        return $this->db->execute();
    }

    public function enableTotp($userId)
    {
        $this->db->query('UPDATE users SET totp_enabled = 1, last_2fa_verify = NOW() WHERE userId = :userId');
        $this->db->bind(':userId', (int)$userId, PDO::PARAM_INT);
        return $this->db->execute();
    }

    public function disableTotp($userId)
    {
        $this->db->query('UPDATE users SET totp_enabled = 0, totp_secret = NULL WHERE userId = :userId');
        $this->db->bind(':userId', (int)$userId, PDO::PARAM_INT);
        return $this->db->execute();
    }

    public function updateLast2FAVerify($userId)
    {
        $this->db->query('UPDATE users SET last_2fa_verify = NOW() WHERE userId = :userId');
        $this->db->bind(':userId', (int)$userId, PDO::PARAM_INT);
        return $this->db->execute();
    }

    public function needs2FAReVerify($userId, $hoursInterval = 1)
    {
        $this->db->query('SELECT last_2fa_verify, totp_enabled FROM users WHERE userId = :userId');
        $this->db->bind(':userId', (int)$userId, PDO::PARAM_INT);
        $row = $this->db->single();

        if (!$row || !$row->totp_enabled) {
            return false;
        }

        if (!$row->last_2fa_verify) {
            return true;
        }

        return strtotime($row->last_2fa_verify) < (time() - ($hoursInterval * 3600));
    }
}
