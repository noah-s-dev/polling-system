<?php
require_once '../includes/bootstrap.php';

// Simple session check
if (!isset($_SESSION['admin_id'])) {
    redirect(url('admin/login.php'));
}

$poll = new Poll();
$vote = new Vote();

$pollId = intval(getGet('id'));

// Get poll data and statistics
$pollData = $poll->getPollById($pollId);
if (!$pollData) {
    setFlashMessage('Poll not found.', 'error');
                redirect(url('admin/polls.php'));
}

$pollStats = $vote->getVoteStats($pollId);

includeAdminHeader('Poll Results - ' . $pollData['title']);
?>

<div class="admin-container">
    <?php includeAdminNav(); ?>
    
    <div class="container-fluid py-4">
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-1">
                    <i class="bi bi-bar-chart"></i> Poll Results
                </h1>
                <p class="text-muted mb-0"><?php echo htmlspecialchars($pollData['title']); ?></p>
            </div>
            <div>
                <a href="edit-poll.php?id=<?php echo $pollId; ?>" class="btn btn-outline-primary">
                    <i class="bi bi-pencil"></i> Edit Poll
                </a>
                <a href="polls.php" class="btn btn-outline-secondary ms-2">
                    <i class="bi bi-arrow-left"></i> Back to Polls
                </a>
            </div>
        </div>
        
        <div class="row">
            <div class="col-lg-8">
                <!-- Poll Information -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-info-circle"></i> Poll Information
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tr>
                                        <td><strong>Title:</strong></td>
                                        <td><?php echo htmlspecialchars($pollData['title']); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Status:</strong></td>
                                        <td>
                                            <?php if ($pollData['is_active']): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Multiple Votes:</strong></td>
                                        <td><?php echo $pollData['allow_multiple_votes'] ? 'Allowed' : 'Not Allowed'; ?></td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tr>
                                        <td><strong>Created:</strong></td>
                                        <td><?php echo formatDate($pollData['created_at']); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Last Updated:</strong></td>
                                        <td><?php echo formatDate($pollData['updated_at']); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Total Votes:</strong></td>
                                        <td><strong class="text-primary"><?php echo formatNumber($pollData['total_votes']); ?></strong></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                        
                        <?php if (!empty($pollData['description'])): ?>
                            <div class="mt-3">
                                <strong>Description:</strong>
                                <p class="mt-2"><?php echo htmlspecialchars($pollData['description']); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Results Chart -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="bi bi-graph-up"></i> Voting Results
                        </h5>
                        <a href="<?php echo url('public/results.php?id=' . $pollId); ?>" 
                           target="_blank" 
                           class="btn btn-sm btn-outline-info">
                            <i class="bi bi-eye"></i> Public View
                        </a>
                    </div>
                    <div class="card-body">
                        <?php if ($pollData['total_votes'] == 0): ?>
                            <div class="text-center py-5">
                                <i class="bi bi-inbox display-4 text-muted"></i>
                                <h4 class="mt-3 text-muted">No Votes Yet</h4>
                                <p class="text-muted">This poll hasn't received any votes yet.</p>
                            </div>
                        <?php else: ?>
                            <div class="results-table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th width="5%">#</th>
                                            <th width="45%">Option</th>
                                            <th width="15%">Votes</th>
                                            <th width="15%">Percentage</th>
                                            <th width="20%">Progress</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pollStats['options'] as $index => $option): ?>
                                            <tr>
                                                <td>
                                                    <span class="option-number"><?php echo $index + 1; ?></span>
                                                </td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($option['text']); ?></strong>
                                                </td>
                                                <td>
                                                    <span class="badge bg-primary"><?php echo formatNumber($option['votes']); ?></span>
                                                </td>
                                                <td>
                                                    <strong class="text-success"><?php echo $option['percentage']; ?>%</strong>
                                                </td>
                                                <td>
                                                    <div class="progress" style="height: 1.5rem;">
                                                        <div class="progress-bar bg-gradient" 
                                                             role="progressbar" 
                                                             style="width: <?php echo $option['percentage']; ?>%"
                                                             data-percentage="<?php echo $option['percentage']; ?>">
                                                        </div>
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
            
            <div class="col-lg-4">
                <!-- Quick Stats -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h6 class="mb-0">
                            <i class="bi bi-speedometer2"></i> Quick Stats
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-6 mb-3">
                                <div class="stat-box">
                                    <h3 class="text-primary"><?php echo formatNumber($pollData['total_votes']); ?></h3>
                                    <small class="text-muted">Total Votes</small>
                                </div>
                            </div>
                            <div class="col-6 mb-3">
                                <div class="stat-box">
                                    <h3 class="text-info"><?php echo count($pollData['options']); ?></h3>
                                    <small class="text-muted">Options</small>
                                </div>
                            </div>
                        </div>
                        
                        <?php if ($pollData['total_votes'] > 0): ?>
                            <?php 
                            $topOption = $pollStats['options'][0];
                            foreach ($pollStats['options'] as $option) {
                                if ($option['votes'] > $topOption['votes']) {
                                    $topOption = $option;
                                }
                            }
                            ?>
                            <div class="alert alert-success" role="alert">
                                <strong>Leading Option:</strong><br>
                                <?php echo htmlspecialchars($topOption['text']); ?><br>
                                <small><?php echo $topOption['votes']; ?> votes (<?php echo $topOption['percentage']; ?>%)</small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Poll Actions -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h6 class="mb-0">
                            <i class="bi bi-gear"></i> Poll Actions
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="edit-poll.php?id=<?php echo $pollId; ?>" class="btn btn-primary">
                                <i class="bi bi-pencil"></i> Edit Poll
                            </a>
                            
                            <a href="<?php echo url('public/vote.php?id=' . $pollId); ?>" 
                               target="_blank" 
                               class="btn btn-outline-success">
                                <i class="bi bi-hand-thumbs-up"></i> Vote Page
                            </a>
                            
                            <a href="<?php echo url('public/results.php?id=' . $pollId); ?>" 
                               target="_blank" 
                               class="btn btn-outline-info">
                                <i class="bi bi-bar-chart"></i> Public Results
                            </a>
                            
                            <form method="POST" action="polls.php" class="d-inline">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($admin->generateCSRFToken()); ?>">
                                <input type="hidden" name="action" value="toggle_status">
                                <input type="hidden" name="poll_id" value="<?php echo $pollId; ?>">
                                <button type="submit" 
                                        class="btn btn-outline-warning w-100"
                                        data-confirm="Are you sure you want to <?php echo $pollData['is_active'] ? 'deactivate' : 'activate'; ?> this poll?">
                                    <i class="bi bi-<?php echo $pollData['is_active'] ? 'pause' : 'play'; ?>"></i>
                                    <?php echo $pollData['is_active'] ? 'Deactivate' : 'Activate'; ?> Poll
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Export Options -->
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">
                            <i class="bi bi-download"></i> Export Results
                        </h6>
                    </div>
                    <div class="card-body">
                        <p class="text-muted small">Export poll results in different formats.</p>
                        <div class="d-grid gap-2">
                            <button class="btn btn-outline-secondary" onclick="printResults()">
                                <i class="bi bi-printer"></i> Print Results
                            </button>
                            <button class="btn btn-outline-secondary" onclick="exportToCSV()">
                                <i class="bi bi-file-earmark-spreadsheet"></i> Export CSV
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.option-number {
    background: var(--primary-color);
    color: white;
    width: 1.5rem;
    height: 1.5rem;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 0.875rem;
}

.stat-box {
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 0.5rem;
    margin-bottom: 0.5rem;
}

.stat-box h3 {
    margin: 0;
    font-weight: 700;
}

.progress {
    background-color: #e9ecef;
}

.progress-bar.bg-gradient {
    background: linear-gradient(135deg, var(--primary-color), #0056b3) !important;
}

.results-table-responsive {
    overflow-x: auto;
}

@media (max-width: 768px) {
    .results-table-responsive {
        font-size: 0.875rem;
    }
    
    .progress {
        height: 1rem !important;
    }
}
</style>

<script>
// Print results function
function printResults() {
    window.print();
}

// Export to CSV function
function exportToCSV() {
    const pollTitle = <?php echo json_encode($pollData['title']); ?>;
    const pollData = <?php echo json_encode($pollStats['options']); ?>;
    
    let csvContent = "Option,Votes,Percentage\n";
    
    pollData.forEach(option => {
        csvContent += `"${option.text}",${option.votes},${option.percentage}%\n`;
    });
    
    const blob = new Blob([csvContent], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `poll-results-${pollTitle.replace(/[^a-z0-9]/gi, '-').toLowerCase()}.csv`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    window.URL.revokeObjectURL(url);
}

// Animate progress bars on page load
document.addEventListener('DOMContentLoaded', function() {
    const progressBars = document.querySelectorAll('.progress-bar[data-percentage]');
    
    progressBars.forEach((bar, index) => {
        const percentage = bar.getAttribute('data-percentage');
        bar.style.width = '0%';
        
        setTimeout(() => {
            bar.style.transition = 'width 1s ease-in-out';
            bar.style.width = percentage + '%';
        }, index * 200);
    });
});
</script>

<?php includeAdminFooter(); ?>

