<?php
require_once 'auth_check.php';
require_once '../config/db.php';
require_once '../includes/complaint_helpers.php';

$statuses = getComplaintStatuses();
$categories = getComplaintCategories();

$search = trim(readInputText($_GET, 'search'));
$statusFilter = readInputText($_GET, 'status');
$categoryFilter = readInputText($_GET, 'category');

if (!isset($statuses[$statusFilter])) {
    $statusFilter = '';
}

if (!isset($categories[$categoryFilter])) {
    $categoryFilter = '';
}

$filterQuery = http_build_query(array_filter([
    'search' => $search,
    'status' => $statusFilter,
    'category' => $categoryFilter,
], 'strlen'));
$pageLink = 'complaints.php' . ($filterQuery !== '' ? '?' . $filterQuery : '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $complaintId = readInputText($_POST, 'complaint_id');
    $newStatus = readInputText($_POST, 'status');
    $reply = trim(readInputText($_POST, 'admin_reply'));

    if (!ctype_digit($complaintId) || !isset($statuses[$newStatus])) {
        $_SESSION['message'] = 'Invalid complaint or status.';
        $_SESSION['message_type'] = 'danger';
    } elseif (mb_strlen($reply) > 2000) {
        $_SESSION['message'] = 'The reply must be 2000 characters or less.';
        $_SESSION['message_type'] = 'danger';
    } elseif ($newStatus === 'Resolved' && $reply === '') {
        $_SESSION['message'] = 'Please write a reply to the customer before marking ' . formatTicketNumber($complaintId) . ' as Resolved.';
        $_SESSION['message_type'] = 'warning';
    } else {
        $stmt = $pdo->prepare('UPDATE complaints SET status = ?, admin_reply = ? WHERE id = ?');
        $stmt->execute([$newStatus, $reply !== '' ? $reply : null, (int) $complaintId]);

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM complaints WHERE id = ?');
        $stmt->execute([(int) $complaintId]);

        if ((int) $stmt->fetchColumn() > 0) {
            $_SESSION['message'] = 'Complaint ' . formatTicketNumber($complaintId) . ' updated to ' . $newStatus . '.';
            $_SESSION['message_type'] = 'success';
        } else {
            $_SESSION['message'] = 'Complaint not found.';
            $_SESSION['message_type'] = 'danger';
        }
    }

    header('Location: ' . $pageLink);
    exit;
}

$sql = 'SELECT complaints.*, users.name AS account_name
        FROM complaints
        LEFT JOIN users ON users.id = complaints.user_id
        WHERE 1 = 1';
$params = [];

if ($search !== '') {
    $ticketId = preg_replace('/^HL-T0*/i', '', $search);
    $sql .= ' AND (complaints.name LIKE ? OR complaints.email LIKE ? OR complaints.phone LIKE ? OR complaints.subject LIKE ? OR complaints.order_code = ? OR complaints.id = ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
    $params[] = ltrim($search, '#');
    $params[] = ctype_digit($ticketId) ? (int) $ticketId : 0;
}

if ($statusFilter !== '') {
    $sql .= ' AND complaints.status = ?';
    $params[] = $statusFilter;
}

if ($categoryFilter !== '') {
    $sql .= ' AND complaints.category = ?';
    $params[] = $categoryFilter;
}

$sql .= " ORDER BY FIELD(complaints.status, 'Open', 'In Progress', 'Resolved'), complaints.created_at DESC, complaints.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$complaints = $stmt->fetchAll();

$counts = array_fill_keys(array_keys($statuses), 0);
foreach ($pdo->query('SELECT status, COUNT(*) AS total FROM complaints GROUP BY status')->fetchAll() as $row) {
    if (isset($counts[$row['status']])) {
        $counts[$row['status']] = (int) $row['total'];
    }
}
$totalComplaints = array_sum($counts);

$statCards = [
    ['Total Complaints', $totalComplaints, 'bi-headset', 'bg-primary-subtle text-primary-emphasis'],
    ['Open', $counts['Open'], 'bi-envelope-open', 'bg-warning-subtle text-warning-emphasis'],
    ['In Progress', $counts['In Progress'], 'bi-arrow-repeat', 'bg-info-subtle text-info-emphasis'],
    ['Resolved', $counts['Resolved'], 'bi-check2-circle', 'bg-success-subtle text-success-emphasis'],
];

$pageTitle = 'Complaints';
require_once 'includes/header.php';
?>

<div class="row g-3 mb-4">
    <?php foreach ($statCards as $card): ?>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon <?= e($card[3]) ?>"><i class="bi <?= e($card[2]) ?>"></i></div>
                    <div>
                        <div class="small text-body-secondary"><?= e($card[0]) ?></div>
                        <div class="h4 fw-bold mb-0"><?= (int) $card[1] ?></div>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label for="search" class="form-label small text-body-secondary">Search</label>
                <input type="text" class="form-control" id="search" name="search" placeholder="Name, email, phone, subject, ticket or order number" value="<?= e($search) ?>">
            </div>
            <div class="col-sm-6 col-md-2">
                <label for="status" class="form-label small text-body-secondary">Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="">All statuses</option>
                    <?php foreach ($statuses as $status => $color): ?>
                        <option value="<?= e($status) ?>" <?= $statusFilter === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-6 col-md-3">
                <label for="category" class="form-label small text-body-secondary">Category</label>
                <select class="form-select" id="category" name="category">
                    <option value="">All categories</option>
                    <?php foreach ($categories as $category => $icon): ?>
                        <option value="<?= e($category) ?>" <?= $categoryFilter === $category ? 'selected' : '' ?>><?= e($category) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-search"></i> Filter</button>
                <a href="complaints.php" class="btn btn-outline-secondary" title="Reset filters"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <h2 class="h6 fw-semibold mb-3"><?= count($complaints) ?> complaint(s) found</h2>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="text-nowrap">Ticket</th>
                        <th>Customer</th>
                        <th>Category</th>
                        <th>Subject</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($complaints)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-body-secondary py-4">No complaints match these filters.</td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($complaints as $complaint): ?>
                        <tr>
                            <td class="fw-semibold font-monospace text-nowrap"><?= e(formatTicketNumber($complaint['id'])) ?></td>
                            <td>
                                <div class="text-nowrap"><?= e($complaint['name']) ?></div>
                                <div class="small text-body-secondary text-nowrap"><i class="bi bi-envelope"></i> <?= e($complaint['email']) ?></div>
                                <?php if (!empty($complaint['phone'])): ?>
                                    <div class="small text-body-secondary text-nowrap"><i class="bi bi-telephone"></i> <?= e($complaint['phone']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($complaint['user_id'])): ?>
                                    <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle">Member</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary-subtle text-secondary-emphasis border">Guest</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-nowrap"><i class="bi <?= e(getComplaintCategoryIcon($complaint['category'])) ?> text-primary"></i> <?= e($complaint['category']) ?></td>
                            <td class="complaint-subject">
                                <div class="fw-semibold"><?= e($complaint['subject']) ?></div>
                                <?php if (!empty($complaint['order_code'])): ?>
                                    <div class="small text-body-secondary">Order #<?= e($complaint['order_code']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge text-bg-<?= e(getComplaintStatusColor($complaint['status'])) ?>"><?= e($complaint['status']) ?></span></td>
                            <td class="text-nowrap">
                                <div><?= e(date('d M Y', strtotime($complaint['created_at']))) ?></div>
                                <div class="small text-body-secondary"><?= e(date('h:i A', strtotime($complaint['created_at']))) ?></div>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm <?= $complaint['status'] === 'Resolved' ? 'btn-outline-secondary' : 'btn-primary' ?> text-nowrap" data-bs-toggle="modal" data-bs-target="#complaintModal<?= (int) $complaint['id'] ?>">
                                    <i class="bi <?= $complaint['status'] === 'Resolved' ? 'bi-eye' : 'bi-reply' ?>"></i> <?= $complaint['status'] === 'Resolved' ? 'View' : 'Respond' ?>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php foreach ($complaints as $complaint): ?>
    <div class="modal fade" id="complaintModal<?= (int) $complaint['id'] ?>" tabindex="-1" aria-labelledby="complaintModalLabel<?= (int) $complaint['id'] ?>" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <form method="post" action="<?= e($pageLink) ?>">
                    <div class="modal-header">
                        <h3 class="modal-title h5" id="complaintModalLabel<?= (int) $complaint['id'] ?>">
                            <?= e(formatTicketNumber($complaint['id'])) ?>
                            <span class="badge text-bg-<?= e(getComplaintStatusColor($complaint['status'])) ?> ms-1 fs-6 align-middle"><?= e($complaint['status']) ?></span>
                        </h3>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <div class="border rounded-3 p-3 h-100">
                                    <h4 class="h6 fw-semibold mb-2"><i class="bi bi-person text-primary"></i> Customer</h4>
                                    <div class="fw-semibold"><?= e($complaint['name']) ?></div>
                                    <div class="small"><i class="bi bi-envelope"></i> <a href="mailto:<?= e($complaint['email']) ?>"><?= e($complaint['email']) ?></a></div>
                                    <div class="small"><i class="bi bi-telephone"></i> <?= !empty($complaint['phone']) ? e($complaint['phone']) : 'Not provided' ?></div>
                                    <div class="small text-body-secondary mt-1"><?= !empty($complaint['account_name']) ? 'Registered customer: ' . e($complaint['account_name']) : 'Submitted as a guest' ?></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="border rounded-3 p-3 h-100">
                                    <h4 class="h6 fw-semibold mb-2"><i class="bi bi-info-circle text-primary"></i> Details</h4>
                                    <div class="small d-flex justify-content-between gap-2"><span class="text-body-secondary">Category</span><span><?= e($complaint['category']) ?></span></div>
                                    <div class="small d-flex justify-content-between gap-2"><span class="text-body-secondary">Order</span><span><?= !empty($complaint['order_code']) ? '#' . e($complaint['order_code']) : 'Not linked' ?></span></div>
                                    <div class="small d-flex justify-content-between gap-2"><span class="text-body-secondary">Submitted</span><span><?= e(date('d M Y, h:i A', strtotime($complaint['created_at']))) ?></span></div>
                                    <?php if (!empty($complaint['updated_at'])): ?>
                                        <div class="small d-flex justify-content-between gap-2"><span class="text-body-secondary">Last update</span><span><?= e(date('d M Y, h:i A', strtotime($complaint['updated_at']))) ?></span></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <h4 class="h6 fw-semibold mb-2"><?= e($complaint['subject']) ?></h4>
                        <div class="complaint-message mb-4"><?= nl2br(e($complaint['message'])) ?></div>

                        <input type="hidden" name="complaint_id" value="<?= (int) $complaint['id'] ?>">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="status<?= (int) $complaint['id'] ?>" class="form-label fw-semibold">Status</label>
                                <select class="form-select" id="status<?= (int) $complaint['id'] ?>" name="status">
                                    <?php foreach ($statuses as $status => $color): ?>
                                        <option value="<?= e($status) ?>" <?= $complaint['status'] === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-8">
                                <label for="reply<?= (int) $complaint['id'] ?>" class="form-label fw-semibold">Reply to customer</label>
                                <textarea class="form-control" id="reply<?= (int) $complaint['id'] ?>" name="admin_reply" rows="4" maxlength="2000" placeholder="Hi <?= e(explode(' ', trim($complaint['name']))[0]) ?>, thank you for contacting Helia..."><?= e($complaint['admin_reply'] ?? '') ?></textarea>
                                <div class="form-text">The customer sees this reply on their Complaints &amp; Support page.</div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php require_once 'includes/footer.php'; ?>
