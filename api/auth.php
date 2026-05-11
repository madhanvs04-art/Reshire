<?php
// Authentication API
require_once __DIR__ . '/base.php';

class AuthAPI extends API {
    public function __construct() {
        parent::__construct();
    }

    // User Registration
    public function register() {
        $input = Utils::getJsonInput();
        $required = ['company_name', 'email', 'password', 'confirm_password'];

        if ($missing = Utils::validateRequired($input, $required)) {
            Utils::sendJson(['error' => 'Missing fields: ' . implode(', ', $missing)], 400);
        }

        $companyName = Utils::sanitize($input['company_name']);
        $email = Utils::sanitize(strtolower($input['email']));
        $password = $input['password'];
        $confirmPassword = $input['confirm_password'];

        // Validation
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Utils::sendJson(['error' => 'Invalid email'], 400);
        }

        if (strlen($password) < 8) {
            Utils::sendJson(['error' => 'Password must be at least 8 characters'], 400);
        }

        if ($password !== $confirmPassword) {
            Utils::sendJson(['error' => 'Passwords do not match'], 400);
        }

        // Check if email exists
        $stmt = $this->db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            Utils::sendJson(['error' => 'Email already registered'], 400);
        }

        // Create user
        $passwordHash = Utils::hashPassword($password);
        $verificationToken = Utils::generateToken();

        $stmt = $this->db->prepare("
            INSERT INTO users (company_name, email, password_hash, verification_token, plan_status)
            VALUES (?, ?, ?, ?, 'trial')
        ");

        try {
            $stmt->execute([$companyName, $email, $passwordHash, $verificationToken]);
            $userId = $this->db->lastInsertId();

            // Generate JWT
            $token = JWT::encode([
                'user_id' => $userId,
                'email' => $email,
                'exp' => time() + (86400 * 30) // 30 days
            ]);

            // Send welcome email (uncomment in production)
            // $this->sendWelcomeEmail($email, $companyName, $verificationToken);

            Utils::sendJson([
                'message' => 'Registration successful',
                'user' => ['id' => $userId, 'email' => $email, 'company_name' => $companyName, 'plan' => 'trial'],
                'token' => $token
            ], 201);

        } catch (Exception $e) {
            Utils::sendJson(['error' => 'Registration failed: ' . $e->getMessage()], 500);
        }
    }

    // User Login
    public function login() {
        $input = Utils::getJsonInput();
        $required = ['email', 'password'];

        if ($missing = Utils::validateRequired($input, $required)) {
            Utils::sendJson(['error' => 'Missing fields: ' . implode(', ', $missing)], 400);
        }

        $email = Utils::sanitize(strtolower($input['email']));
        $password = $input['password'];

        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !Utils::verifyPassword($password, $user['password_hash'])) {
            Utils::sendJson(['error' => 'Invalid credentials'], 401);
        }

        // Update last login
        $this->db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);

        // Generate JWT
        $token = JWT::encode([
            'user_id' => $user['id'],
            'email' => $user['email'],
            'is_admin' => $user['is_admin'],
            'exp' => time() + (86400 * 30)
        ]);

        Utils::sendJson([
            'message' => 'Login successful',
            'user' => [
                'id' => $user['id'],
                'email' => $user['email'],
                'company_name' => $user['company_name'],
                'plan' => $user['plan'],
                'is_admin' => (bool)$user['is_admin']
            ],
            'token' => $token
        ]);
    }

    // Forgot Password
    public function forgotPassword() {
        $input = Utils::getJsonInput();

        if (empty($input['email'])) {
            Utils::sendJson(['error' => 'Email required'], 400);
        }

        $email = Utils::sanitize(strtolower($input['email']));
        $resetToken = Utils::generateToken();
        $resetExpires = date('Y-m-d H:i:s', strtotime('+1 hour'));

        $stmt = $this->db->prepare("
            UPDATE users
            SET password_reset_token = ?, password_reset_expires = ?
            WHERE email = ?
        ");
        $stmt->execute([$resetToken, $resetExpires, $email]);

        // Send reset email (uncomment in production)
        // $this->sendResetEmail($email, $resetToken);

        Utils::sendJson(['message' => 'Password reset link sent to your email']);
    }

    // Reset Password
    public function resetPassword() {
        $input = Utils::getJsonInput();
        $required = ['token', 'password', 'confirm_password'];

        if ($missing = Utils::validateRequired($input, $required)) {
            Utils::sendJson(['error' => 'Missing fields'], 400);
        }

        $token = $input['token'];
        $password = $input['password'];
        $confirmPassword = $input['confirm_password'];

        if ($password !== $confirmPassword) {
            Utils::sendJson(['error' => 'Passwords do not match'], 400);
        }

        if (strlen($password) < 8) {
            Utils::sendJson(['error' => 'Password must be at least 8 characters'], 400);
        }

        // Verify token
        $stmt = $this->db->prepare("
            SELECT id FROM users
            WHERE password_reset_token = ?
            AND password_reset_expires > NOW()
        ");
        $stmt->execute([$token]);
        $user = $stmt->fetch();

        if (!$user) {
            Utils::sendJson(['error' => 'Invalid or expired reset token'], 400);
        }

        // Update password
        $passwordHash = Utils::hashPassword($password);
        $stmt = $this->db->prepare("
            UPDATE users
            SET password_hash = ?, password_reset_token = NULL, password_reset_expires = NULL
            WHERE id = ?
        ");
        $stmt->execute([$passwordHash, $user['id']]);

        Utils::sendJson(['message' => 'Password reset successful']);
    }

    // Verify Email
    public function verifyEmail() {
        $token = $_GET['token'] ?? null;
        if (!$token) {
            Utils::sendJson(['error' => 'Token required'], 400);
        }

        $stmt = $this->db->prepare("
            UPDATE users SET email_verified = TRUE, verification_token = NULL
            WHERE verification_token = ?
        ");
        $stmt->execute([$token]);

        if ($stmt->rowCount() > 0) {
            Utils::sendJson(['message' => 'Email verified successfully']);
        } else {
            Utils::sendJson(['error' => 'Invalid token'], 400);
        }
    }
}
?>
