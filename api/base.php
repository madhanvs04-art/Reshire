<?php
// Base API Class
require_once __DIR__ . '/../includes/utils.php';
require_once __DIR__ . '/../includes/JWT.php';
require_once __DIR__ . '/../config/database.php';

class API {
    protected $db;
    protected $userId = null;
    protected $isAdmin = false;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        $this->authenticate();
    }

    // JWT Authentication
    protected function authenticate() {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? null;

        if (!$authHeader || !preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
            // For public endpoints, don't throw error
            return;
        }

        $token = $matches[1];
        $payload = JWT::decode($token);

        if (!$payload || !isset($payload['user_id'])) {
            Utils::sendJson(['error' => 'Invalid token'], 401);
        }

        // Verify user exists
        $stmt = $this->db->prepare("SELECT id, is_admin, plan_status FROM users WHERE id = ?");
        $stmt->execute([$payload['user_id']]);
        $user = $stmt->fetch();

        if (!$user) {
            Utils::sendJson(['error' => 'User not found'], 404);
        }

        $this->userId = $user['id'];
        $this->isAdmin = $user['is_admin'];

        // Check if subscription is active for protected endpoints
        if (!$this->isAdmin && $user['plan_status'] !== 'active') {
            Utils::sendJson(['error' => 'Subscription required'], 403);
        }
    }

    // Get current user ID
    protected function getUserId() {
        return $this->userId;
    }

    // Check if admin
    protected function isAdmin() {
        return $this->isAdmin;
    }

    // Require admin access
    protected function requireAdmin() {
        if (!$this->isAdmin) {
            Utils::sendJson(['error' => 'Admin access required'], 403);
        }
    }

    // Paginate results
    protected function paginate($query, $params = []) {
        $page = max(1, $_GET['page'] ?? 1);
        $limit = ITEMS_PER_PAGE;
        $offset = ($page - 1) * $limit;

        $countQuery = "SELECT COUNT(*) FROM ($query) as total";
        $countStmt = $this->db->prepare($countQuery);
        $countStmt->execute($params);
        $total = $countStmt->fetchColumn();

        $paginatedQuery = $query . " LIMIT $limit OFFSET $offset";
        $stmt = $this->db->prepare($paginatedQuery);
        $stmt->execute($params);
        $data = $stmt->fetchAll();

        return [
            'data' => $data,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'pages' => ceil($total / $limit)
            ]
        ];
    }
}
?>
