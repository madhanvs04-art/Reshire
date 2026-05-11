<?php
// Resume Management API
require_once __DIR__ . '/base.php';

class ResumeAPI extends API {
    public function __construct() {
        parent::__construct();
    }

    // Upload Resume (Admin only or self-upload for candidates)
    public function upload() {
        // Check if user is admin or has active subscription
        if (!$this->isAdmin && !$this->hasActiveSubscription()) {
            Utils::sendJson(['error' => 'Subscription required to upload resumes'], 403);
        }

        if (!isset($_FILES['resume'])) {
            Utils::sendJson(['error' => 'No file uploaded'], 400);
        }

        $file = $_FILES['resume'];
        $errors = [];

        // Validate file
        if ($file['error'] !== UPLOAD_ERR_OK) {
            Utils::sendJson(['error' => 'Upload failed with error code: ' . $file['error']], 400);
        }

        if ($file['size'] > UPLOAD_MAX_SIZE) {
            Utils::sendJson(['error' => 'File too large. Max ' . Utils::formatFileSize(UPLOAD_MAX_SIZE)], 400);
        }

        if (!Utils::isAllowedFile($file['name'])) {
            Utils::sendJson(['error' => 'Invalid file type. Allowed: ' . implode(', ', ALLOWED_EXTENSIONS)], 400);
        }

        // Create upload directory if not exists
        if (!is_dir(UPLOAD_DIR)) {
            mkdir(UPLOAD_DIR, 0755, true);
        }

        // Generate unique filename
        $fileName = Utils::generateFileName($file['name']);
        $filePath = UPLOAD_DIR . $fileName;
        $relativePath = 'uploads/' . $fileName;

        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $filePath)) {
            Utils::sendJson(['error' => 'Failed to move uploaded file'], 500);
        }

        // Get form data
        $formData = $_POST;
        $candidateName = Utils::sanitize($formData['candidate_name'] ?? 'Unknown');
        $candidateEmail = Utils::sanitize($formData['candidate_email'] ?? null);
        $candidatePhone = Utils::sanitize($formData['candidate_phone'] ?? null);

        // Parse resume (basic - implement proper parser later)
        $parsedData = $this->parseResume($filePath, $file['type']);

        // Insert into database
        $stmt = $this->db->prepare("
            INSERT INTO resumes (
                user_id, uploaded_by, candidate_name, candidate_email, candidate_phone,
                file_name, file_path, file_size, file_type,
                skills, experience_years, current_job_title, current_company,
                previous_companies, education, certifications, languages,
                expected_salary_min, expected_salary_max, current_location,
                preferred_locations, resume_summary, quality_score
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $this->userId, // candidate self-registration or null
            $this->userId, // uploader (admin/company)
            $candidateName,
            $candidateEmail,
            $candidatePhone,
            $file['name'],
            $relativePath,
            $file['size'],
            $file['type'],
            json_encode($parsedData['skills']),
            $parsedData['experience_years'],
            $parsedData['current_job_title'],
            $parsedData['current_company'],
            json_encode($parsedData['previous_companies']),
            json_encode($parsedData['education']),
            json_encode($parsedData['certifications']),
            json_encode($parsedData['languages']),
            $parsedData['expected_salary_min'],
            $parsedData['expected_salary_max'],
            $parsedData['current_location'],
            json_encode($parsedData['preferred_locations']),
            $parsedData['resume_summary'],
            $parsedData['quality_score']
        ]);

        $resumeId = $this->db->lastInsertId();

        Utils::sendJson([
            'message' => 'Resume uploaded successfully',
            'resume_id' => $resumeId,
            'parsed_data' => $parsedData
        ], 201);
    }

    // Get all resumes with filters (for search)
    public function getAll() {
        $page = $_GET['page'] ?? 1;
        $limit = ITEMS_PER_PAGE;
        $offset = ($page - 1) * $limit;

        $where = ["r.is_active = 1"];
        $params = [];

        // Filters
        if (isset($_GET['skills'])) {
            $skills = explode(',', $_GET['skills']);
            foreach ($skills as $i => $skill) {
                $where[] = "JSON_CONTAINS(r.skills, '\"$skill\"')";
            }
        }

        if (isset($_GET['location'])) {
            $where[] = "r.current_location LIKE ?";
            $params[] = '%' . $_GET['location'] . '%';
        }

        if (isset($_GET['experience_min'])) {
            $where[] = "r.experience_years >= ?";
            $params[] = $_GET['experience_min'];
        }

        if (isset($_GET['experience_max'])) {
            $where[] = "r.experience_years <= ?";
            $params[] = $_GET['experience_max'];
        }

        $whereClause = implode(' AND ', $where);

        // Count total
        $countQuery = "SELECT COUNT(*) FROM resumes r WHERE $whereClause";
        $countStmt = $this->db->prepare($countQuery);
        $countStmt->execute($params);
        $total = $countStmt->fetchColumn();

        // Get data
        $query = "
            SELECT r.*, u.company_name as uploaded_by_company
            FROM resumes r
            LEFT JOIN users u ON r.uploaded_by = u.id
            WHERE $whereClause
            ORDER BY r.created_at DESC
            LIMIT $limit OFFSET $offset
        ";

        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        $resumes = $stmt->fetchAll();

        // Format response
        foreach ($resumes as &$resume) {
            $resume['skills'] = json_decode($resume['skills'], true);
            $resume['education'] = json_decode($resume['education'], true);
            $resume['languages'] = json_decode($resume['languages'], true);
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

    // Get single resume
    public function get($id) {
        $stmt = $this->db->prepare("
            SELECT r.*, u.company_name as uploaded_by_company
            FROM resumes r
            LEFT JOIN users u ON r.uploaded_by = u.id
            WHERE r.id = ? AND r.is_active = 1
        ");
        $stmt->execute([$id]);
        $resume = $stmt->fetch();

        if (!$resume) {
            Utils::sendJson(['error' => 'Resume not found'], 404);
        }

        // Increment view count
        $this->db->prepare("UPDATE resumes SET views_count = views_count + 1 WHERE id = ?")->execute([$id]);

        // Parse JSON fields
        $jsonFields = ['skills', 'previous_companies', 'education', 'certifications', 'languages', 'preferred_locations'];
        foreach ($jsonFields as $field) {
            $resume[$field] = json_decode($resume[$field], true) ?? [];
        }

        Utils::sendJson(['data' => $resume]);
    }

    // Save/Shortlist candidate
    public function saveCandidate($resumeId) {
        $userId = $this->getUserId();

        // Check if already saved
        $stmt = $this->db->prepare("SELECT id FROM saved_candidates WHERE user_id = ? AND resume_id = ?");
        $stmt->execute([$userId, $resumeId]);

        if ($stmt->fetch()) {
            Utils::sendJson(['error' => 'Candidate already saved'], 400);
        }

        $notes = $_POST['notes'] ?? null;
        $tags = isset($_POST['tags']) ? json_encode($_POST['tags']) : null;

        $stmt = $this->db->prepare("
            INSERT INTO saved_candidates (user_id, resume_id, notes, tags)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$userId, $resumeId, $notes, $tags]);

        // Update shortlisted count
        $this->db->prepare("UPDATE resumes SET shortlisted_count = shortlisted_count + 1 WHERE id = ?")->execute([$resumeId]);

        Utils::sendJson(['message' => 'Candidate saved successfully']);
    }

    // Get saved candidates
    public function getSaved() {
        $userId = $this->getUserId();
        $page = $_GET['page'] ?? 1;
        $limit = ITEMS_PER_PAGE;
        $offset = ($page - 1) * $limit;

        $query = "
            SELECT
                sc.*,
                r.candidate_name, r.current_job_title, r.current_company,
                r.experience_years, r.current_location, r.skills,
                r.file_path as resume_url
            FROM saved_candidates sc
            JOIN resumes r ON sc.resume_id = r.id
            WHERE sc.user_id = ?
            ORDER BY sc.created_at DESC
            LIMIT $limit OFFSET $offset
        ";

        $stmt = $this->db->prepare($query);
        $stmt->execute([$userId]);
        $saved = $stmt->fetchAll();

        foreach ($saved as &$item) {
            $item['skills'] = json_decode($item['skills'], true);
            $item['tags'] = json_decode($item['tags'], true);
        }

        Utils::sendJson(['data' => $saved]);
    }

    // AI-powered search
    public function search() {
        $query = $_GET['q'] ?? '';
        if (empty($query)) {
            Utils::sendJson(['error' => 'Search query required'], 400);
        }

        // Save search history
        $this->saveSearchHistory($query);

        // Simple search (implement AI/embedding later)
        $searchTerm = '%' . $query . '%';
        $page = $_GET['page'] ?? 1;
        $limit = ITEMS_PER_PAGE;
        $offset = ($page - 1) * $limit;

        $stmt = $this->db->prepare("
            SELECT r.*, u.company_name as uploaded_by_company
            FROM resumes r
            LEFT JOIN users u ON r.uploaded_by = u.id
            WHERE r.is_active = 1
              AND (r.candidate_name LIKE ? OR r.current_job_title LIKE ? OR r.resume_summary LIKE ?)
            ORDER BY r.quality_score DESC
            LIMIT $limit OFFSET $offset
        ");
        $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
        $resumes = $stmt->fetchAll();

        // Get total count
        $countStmt = $this->db->prepare("
            SELECT COUNT(*) FROM resumes
            WHERE is_active = 1
              AND (candidate_name LIKE ? OR current_job_title LIKE ? OR resume_summary LIKE ?)
        ");
        $countStmt->execute([$searchTerm, $searchTerm, $searchTerm]);
        $total = $countStmt->fetchColumn();

        foreach ($resumes as &$resume) {
            $resume['skills'] = json_decode($resume['skills'], true);
            $resume['education'] = json_decode($resume['education'], true);
        }

        Utils::sendJson([
            'query' => $query,
            'data' => $resumes,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'pages' => ceil($total / $limit)
            ]
        ]);
    }

    // Parse resume file (basic implementation)
    private function parseResume($filePath, $mimeType) {
        // This is a basic parser - integrate proper library like:
        // - PDF: pdftotext, or收了收
        // - DOCX: PHPWord or zip extraction
        $parsed = [
            'skills' => ['PHP', 'JavaScript', 'HTML', 'CSS'], // Extract from text
            'experience_years' => 3,
            'current_job_title' => 'Software Developer',
            'current_company' => 'Tech Company',
            'previous_companies' => ['Previous Corp', 'StartUp Inc'],
            'education' => [['degree' => 'B.Tech', 'institution' => 'University', 'year' => 2018]],
            'certifications' => [],
            'languages' => ['English', 'Hindi'],
            'expected_salary_min' => null,
            'expected_salary_max' => null,
            'current_location' => 'Mumbai, India',
            'preferred_locations' => [],
            'resume_summary' => 'Experienced software developer...',
            'quality_score' => 75
        ];

        // TODO: Implement actual PDF/DOCX parsing
        // - Use Smalot/pdfparser for PDFs
        // - Use PHPWord for DOCX
        // - Extract with regex patterns

        return $parsed;
    }

    // Check subscription
    private function hasActiveSubscription() {
        $stmt = $this->db->prepare("
            SELECT plan_status FROM users WHERE id = ?
        ");
        $stmt->execute([$this->getUserId()]);
        $user = $stmt->fetch();
        return $user && $user['plan_status'] === 'active';
    }

    // Save search history
    private function saveSearchHistory($query) {
        $stmt = $this->db->prepare("
            INSERT INTO search_history (user_id, query, filters)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([
            $this->getUserId(),
            $query,
            json_encode($_GET)
        ]);
    }
}
?>
