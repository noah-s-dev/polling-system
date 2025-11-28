<?php
require_once '../includes/bootstrap.php';

// Simple session check
if (!isset($_SESSION['admin_id'])) {
    redirect(url('admin/login.php'));
}

$admin = new Admin();
$poll = new Poll();
$vote = new Vote();

// Get current admin info
$currentAdmin = $admin->getCurrentAdmin();

// Get statistics with safety checks
$totalPolls = count($poll->getAllPolls() ?: []);
$activePolls = count($poll->getAllPolls(true) ?: []);
$votingActivity = $vote->getVotingActivity() ?: ['votes_today' => 0, 'votes_total' => 0];
$recentPolls = $poll->getRecentPolls(5) ?: [];
$recentVotes = $vote->getRecentVotes(10) ?: [];

includeAdminHeader('Dashboard');
?>

<div class="admin-container">
    <?php includeAdminNav(); ?>
    
    <div class="container-fluid py-4">
        <!-- Simple Dashboard Header -->
        <div class="dashboard-header">
            <div class="container-fluid">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="dashboard-title">
                            <i class="bi bi-speedometer2"></i> Admin Dashboard
                        </h1>
                        <p class="dashboard-subtitle">
                            Welcome back, <?php echo htmlspecialchars($_SESSION['admin_username'] ?? 'Admin'); ?>! 
                            Here's what's happening with your polls.
                        </p>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <div class="text-white-50">
                            <small>
                                <i class="bi bi-clock"></i> 
                                Session ID: <?php echo $_SESSION['admin_id'] ?? 'None'; ?>
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card primary position-relative">
                    <div class="stats-icon">
                        <i class="bi bi-list-ul"></i>
                    </div>
                    <h3 class="stats-number"><?php echo formatNumber($totalPolls); ?></h3>
                    <p class="stats-label">Total Polls</p>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card success position-relative">
                    <div class="stats-icon">
                        <i class="bi bi-play-circle"></i>
                    </div>
                    <h3 class="stats-number"><?php echo formatNumber($activePolls); ?></h3>
                    <p class="stats-label">Active Polls</p>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card warning position-relative">
                    <div class="stats-icon">
                        <i class="bi bi-calendar-day"></i>
                    </div>
                    <h3 class="stats-number"><?php echo formatNumber($votingActivity['votes_today']); ?></h3>
                    <p class="stats-label">Votes Today</p>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card info position-relative">
                    <div class="stats-icon">
                        <i class="bi bi-bar-chart"></i>
                    </div>
                    <h3 class="stats-number"><?php echo formatNumber($votingActivity['votes_total']); ?></h3>
                    <p class="stats-label">Total Votes</p>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-lightning"></i> Quick Actions
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 mb-2">
                                <a href="<?php echo url('admin/create-poll.php'); ?>" class="btn btn-primary w-100">
                                    <i class="bi bi-plus-circle"></i> Create New Poll
                                </a>
                            </div>
                            <div class="col-md-3 mb-2">
                                <a href="<?php echo url('admin/polls.php'); ?>" class="btn btn-outline-primary w-100">
                                    <i class="bi bi-list-ul"></i> Manage Polls
                                </a>
                            </div>
                            <div class="col-md-3 mb-2">
                                <a href="<?php echo url('public/'); ?>" target="_blank" class="btn btn-outline-secondary w-100">
                                    <i class="bi bi-eye"></i> View Public Site
                                </a>
                            </div>
                            <div class="col-md-3 mb-2">
                                <a href="<?php echo url('admin/logout.php'); ?>" class="btn btn-outline-danger w-100">
                                    <i class="bi bi-box-arrow-right"></i> Logout
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row">
            <!-- Recent Polls -->
            <div class="col-lg-8 mb-4">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="bi bi-clock-history"></i> Recent Polls
                        </h5>
                        <a href="<?php echo url('admin/polls.php'); ?>" class="btn btn-sm btn-outline-primary">
                            View All <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recentPolls)): ?>
                            <div class="text-center py-4">
                                <i class="bi bi-inbox display-4 text-muted"></i>
                                <p class="text-muted mt-2">No polls created yet.</p>
                                <a href="<?php echo url('admin/create-poll.php'); ?>" class="btn btn-primary">
                                    <i class="bi bi-plus-circle"></i> Create Your First Poll
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Poll Title</th>
                                            <th>Status</th>
                                            <th>Votes</th>
                                            <th>Created</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentPolls as $pollItem): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($pollItem['title']); ?></strong>
                                                    <?php if (!empty($pollItem['description'])): ?>
                                                        <br><small class="text-muted">
                                                            <?php echo htmlspecialchars(truncateText($pollItem['description'], 50)); ?>
                                                        </small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($pollItem['is_active']): ?>
                                                        <span class="badge bg-success">Active</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">Inactive</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <strong><?php echo formatNumber($pollItem['total_votes']); ?></strong>
                                                </td>
                                                <td>
                                                    <small><?php echo timeAgo($pollItem['created_at']); ?></small>
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <a href="<?php echo url('admin/edit-poll.php?id=' . $pollItem['id']); ?>" 
                                                           class="btn btn-outline-primary" 
                                                           title="Edit Poll">
                                                            <i class="bi bi-pencil"></i>
                                                        </a>
                                                        <a href="<?php echo url('admin/view-results.php?id=' . $pollItem['id']); ?>" 
                                                           class="btn btn-outline-info" 
                                                           title="View Results">
                                                            <i class="bi bi-bar-chart"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Recent Activity -->
            <div class="col-lg-4 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-activity"></i> Recent Activity
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recentVotes)): ?>
                            <div class="text-center py-4">
                                <i class="bi bi-graph-up display-4 text-muted"></i>
                                <p class="text-muted mt-2">No voting activity yet.</p>
                            </div>
                        <?php else: ?>
                            <div class="activity-list">
                                <?php foreach ($recentVotes as $voteItem): ?>
                                    <div class="activity-item d-flex align-items-start mb-3">
                                        <div class="activity-icon me-3">
                                            <i class="bi bi-check-circle-fill text-success"></i>
                                        </div>
                                        <div class="activity-content flex-grow-1">
                                            <div class="activity-title">
                                                <strong><?php echo htmlspecialchars($voteItem['option_text']); ?></strong>
                                            </div>
                                            <div class="activity-meta text-muted small">
                                                in "<?php echo htmlspecialchars(truncateText($voteItem['poll_title'], 30)); ?>"
                                            </div>
                                            <div class="activity-time text-muted small">
                                                <?php echo timeAgo($voteItem['voted_at']); ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Voting Statistics -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-pie-chart"></i> Voting Statistics
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-6 mb-3">
                                <div class="stat-item">
                                    <h4 class="text-primary mb-1"><?php echo formatNumber($votingActivity['votes_this_week']); ?></h4>
                                    <small class="text-muted">This Week</small>
                                </div>
                            </div>
                            <div class="col-6 mb-3">
                                <div class="stat-item">
                                    <h4 class="text-success mb-1"><?php echo formatNumber($votingActivity['votes_this_month']); ?></h4>
                                    <small class="text-muted">This Month</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.activity-item {
    padding-bottom: 1rem;
    border-bottom: 1px solid #f0f0f0;
}

.activity-item:last-child {
    border-bottom: none;
    padding-bottom: 0;
}

.activity-icon {
    width: 20px;
    text-align: center;
}

.stat-item {
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 0.5rem;
    margin-bottom: 0.5rem;
}

.table th {
    border-top: none;
    font-weight: 600;
    color: #495057;
    font-size: 0.875rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.btn-group-sm .btn {
    padding: 0.25rem 0.5rem;
}
</style>

<?php includeAdminFooter(); ?>

