<?php
require_once '../includes/bootstrap.php';

// Simple session check
if (!isset($_SESSION['admin_id'])) {
    redirect(url('admin/login.php'));
}

$poll = new Poll();
$admin = new Admin();

// Handle actions
if (isPost()) {
    $action = getPost('action');
    $pollId = getPost('poll_id');
    $csrfToken = getPost('csrf_token');
    
    // Verify CSRF token
    if (!$admin->verifyCSRFToken($csrfToken)) {
        setFlashMessage('Invalid security token.', 'error');
    } else {
        switch ($action) {
            case 'toggle_status':
                $result = $poll->togglePollStatus($pollId);
                setFlashMessage($result['message'], $result['success'] ? 'success' : 'error');
                break;
                
            case 'delete':
                $result = $poll->deletePoll($pollId);
                setFlashMessage($result['message'], $result['success'] ? 'success' : 'error');
                break;
        }
    }
    
    // Redirect to prevent form resubmission
                redirect(url('admin/polls.php'));
}

// Get search term
$searchTerm = getGet('search', '');
$currentPage = max(1, intval(getGet('page', 1)));
$itemsPerPage = 10;

// Get polls
if (!empty($searchTerm)) {
    $polls = $poll->searchPolls($searchTerm);
} else {
    $polls = $poll->getAllPolls();
}

// Calculate pagination
$totalPolls = count($polls);
$totalPages = ceil($totalPolls / $itemsPerPage);
$offset = ($currentPage - 1) * $itemsPerPage;
$pollsForPage = array_slice($polls, $offset, $itemsPerPage);

// Generate CSRF token
$csrfToken = $admin->generateCSRFToken();

includeAdminHeader('Manage Polls');
?>

<div class="admin-container">
    <?php includeAdminNav(); ?>
    
    <div class="container-fluid py-4">
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-1">
                    <i class="bi bi-list-ul"></i> Manage Polls
                </h1>
                <p class="text-muted mb-0">Create, edit, and manage your polling system</p>
            </div>
            <div>
                <a href="create-poll.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> Create New Poll
                </a>
            </div>
        </div>
        
        <!-- Flash Messages -->
        <?php displayFlashMessage(); ?>
        
        <!-- Search and Filters -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-6">
                        <label for="search" class="form-label">Search Polls</label>
                        <input type="text" 
                               class="form-control" 
                               id="search" 
                               name="search" 
                               value="<?php echo htmlspecialchars($searchTerm); ?>"
                               placeholder="Search by title or description...">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-outline-primary">
                            <i class="bi bi-search"></i> Search
                        </button>
                        <?php if (!empty($searchTerm)): ?>
                            <a href="polls.php" class="btn btn-outline-secondary ms-2">
                                <i class="bi bi-x"></i> Clear
                            </a>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-3 text-md-end">
                        <small class="text-muted">
                            Showing <?php echo count($pollsForPage); ?> of <?php echo $totalPolls; ?> polls
                        </small>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Polls List -->
        <?php if (empty($pollsForPage)): ?>
            <div class="card">
                <div class="card-body text-center py-5">
                    <?php if (!empty($searchTerm)): ?>
                        <i class="bi bi-search display-4 text-muted"></i>
                        <h4 class="mt-3">No polls found</h4>
                        <p class="text-muted">No polls match your search criteria.</p>
                        <a href="polls.php" class="btn btn-outline-primary">
                            <i class="bi bi-arrow-left"></i> View All Polls
                        </a>
                    <?php else: ?>
                        <i class="bi bi-inbox display-4 text-muted"></i>
                        <h4 class="mt-3">No polls created yet</h4>
                        <p class="text-muted">Get started by creating your first poll.</p>
                        <a href="create-poll.php" class="btn btn-primary">
                            <i class="bi bi-plus-circle"></i> Create Your First Poll
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($pollsForPage as $pollItem): ?>
                    <div class="col-lg-6 mb-4">
                        <div class="poll-card">
                            <div class="poll-header">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <h5 class="poll-title"><?php echo htmlspecialchars($pollItem['title']); ?></h5>
                                        <div class="poll-meta">
                                            Created <?php echo timeAgo($pollItem['created_at']); ?>
                                            <?php if ($pollItem['created_by_username']): ?>
                                                by <?php echo htmlspecialchars($pollItem['created_by_username']); ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="ms-3">
                                        <?php if ($pollItem['is_active']): ?>
                                            <span class="status-badge status-active">Active</span>
                                        <?php else: ?>
                                            <span class="status-badge status-inactive">Inactive</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="poll-body">
                                <?php if (!empty($pollItem['description'])): ?>
                                    <p class="poll-description"><?php echo htmlspecialchars($pollItem['description']); ?></p>
                                <?php endif; ?>
                                
                                <div class="poll-stats">
                                    <div class="d-flex justify-content-between text-muted small">
                                        <span>
                                            <i class="bi bi-bar-chart"></i> 
                                            <?php echo formatNumber($pollItem['total_votes']); ?> votes
                                        </span>
                                        <span>
                                            <i class="bi bi-clock"></i> 
                                            Updated <?php echo timeAgo($pollItem['updated_at']); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="poll-actions">
                                <a href="edit-poll.php?id=<?php echo $pollItem['id']; ?>" 
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil"></i> Edit
                                </a>
                                
                                <a href="view-results.php?id=<?php echo $pollItem['id']; ?>" 
                                   class="btn btn-sm btn-outline-info">
                                    <i class="bi bi-bar-chart"></i> Results
                                </a>
                                
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="poll_id" value="<?php echo $pollItem['id']; ?>">
                                    <button type="submit" 
                                            class="btn btn-sm <?php echo $pollItem['is_active'] ? 'btn-outline-warning' : 'btn-outline-success'; ?>"
                                            data-confirm="Are you sure you want to <?php echo $pollItem['is_active'] ? 'deactivate' : 'activate'; ?> this poll?">
                                        <i class="bi bi-<?php echo $pollItem['is_active'] ? 'pause' : 'play'; ?>"></i>
                                        <?php echo $pollItem['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                    </button>
                                </form>
                                
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="poll_id" value="<?php echo $pollItem['id']; ?>">
                                    <button type="submit" 
                                            class="btn btn-sm btn-outline-danger"
                                            data-confirm="Are you sure you want to delete this poll? This action cannot be undone.">
                                        <i class="bi bi-trash"></i> Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="d-flex justify-content-center mt-4">
                    <?php 
                    $queryParams = [];
                    if (!empty($searchTerm)) {
                        $queryParams['search'] = $searchTerm;
                    }
                    echo generatePagination($currentPage, $totalPages, '/admin/polls.php', $queryParams); 
                    ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<style>
.poll-card {
    height: 100%;
    display: flex;
    flex-direction: column;
}

.poll-body {
    flex-grow: 1;
}

.poll-actions {
    margin-top: auto;
}

.poll-actions .btn {
    margin-right: 0.25rem;
    margin-bottom: 0.25rem;
}

.status-badge {
    font-size: 0.75rem;
    padding: 0.25rem 0.5rem;
    border-radius: 1rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

@media (max-width: 768px) {
    .poll-actions {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .poll-actions .btn {
        width: 100%;
        margin-right: 0;
    }
    
    .poll-actions form {
        width: 100%;
    }
}
</style>

<?php includeAdminFooter(); ?>

