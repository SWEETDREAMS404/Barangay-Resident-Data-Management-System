<?php
require_once 'config.php';

// Base User Class
abstract class User
{
    protected $id;
    protected $username;
    protected $role;
    protected $db;

    public function __construct($id = null)
    {
        $this->db = Database::getInstance()->getConnection();
        if ($id) {
            $this->id = $id;
            $this->loadUser();
        }
    }

    protected function loadUser()
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$this->id]);
        $user = $stmt->fetch();
        if ($user) {
            $this->username = $user['username'];
            $this->role = $user['role'];
        }
    }

    public static function authenticate($username, $password)
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM users WHERE username = ? AND status = 'active'");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            logActivity($user['id'], 'Login', 'User logged in');
            return true;
        }
        return false;
    }

    public static function logout()
    {
        if (isset($_SESSION['user_id'])) {
            logActivity($_SESSION['user_id'], 'Logout', 'User logged out');
        }
        session_destroy();
        redirect('login.php');
    }

    abstract public function getDashboardData();
}

// Secretary Class
class Secretary extends User
{
    public function __construct($id = null)
    {
        parent::__construct($id);
    }

    public function getDashboardData()
    {
        return [
            'pending_residents' => $this->getPendingResidents(),
            'pending_requests'  => $this->getPendingDocuments(),
            'recent_activity'   => $this->getRecentActivity(),
            'pending_complaints' => $this->getPendingComplaints(),
            'households'         => $this->getAllHouseholds()
        ];
    }

    /* ================= RESIDENTS ================= */

    public function getPendingResidents()
    {
        $stmt = $this->db->query("SELECT COUNT(*) FROM residents WHERE is_verified = 'pending'");
        return $stmt->fetchColumn();
    }

    public function verifyResident($residentId, $action, $remarks = '')
    {
        $status = ($action === 'approve') ? 'verified' : 'rejected';

        // First, get the user_id from residents table
        $getUserStmt = $this->db->prepare("SELECT user_id FROM residents WHERE id = ?");
        $getUserStmt->execute([$residentId]);
        $resident = $getUserStmt->fetch(PDO::FETCH_ASSOC);

        if (!$resident) {
            return false;
        }

        $userId = $resident['user_id'];

        // Update resident status WITH rejection reason
        $updateResident = $this->db->prepare("
        UPDATE residents 
        SET is_verified = ?, 
            rejection_reason = ?, 
            verified_by = ?, 
            verified_at = NOW()
        WHERE id = ?
    ");

        // Set rejection_reason only if rejected, otherwise NULL
        $rejectionReason = ($action === 'reject') ? $remarks : null;
        $updateResident->execute([$status, $rejectionReason, $this->id, $residentId]);

        // If rejected, mark the account for deletion (but DON'T delete it yet)
        // The auto-cleanup will delete it after 7 days
        if ($status === 'rejected') {
            $updateUser = $this->db->prepare("
            UPDATE users
            SET status = 'inactive', deleted_at = NOW()
            WHERE id = ?
        ");
            $updateUser->execute([$userId]);

            // Also update the resident record
            $updateResidentDeleted = $this->db->prepare("
            UPDATE residents
            SET deleted_at = NOW()
            WHERE id = ?
        ");
            $updateResidentDeleted->execute([$residentId]);
        }

        // Enhanced activity logging with rejection reason
        $actionText = $action === 'approve' ? 'verified' : 'rejected';
        $details = "Resident ID: $residentId - Status: $actionText";
        if ($remarks) {
            $details .= " - Reason: $remarks";
        }

        logActivity(
            $this->id,
            'Verify Resident',
            $details
        );

        return true;
    }
    /*** Automatically delete rejected accounts older than specified days */
    public function cleanupRejectedAccounts($days = 30)
    {
        try {
            // First, get the user IDs that need to be deleted
            $selectStmt = $this->db->prepare("
            SELECT id, username, status, deleted_at FROM users 
            WHERE status = 'inactive' 
            AND deleted_at IS NOT NULL
            AND deleted_at <= DATE_SUB(NOW(), INTERVAL ? DAY)
        ");
            $selectStmt->execute([$days]);
            $users = $selectStmt->fetchAll(PDO::FETCH_ASSOC);

            // DEBUG: Log what we found
            error_log("Cleanup found " . count($users) . " users to delete");
            foreach ($users as $user) {
                error_log("User to delete: ID={$user['id']}, Username={$user['username']}, Status={$user['status']}, DeletedAt={$user['deleted_at']}");
            }

            if (empty($users)) {
                error_log("No users found to delete");
                return 0;
            }

            $deleted_count = 0;

            // Delete each user and their resident record
            foreach ($users as $user) {
                $userId = $user['id'];

                // Delete from residents first
                $deleteResident = $this->db->prepare("DELETE FROM residents WHERE user_id = ?");
                $deleteResident->execute([$userId]);
                error_log("Deleted resident for user_id: $userId");

                // Delete from users
                $deleteUser = $this->db->prepare("DELETE FROM users WHERE id = ?");
                $deleteUser->execute([$userId]);
                error_log("Deleted user: $userId");

                $deleted_count++;
            }

            if ($deleted_count > 0) {
                logActivity($this->id, 'Auto Cleanup', "Deleted $deleted_count rejected accounts");
            }

            return $deleted_count;
        } catch (PDOException $e) {
            error_log("Auto cleanup error: " . $e->getMessage());
            return 0;
        }
    }

    public function getAllResidents($filter = 'all')
    {
        $sql = "SELECT r.*, u.username 
            FROM residents r 
            LEFT JOIN users u ON r.user_id = u.id";

        if ($filter !== 'all') {
            $sql .= " WHERE r.is_verified = ?";
        }

        $sql .= " ORDER BY r.created_at DESC";  // Add this line

        if ($filter !== 'all') {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$filter]);
        } else {
            $stmt = $this->db->query($sql);
        }

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /* ================= DOCUMENTS ================= */

    public function getPendingDocuments()
    {
        $stmt = $this->db->query("SELECT COUNT(*) FROM document_requests WHERE status = 'pending'");
        return $stmt->fetchColumn();
    }

    public function getAllDocumentRequests($filter = 'all')
    {
        $sql = "
        SELECT dr.*,
               CONCAT(r.first_name, ' ', r.last_name) AS resident_name
        FROM document_requests dr
        JOIN residents r ON dr.resident_id = r.id
    ";

        if ($filter !== 'all') {
            $sql .= " WHERE dr.status = ?";
            $sql .= " ORDER BY dr.request_date DESC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$filter]);
        } else {
            $sql .= " ORDER BY dr.request_date DESC";
            $stmt = $this->db->query($sql);
        }

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function processDocumentRequest($requestId, $action, $remarks = '')
    {
        $status = ($action === 'approve') ? 'approved' : 'rejected';

        // Get document type and price
        $docQuery = $this->db->prepare("
        SELECT dr.document_type, dp.price 
        FROM document_requests dr
        LEFT JOIN document_prices dp ON dr.document_type = dp.document_type
        WHERE dr.id = ?
    ");
        $docQuery->execute([$requestId]);
        $docData = $docQuery->fetch(PDO::FETCH_ASSOC);

        // Build the UPDATE query based on action
        if ($action === 'approve') {
            $stmt = $this->db->prepare("
            UPDATE document_requests
            SET status = ?, 
                remarks = ?, 
                processed_by = ?, 
                processed_at = NOW(),
                approved_by = ?,
                approved_at = NOW(),
                payment_status = 'unpaid',
                payment_amount = ?
            WHERE id = ?
        ");

            $paymentAmount = $docData['price'] ?? 0.00;
            $result = $stmt->execute([$status, $remarks, $this->id, $this->id, $paymentAmount, $requestId]);
        } else {
            // For rejected documents, don't set approved_by/approved_at
            $stmt = $this->db->prepare("
            UPDATE document_requests
            SET status = ?, 
                remarks = ?, 
                processed_by = ?, 
                processed_at = NOW(),
                payment_status = 'unpaid',
                payment_amount = ?
            WHERE id = ?
        ");

            $paymentAmount = $docData['price'] ?? 0.00;
            $result = $stmt->execute([$status, $remarks, $this->id, $paymentAmount, $requestId]);
        }

        if ($result) {
            logActivity(
                $this->id,
                'Process Document Request',
                "Request ID: $requestId - Status: $status"
            );
        }

        return $result;
    }

    public function releaseDocument($requestId)
    {
        // First check if payment is done
        $checkStmt = $this->db->prepare("
        SELECT payment_status FROM document_requests WHERE id = ?
    ");
        $checkStmt->execute([$requestId]);
        $doc = $checkStmt->fetch(PDO::FETCH_ASSOC);

        if ($doc['payment_status'] !== 'paid') {
            return false; // Don't allow release if not paid
        }

        $stmt = $this->db->prepare("
        UPDATE document_requests
        SET status = 'released', released_at = NOW()
        WHERE id = ?
    ");

        $result = $stmt->execute([$requestId]);

        if ($result) {
            logActivity(
                $this->id,
                'Release Document',
                "Request ID: $requestId"
            );
        }

        return $result;
    }
    /* ================= PAYMENTS (FIXED) ================= */

    public function getApprovedDocuments()
    {
        $stmt = $this->db->query("
        SELECT dr.*,
               CONCAT(r.first_name, ' ', r.last_name) AS resident_name,
               dp.price,
               IFNULL(dr.payment_status, 'unpaid') AS payment_status
        FROM document_requests dr
        JOIN residents r ON dr.resident_id = r.id
        LEFT JOIN document_prices dp ON dr.document_type = dp.document_type
        WHERE dr.status IN ('approved', 'released')
        ORDER BY dr.processed_at DESC
    ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function recordPayment($requestId, $amount, $method)
    {
        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("
                UPDATE document_requests
                SET payment_status = 'paid',
                    payment_amount = ?,
                    payment_method = ?,
                    payment_date = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$amount, $method, $requestId]);

            logActivity(
                $this->id,
                'Record Payment',
                "Request ID: $requestId | ₱$amount | $method"
            );

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log($e->getMessage());
            return false;
        }
    }

    /* ================= ACTIVITY & COMPLAINTS ================= */

    private function getRecentActivity()
    {
        $stmt = $this->db->prepare("
            SELECT * FROM activity_logs
            WHERE user_id = ?
            ORDER BY created_at DESC
            LIMIT 10
        ");
        $stmt->execute([$this->id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPendingComplaints()
    {
        $stmt = $this->db->query("
            SELECT COUNT(*) FROM blotter_records WHERE status = 'pending'
        ");
        return $stmt->fetchColumn();
    }

    public function getActivityLogs($limit = 50, $user_type = null)
    {
        $sql = "SELECT al.*, 
               u.username,
               u.role
            FROM activity_logs al
            JOIN users u ON al.user_id = u.id";

        if ($user_type === 'secretary') {
            $sql .= " WHERE u.role = 'secretary'";
        } elseif ($user_type === 'captain') {
            $sql .= " WHERE u.role = 'captain'";
        }

        $sql .= " ORDER BY al.created_at DESC LIMIT ?";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$limit]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    /* ================= HOUSEHOLDS ================= */

    // Get all households with head names
    public function getAllHouseholds()
    {
        $sql = "SELECT h.*, 
                   CONCAT(r.first_name, ' ', r.last_name) AS head_name
            FROM households h
            JOIN residents r ON h.household_head_id = r.id
            ORDER BY h.created_at DESC";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get verified residents for household head dropdown
    public function getVerifiedResidents()
    {
        $sql = "SELECT id, first_name, last_name
            FROM residents
            WHERE is_verified = 'verified'
            ORDER BY first_name, last_name";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Add household
    public function addHousehold($household_head_id, $address, $description)
    {
        // 🛑 CHECK FIRST: is this resident already a household head?
        $check = $this->db->prepare(
            "SELECT id FROM households WHERE household_head_id = ? LIMIT 1"
        );
        $check->execute([$household_head_id]);

        if ($check->fetch()) {
            return [
                'success' => false,
                'message' => 'This resident is already a household head.'
            ];
        }

        // ✅ INSERT only if not existing
        $stmt = $this->db->prepare(
            "INSERT INTO households (household_head_id, address, description)
         VALUES (?, ?, ?)"
        );
        $stmt->execute([$household_head_id, $address, $description]);

        logActivity(
            $this->id,
            'Add Household',
            "Household Head ID: $household_head_id"
        );

        return [
            'success' => true,
            'message' => 'Household added successfully.'
        ];
    }


    // Delete household
    public function deleteHousehold($household_id)
    {
        $sql = "DELETE FROM households WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':id' => $household_id
        ]);

        // ✅ correct logging
        logActivity(
            $this->id,
            'Delete Household',
            "Household ID: $household_id"
        );

        return true;
    }

    /* ================= COMPLAINTS ================= */

    public function getAllComplaints($filter = 'all')
    {
        $query = "SELECT 
                br.*,
                CONCAT(r.first_name, ' ', r.last_name) as complainant_name
              FROM blotter_records br
              JOIN residents r ON br.complainant_id = r.id";

        if ($filter !== 'all') {
            $query .= " WHERE br.status = :status";
        }

        $query .= " ORDER BY br.created_at DESC";

        $stmt = $this->db->prepare($query);

        if ($filter !== 'all') {
            $stmt->bindParam(':status', $filter);
        }

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function processComplaint($complaint_id, $action, $remarks)
    {
        $stmt = $this->db->prepare("
        UPDATE blotter_records 
        SET status = :status, 
            remarks = :remarks,
            recorded_by = :recorded_by,
            updated_at = NOW()
        WHERE id = :complaint_id
    ");

        $stmt->bindParam(':status', $action);
        $stmt->bindParam(':remarks', $remarks);
        $stmt->bindParam(':recorded_by', $this->id);
        $stmt->bindParam(':complaint_id', $complaint_id);

        // Log the activity
        logActivity(
            $this->id,
            'Update Complaint Status',
            "Complaint ID: $complaint_id - Status: $action"
        );

        return $stmt->execute();
    }
    /**
     * Add a new investigation entry (continuation/part 2, 3, etc.)
     */
    public function addInvestigationEntry($complaint_id, $status, $remarks)
    {
        try {
            // Get the next part number for this complaint
            $partStmt = $this->db->prepare("
            SELECT COALESCE(MAX(part_number), 0) + 1 AS next_part
            FROM complaint_investigations
            WHERE complaint_id = ?
        ");
            $partStmt->execute([$complaint_id]);
            $nextPart = $partStmt->fetchColumn();

            // Insert the new investigation entry
            $stmt = $this->db->prepare("
            INSERT INTO complaint_investigations
                (complaint_id, part_number, status, remarks, recorded_by, created_at)
            VALUES
                (:complaint_id, :part_number, :status, :remarks, :recorded_by, NOW())
        ");
            $stmt->execute([
                ':complaint_id' => $complaint_id,
                ':part_number'  => $nextPart,
                ':status'       => $status,
                ':remarks'      => $remarks,
                ':recorded_by'  => $this->id
            ]);

            // Also update the main complaint status and remarks
            $updateStmt = $this->db->prepare("
            UPDATE blotter_records
            SET status      = :status,
                remarks     = :remarks,
                recorded_by = :recorded_by,
                updated_at  = NOW()
            WHERE id = :complaint_id
        ");
            $updateStmt->execute([
                ':status'       => $status,
                ':remarks'      => $remarks,
                ':recorded_by'  => $this->id,
                ':complaint_id' => $complaint_id
            ]);

            logActivity(
                $this->id,
                'Investigation Update',
                "Complaint ID: $complaint_id | Part: $nextPart | Status: $status"
            );

            return true;
        } catch (PDOException $e) {
            error_log("Investigation entry error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get all investigation entries for a complaint
     */
    public function getInvestigationHistory($complaint_id)
    {
        try {
            $stmt = $this->db->prepare("
            SELECT ci.*,
                   u.username AS recorded_by_name
            FROM complaint_investigations ci
            LEFT JOIN users u ON ci.recorded_by = u.id
            WHERE ci.complaint_id = ?
            ORDER BY ci.part_number ASC
        ");
            $stmt->execute([$complaint_id]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Get investigation history error: " . $e->getMessage());
            return [];
        }
    }
    public function getComplaintById($complaint_id)
    {
        $stmt = $this->db->prepare("
        SELECT br.*, 
               CONCAT(comp.first_name, ' ', comp.last_name) as complainant_name,
               br.respondent_name,
               CONCAT(u.first_name, ' ', u.last_name) as processed_by_name
        FROM blotter_records br
        LEFT JOIN residents comp ON br.complainant_id = comp.id
        LEFT JOIN users u ON br.recorded_by = u.id
        WHERE br.id = ?
    ");
        $stmt->execute([$complaint_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    /* ================= PRICING MANAGEMENT ================= */

    public function getAllDocumentPrices()
    {
        $sql = "SELECT * FROM document_prices ORDER BY document_type";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateDocumentPrice($document_type, $new_price)
    {
        $stmt = $this->db->prepare("
        UPDATE document_prices 
        SET price = :price, 
            updated_at = NOW()
        WHERE document_type = :document_type
    ");

        $stmt->execute([
            ':price' => $new_price,
            ':document_type' => $document_type
        ]);

        // Log the activity
        logActivity(
            $this->id,
            'Update Document Price',
            "$document_type = ₱$new_price"
        );

        return true;
    }


    /**
     * Get age category statistics for verified residents
     */
    public function getAgeCategoryStats()
    {
        $stmt = $this->db->prepare("
        SELECT 
            age_category,
            COUNT(*) as count
        FROM residents 
        WHERE is_verified = 'verified' 
            AND age_category IS NOT NULL
        GROUP BY age_category
        ORDER BY FIELD(age_category, 'Minor', 'Adult', 'Senior')
    ");
        $stmt->execute();

        $stats = [
            'Minor' => 0,
            'Adult' => 0,
            'Senior' => 0
        ];

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $stats[$row['age_category']] = (int)$row['count'];
        }

        return $stats;
    }

    /**
     * Get all residents with age and category information
     */
    public function getAllResidentsWithAge($filter = 'all')
    {
        $sql = "SELECT 
            id, 
            first_name, 
            last_name, 
            date_of_birth,
            age,
            age_category,
            address, 
            is_verified 
        FROM residents";

        if ($filter !== 'all') {
            $sql .= " WHERE is_verified = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$filter]);
        } else {
            $sql .= " ORDER BY last_name, first_name";
            $stmt = $this->db->query($sql);
        }

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Enhanced dashboard data with age categories
     */
    public function getDashboardDataWithAge()
    {
        // Get existing dashboard data
        $data = $this->getDashboardData();

        // Add age category statistics
        $data['age_categories'] = $this->getAgeCategoryStats();
        $data['total_minors'] = $data['age_categories']['Minor'];
        $data['total_adults'] = $data['age_categories']['Adult'];
        $data['total_seniors'] = $data['age_categories']['Senior'];

        return $data;
    }
    /**
     * Get new document requests since a specific timestamp
     */
    public function getNewDocumentsSince($timestamp)
    {
        $sql = "
        SELECT dr.*,
               CONCAT(r.first_name, ' ', r.last_name) AS resident_name
        FROM document_requests dr
        JOIN residents r ON dr.resident_id = r.id
        WHERE dr.request_date > ?
        ORDER BY dr.request_date DESC
    ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$timestamp]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get new complaints since a specific timestamp
     */
    public function getNewComplaintsSince($timestamp)
    {
        $sql = "
        SELECT br.*,
               CONCAT(r.first_name, ' ', r.last_name) as complainant_name
        FROM blotter_records br
        JOIN residents r ON br.complainant_id = r.id
        WHERE br.created_at > ?
        ORDER BY br.created_at DESC
    ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$timestamp]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}


// Captain Class
class Captain extends User
{
    public function __construct($id = null)
    {
        parent::__construct($id);
    }

    public function getDashboardData()
    {
        $data = [];
        $data['total_population'] = $this->getTotalPopulation();
        $data['monthly_requests'] = $this->getMonthlyRequests();
        $data['yearly_requests'] = $this->getYearlyRequests();
        $data['demographics'] = $this->getDemographics();
        return $data;
    }

    public function getTotalPopulation()
    {
        $stmt = $this->db->query("SELECT COUNT(*) as count FROM residents WHERE is_verified = 'verified'");
        return $stmt->fetch()['count'];
    }

    public function getMonthlyRequests()
    {
        $stmt = $this->db->query("SELECT MONTH(request_date) as month, COUNT(*) as count FROM document_requests WHERE YEAR(request_date) = YEAR(CURDATE()) GROUP BY MONTH(request_date)");
        return $stmt->fetchAll();
    }

    public function getYearlyRequests()
    {
        $stmt = $this->db->query("SELECT YEAR(request_date) as year, COUNT(*) as count FROM document_requests GROUP BY YEAR(request_date)");
        return $stmt->fetchAll();
    }

    public function getDemographics()
    {
        $data = [];
        $stmt = $this->db->query("SELECT gender, COUNT(*) as count FROM residents WHERE is_verified = 'verified' GROUP BY gender");
        $data['gender'] = $stmt->fetchAll();

        $stmt = $this->db->query("SELECT civil_status, COUNT(*) as count FROM residents WHERE is_verified = 'verified' GROUP BY civil_status");
        $data['civil_status'] = $stmt->fetchAll();

        return $data;
    }

    public function getResidentRecords()
    {
        $stmt = $this->db->query("SELECT * FROM residents WHERE is_verified = 'verified'");
        return $stmt->fetchAll();
    }

    public function getDocumentRequestStats()
    {
        $stmt = $this->db->query("SELECT document_type, COUNT(*) as count FROM document_requests GROUP BY document_type");
        return $stmt->fetchAll();
    }

    /**
     * Generate custom report based on date range and type
     */
    public function generateReport($startDate, $endDate, $reportType = 'all')
    {
        $reportData = [];

        try {
            // Get residents registered in date range (NOW WITH AGE DATA)
            if ($reportType === 'residents' || $reportType === 'all') {
                $sql = "SELECT 'resident' as type, r.*, u.username,
                    r.age, r.age_category
                    FROM residents r 
                    JOIN users u ON r.user_id = u.id 
                    WHERE r.created_at BETWEEN :start_date AND :end_date 
                    AND r.is_verified = 'verified'
                    ORDER BY r.created_at DESC";

                $stmt = $this->db->prepare($sql);
                $stmt->execute([
                    ':start_date' => $startDate . ' 00:00:00',
                    ':end_date' => $endDate . ' 23:59:59'
                ]);
                $reportData = array_merge($reportData, $stmt->fetchAll(PDO::FETCH_ASSOC));
            }

            // Get document requests in date range
            if ($reportType === 'documents' || $reportType === 'all') {
                $sql = "SELECT 'document' as type, dr.*, 
                    CONCAT(r.first_name, ' ', r.last_name) as resident_name
                    FROM document_requests dr
                    JOIN residents r ON dr.resident_id = r.id
                    WHERE dr.request_date BETWEEN :start_date AND :end_date
                    ORDER BY dr.request_date DESC";

                $stmt = $this->db->prepare($sql);
                $stmt->execute([
                    ':start_date' => $startDate,
                    ':end_date' => $endDate
                ]);
                $reportData = array_merge($reportData, $stmt->fetchAll(PDO::FETCH_ASSOC));
            }
            // Get blotter records in date range (by filed date, not incident date)
            if ($reportType === 'blotter' || $reportType === 'all') {
                $sql = "SELECT 'blotter' as type, 
                    br.id,
                    br.complainant_id,
                    br.respondent_name,
                    br.incident_type,
                    br.incident_date,
                    br.incident_time,
                    br.incident_location,
                    br.description,
                    br.status,
                    br.remarks,
                    br.created_at,
                    CONCAT(comp.first_name, ' ', comp.last_name) as complainant_name
                    FROM blotter_records br
                    LEFT JOIN residents comp ON br.complainant_id = comp.id
                    WHERE br.created_at BETWEEN :start_date AND :end_date
                    ORDER BY br.created_at DESC";

                $stmt = $this->db->prepare($sql);
                $stmt->execute([
                    ':start_date' => $startDate . ' 00:00:00',
                    ':end_date' => $endDate . ' 23:59:59'
                ]);

                $blotterRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $reportData = array_merge($reportData, $blotterRecords);
            }

            return $reportData;
        } catch (PDOException $e) {
            error_log("Error generating report: " . $e->getMessage());
            return [];
        }
    }
    /**
     * Get age category statistics for verified residents
     */
    public function getAgeCategoryStats()
    {
        try {
            $stmt = $this->db->query("
            SELECT 
                age_category,
                COUNT(*) as count
            FROM residents 
            WHERE is_verified = 'verified' 
                AND age_category IS NOT NULL
            GROUP BY age_category
            ORDER BY FIELD(age_category, 'Minor', 'Adult', 'Senior')
        ");

            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $stats = [
                'Minor' => 0,
                'Adult' => 0,
                'Senior' => 0
            ];

            foreach ($results as $row) {
                $stats[$row['age_category']] = (int)$row['count'];
            }

            return $stats;
        } catch (PDOException $e) {
            error_log("Error getting age category stats: " . $e->getMessage());
            return [
                'Minor' => 0,
                'Adult' => 0,
                'Senior' => 0
            ];
        }
    }
    /**
     * Get resident records with age and category information
     */
    public function getResidentRecordsWithAge()
    {
        try {
            $stmt = $this->db->query("
            SELECT 
                id,
                first_name,
                last_name,
                date_of_birth,
                age,
                age_category,
                gender,
                civil_status,
                address,
                created_at
            FROM residents
            WHERE is_verified = 'verified'
            ORDER BY last_name, first_name
        ");

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting residents with age: " . $e->getMessage());
            return [];
        }
    }
    /**
     * Enhanced dashboard data with age categories
     */
    public function getDashboardDataWithAge()
    {
        // Get existing dashboard data
        $data = $this->getDashboardData();

        // Add age category statistics
        $data['age_categories'] = $this->getAgeCategoryStats();
        $data['total_minors'] = $data['age_categories']['Minor'];
        $data['total_adults'] = $data['age_categories']['Adult'];
        $data['total_seniors'] = $data['age_categories']['Senior'];

        return $data;
    }
}

// Staff Class
class Staff extends User
{
    public function __construct($id = null)
    {
        parent::__construct($id);
    }

    public function getDashboardData()
    {
        $data = [];
        $data['all_requests'] = $this->getAllDocumentRequests();
        return $data;
    }

    public function getAllDocumentRequests()
    {
        $stmt = $this->db->query("SELECT dr.*, CONCAT(r.first_name, ' ', r.last_name) as resident_name FROM document_requests dr JOIN residents r ON dr.resident_id = r.id ORDER BY dr.request_date DESC");
        return $stmt->fetchAll();
    }

    public function getRequestStatus($requestId)
    {
        $stmt = $this->db->prepare("SELECT * FROM document_requests WHERE id = ?");
        $stmt->execute([$requestId]);
        return $stmt->fetch();
    }
    /**
     * Get all complaints for viewing
     */
    public function getAllComplaints($filter = 'all')
    {
        $query = "SELECT 
            br.*,
            CONCAT(r.first_name, ' ', r.last_name) as complainant_name
          FROM blotter_records br
          JOIN residents r ON br.complainant_id = r.id";

        if ($filter !== 'all') {
            $query .= " WHERE br.status = :status";
        }

        $query .= " ORDER BY br.created_at DESC";

        $stmt = $this->db->prepare($query);

        if ($filter !== 'all') {
            $stmt->bindParam(':status', $filter);
        }

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /*** Get complaint by ID for viewing details*/
    public function getComplaintById($complaint_id)
    {
        $stmt = $this->db->prepare("
        SELECT br.*, 
               CONCAT(comp.first_name, ' ', comp.last_name) as complainant_name,
               br.respondent_name,
               CONCAT(rec.username) as processed_by_name
        FROM blotter_records br
        LEFT JOIN residents comp ON br.complainant_id = comp.id
        LEFT JOIN users rec ON br.recorded_by = rec.id
        WHERE br.id = ?
    ");
        $stmt->execute([$complaint_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$result) {
            return false;
        }

        return $result;
    }
    public function getAllDocumentPrices()
    {
        $stmt = $this->db->prepare("
        SELECT document_type, price, updated_at 
        FROM document_prices 
        ORDER BY document_type ASC
    ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// Resident Class
class Resident extends User
{
    private $residentId;

    public function __construct($id = null)
    {
        parent::__construct($id);
        if ($id) {
            $this->loadResidentId();
        }
    }

    private function loadResidentId()
    {
        $stmt = $this->db->prepare("SELECT id FROM residents WHERE user_id = ?");
        $stmt->execute([$this->id]);
        $result = $stmt->fetch();
        if ($result) {
            $this->residentId = $result['id'];
        }
    }

    public function getDashboardData()
    {
        $data = [];
        $data['profile'] = $this->getProfile();
        $data['requests'] = $this->getMyRequests();
        $data['complaints'] = $this->getComplaints();
        return $data;
    }

    public function getProfile()
    {
        $stmt = $this->db->prepare("SELECT * FROM residents WHERE user_id = ?");
        $stmt->execute([$this->id]);
        return $stmt->fetch();
    }

    public function registerProfile($data)
    {
        $existing = $this->getProfile();
        if ($existing) {
            return false; // Prevent duplicate profiles
        }
        $stmt = $this->db->prepare("INSERT INTO residents 
        (user_id, first_name, middle_name, last_name, suffix, date_of_birth, gender, civil_status, contact_number, address) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        $result = $stmt->execute([
            $this->id,
            $data['first_name'],
            $data['middle_name'],
            $data['last_name'],
            $data['suffix'],
            $data['date_of_birth'],
            $data['gender'],
            $data['civil_status'],
            $data['contact_number'],
            $data['address']
        ]);

        if ($result) {
            $this->residentId = $this->db->lastInsertId();
            logActivity($this->id, 'Register Profile', 'Resident profile created');
        }
        return $result;
    }

    public function requestDocument($documentType, $purpose, $paymentMethod = 'Cash')
    {
        $profile = $this->getProfile();
        if (!$profile || $profile['is_verified'] !== 'verified') {
            return false; // Only verified residents can request
        }
        if (!$this->residentId) {
            return false;
        }

        // Get document price
        $priceStmt = $this->db->prepare("SELECT price FROM document_prices WHERE document_type = ?");
        $priceStmt->execute([$documentType]);
        $priceData = $priceStmt->fetch(PDO::FETCH_ASSOC);
        $price = $priceData['price'] ?? 0;

        $stmt = $this->db->prepare("
        INSERT INTO document_requests 
        (resident_id, document_type, purpose, payment_amount, payment_method, payment_status) 
        VALUES (?, ?, ?, ?, ?, 'unpaid')
    ");
        $result = $stmt->execute([$this->residentId, $documentType, $purpose, $price, $paymentMethod]);

        if ($result) {
            logActivity($this->id, 'Request Document', "Type: $documentType | Payment: $paymentMethod");
        }
        return $result;
    }

    public function getMyRequests()
    {
        if (!$this->residentId) {
            return [];
        }

        $stmt = $this->db->prepare("SELECT * FROM document_requests WHERE resident_id = ? ORDER BY request_date DESC");
        $stmt->execute([$this->residentId]);
        return $stmt->fetchAll();
    }

    /**
     * File a complaint/blotter report
     */
    public function fileComplaint($complaintData)
    {
        try {
            $profile = $this->getProfile();
            if (!$profile || $profile['is_verified'] !== 'verified') {
                return false;
            }

            $sql = "INSERT INTO blotter_records 
                    (complainant_id, incident_type, respondent_name, incident_date, 
                     incident_time, incident_location, description, status, recorded_by, created_at) 
                    VALUES 
                    (:complainant_id, :incident_type, :respondent_name, :incident_date, 
                     :incident_time, :incident_location, :description, 'pending', :recorded_by, NOW())";

            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute([
                ':complainant_id' => $profile['id'],
                ':incident_type' => $complaintData['incident_type'],
                ':respondent_name' => $complaintData['respondent_name'],
                ':incident_date' => $complaintData['incident_date'],
                ':incident_time' => $complaintData['incident_time'],
                ':incident_location' => $complaintData['incident_location'],
                ':description' => $complaintData['description'],
                ':recorded_by' => $this->id
            ]);

            if ($result) {
                logActivity($this->id, 'File Complaint', "Type: {$complaintData['incident_type']}");
            }

            return $result;
        } catch (PDOException $e) {
            error_log("Error filing complaint: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get all complaints filed by this resident
     */
    public function getComplaints()
    {
        try {
            $profile = $this->getProfile();
            if (!$profile) {
                return [];
            }

            $sql = "SELECT * FROM blotter_records 
                    WHERE complainant_id = :complainant_id 
                    ORDER BY created_at DESC";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([':complainant_id' => $profile['id']]);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching complaints: " . $e->getMessage());
            return [];
        }
    }
}
