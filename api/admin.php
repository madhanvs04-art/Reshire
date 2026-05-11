<?php
// Admin Panel API
require_once __DIR__ . '/base.php';

class AdminAPI extends API {
    public function __construct() {
        parent::__construct();
        $this->requireAdmin(); // All methods require admin
    }

    // Get all users
    public function getUsers() {
        $page = $_GET['page'] ?? 1;
        $limit = ITEMS_PER_PAGE;
        $offset = ($page - 1) * $limit;

        $where = [];
        $params = [];

        if (isset($_GET['plan'])) {
            $where[] = "plan = ?";
            $params[] = $_GET['plan'];
        }

        if (isset($_GET['status'])) {
            $where[] = "plan_status = ?";
            $params[] = $_GET['status'];
        }

        if (isset($_GET['search'])) {
            $where[] = "(company_name LIKE ? OR email LIKE ?)";
            $search = '%' . $_GET['search'] . '%';
            $params[] = $search;
            $params[] = $search;
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $countQuery = "SELECT COUNT(*) FROM users $whereClause";
        $countStmt = $this->db->prepare($countQuery);
        $countStmt->execute($params);
        $total = $countStmt->fetchColumn();

        $query = "
            SELECT id, company_name, email, plan, plan_status, created_at, last_login, is_admin
            FROM users
            $whereClause
            ORDER BY created_at DESC
            LIMIT $limit OFFSET $offset
        ";

        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        $users = $stmt->fetchAll();

        Utils::sendJson([
            'data' => $users,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'pages' => ceil($total / $limit)
            ]
        ]);
    }

    // Update user
    public function updateUser($id) {
        $input = Utils::getJsonInput();

        $allowedFields = ['company_name', 'email', 'plan', 'plan_status', 'is_admin'];
        $updates = [];
        $params = [];

        foreach ($allowedFields as $field) {
            if (isset($input[$field])) {
                $updates[] = "$field = ?";
                $params[] = $input[$field];
            }
        }

        if (empty($updates)) {
            Utils::sendJson(['error' => 'No fields to update'], 400);
        }

        $params[] = $id;
        $query = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = ?";

        try {
            $stmt = $this->db->prepare($query);
            $stmt->execute($params);

            if ($stmt->rowCount() === 0) {
                Utils::sendJson(['error' => 'User not found'], 404);
            }

            Utils::sendJson(['message' => 'User updated successfully']);
        } catch (Exception $e) {
            Utils::sendJson(['error' => 'Update failed: ' . $e->getMessage()], 500);
        }
    }

    // Delete user
    public function deleteUser($id) {
        // Prevent deleting self
        if ($id == $this->getUserId()) {
            Utils::sendJson(['error' => 'Cannot delete your own account'], 400);
        }

        $stmt = $this->db->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id]);

        if ($stmt->rowCount() === 0) {
            Utils::sendJson(['error' => 'User not found'], 404);
        }

        Utils::sendJson(['message' => 'User deleted successfully']);
    }

    // Get all resumes (admin)
    public function getAllResumes() {
        $page = $_GET['page'] ?? 1;
        $limit = ITEMS_PER_PAGE;
        $offset = ($page - 1) * $limit;

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM resumes");
        $countStmt->execute();
        $total = $countStmt->fetchColumn();

        $stmt = $this->db->prepare("
            SELECT r.*, u.company_name as uploaded_by_company
            FROM resumes r
            LEFT JOIN users u ON r.uploaded_by = u.id
            ORDER BY r.created_at DESC
            LIMIT $limit OFFSET $offset
        ");
        $stmt->execute();
        $resumes = $stmt->fetchAll();

        foreach ($resumes as &$resume) {
            $resume['skills'] = json_decode($resume['skills'], true);
            $resume['education'] = json_decode($resume['education'], true);
        }

        Utils::sendJson([
            'data' => $resumes,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'pages' => ceil($total / $limit)
            ]
        ]);
    }

    // Get statistics
    public function getStats() {
        $stats = [];

        // Total users
        $stmt = $this->db->query("SELECT COUNT(*) FROM users");
        $stats['total_users'] = $stmt->fetchColumn();

        // Active subscriptions
        $stmt = $this->db->query("SELECT COUNT(*) FROM users WHERE plan_status = 'active'");
        $stats['active_subscriptions'] = $stmt->fetchColumn();

        // Total resumes
        $stmt = $this->db->query("SELECT COUNT(*) FROM resumes WHERE is_active = 1");
        $stats['total_resumes'] = $stmt->fetchColumn();

        // Searches today
        $stmt = $this->db->query("SELECT COUNT(*) FROM search_history WHERE DATE(searched_at) = CURDATE()");
        $stats['searches_today'] = $stmt->fetchColumn();

        // Monthly revenue
        $stmt = $this->db->query("
            SELECT COALESCE(SUM(amount), 0) FROM payments
            WHERE status = 'captured' AND MONTH(created_at) = MONTH(CURDATE())
        ");
        $stats['monthly_revenue'] = $stmt->fetchColumn();

        // Revenue by plan
        $stmt = $this->db->query("
            SELECT u.plan, COUNT(*) as count, SUM(p.amount) as revenue
            FROM payments p
            JOIN users u ON p.user_id = u.id
            WHERE p.status = 'captured' AND MONTH(p.created_at) = MONTH(CURDATE())
            GROUP BY u.plan
        ");
        $stats['revenue_by_plan'] = $stmt->fetchAll();

        // Recent activity
        $stmt = $this->db->query("
            SELECT al.*, u.company_name
            FROM activity_logs al
            JOIN users u ON al.admin_id = u.id
            ORDER BY al.created_at DESC
            LIMIT 10
        ");
        $stats['recent_activity'] = $stmt->fetchAll();

        Utils::sendJson(['data' => $stats]);
    }
}
?>
