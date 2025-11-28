<?php
require_once '../includes/bootstrap.php';

$poll = new Poll();
$vote = new Vote();

$pollId = intval(getGet('id'));

// Get poll data and statistics
$pollData = $poll->getPollById($pollId);
if (!$pollData) {
    setFlashMessage('Poll not found.', 'error');
    redirect('/');
}

$pollStats = $vote->getVoteStats($pollId);
$hasVoted = $vote->hasVoted($pollId);
$userCanVote = !$hasVoted || $pollData['allow_multiple_votes'];

includeHeader('Results - ' . $pollData['title']);
?>

<!-- Navigation -->
<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
    <div class="container">
        <a class="navbar-brand" href="<?php echo url('public/'); ?>">
            <i class="bi bi-bar-chart-fill text-primary"></i>
            <strong><?php echo APP_NAME; ?></strong>
        </a>
        
        <div class="navbar-nav ms-auto">
            <?php if ($userCanVote && $pollData['is_active']): ?>
                <a class="nav-link" href="<?php echo url('public/vote.php?id=' . $pollId); ?>">
                    <i class="bi bi-hand-thumbs-up"></i> Vote
                </a>
            <?php endif; ?>
            <a class="nav-link" href="<?php echo url('public/'); ?>">
                <i class="bi bi-arrow-left"></i> Back to Polls
            </a>
        </div>
    </div>
</nav>

<div class="container py-5">
    <!-- Flash Messages -->
    <?php displayFlashMessage(); ?>
    
    <div class="row">
        <div class="col-lg-8">
            <!-- Poll Header -->
            <div class="results-header-card mb-4">
                <div class="card-body">
                    <div class="d-flex align-items-start">
                        <div class="results-icon me-3">
                            <i class="bi bi-bar-chart-fill"></i>
                        </div>
                        <div class="flex-grow-1">
                            <h1 class="results-title"><?php echo htmlspecialchars($pollData['title']); ?></h1>
                            <?php if (!empty($pollData['description'])): ?>
                                <p class="results-description"><?php echo htmlspecialchars($pollData['description']); ?></p>
                            <?php endif; ?>
                            <div class="results-meta">
                                <span class="badge bg-light text-dark me-2">
                                    <i class="bi bi-people"></i> <?php echo formatNumber($pollData['total_votes']); ?> total votes
                                </span>
                                <span class="badge bg-light text-dark me-2">
                                    <i class="bi bi-list-ol"></i> <?php echo count($pollData['options']); ?> options
                                </span>
                                <span class="text-white-50">
                                    <i class="bi bi-clock"></i> Created <?php echo timeAgo($pollData['created_at']); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Results Chart -->
            <div class="card results-card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-graph-up"></i> Poll Results
                    </h5>
                </div>
                <div class="card-body">
                    <?php if ($pollData['total_votes'] == 0): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-inbox display-4 text-muted"></i>
                            <h4 class="mt-3 text-muted">No Votes Yet</h4>
                            <p class="text-muted">Be the first to vote in this poll!</p>
                            <?php if ($userCanVote && $pollData['is_active']): ?>
                                <a href="vote.php?id=<?php echo $pollId; ?>" class="btn btn-primary">
                                    <i class="bi bi-hand-thumbs-up"></i> Cast Your Vote
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="results-chart">
                            <?php foreach ($pollStats['options'] as $index => $option): ?>
                                <div class="result-item mb-4">
                                    <div class="result-header d-flex justify-content-between align-items-center mb-2">
                                        <div class="result-label">
                                            <span class="option-letter"><?php echo chr(65 + $index); ?></span>
                                            <span class="option-text"><?php echo htmlspecialchars($option['text']); ?></span>
                                        </div>
                                        <div class="result-stats">
                                            <span class="vote-count"><?php echo formatNumber($option['votes']); ?> votes</span>
                                            <span class="percentage"><?php echo $option['percentage']; ?>%</span>
                                        </div>
                                    </div>
                                    <div class="progress result-progress">
                                        <div class="progress-bar" 
                                             role="progressbar" 
                                             style="width: <?php echo $option['percentage']; ?>%"
                                             data-percentage="<?php echo $option['percentage']; ?>">
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <!-- Vote Status -->
            <?php if ($hasVoted): ?>
                <div class="card vote-status-card mb-4">
                    <div class="card-body text-center">
                        <i class="bi bi-check-circle-fill text-success display-4"></i>
                        <h5 class="mt-3 text-success">You Voted!</h5>
                        <p class="text-muted">Thank you for participating in this poll.</p>
                        <?php if ($pollData['allow_multiple_votes'] && $pollData['is_active']): ?>
                            <a href="vote.php?id=<?php echo $pollId; ?>" class="btn btn-outline-primary btn-sm">
                                <i class="bi bi-arrow-repeat"></i> Vote Again
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php elseif ($pollData['is_active']): ?>
                <div class="card vote-cta-card mb-4">
                    <div class="card-body text-center">
                        <i class="bi bi-hand-thumbs-up display-4 text-primary"></i>
                        <h5 class="mt-3">Haven't Voted Yet?</h5>
                        <p class="text-muted">Make your voice heard by participating in this poll.</p>
                        <a href="vote.php?id=<?php echo $pollId; ?>" class="btn btn-primary">
                            <i class="bi bi-send"></i> Cast Your Vote
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="card mb-4">
                    <div class="card-body text-center">
                        <i class="bi bi-pause-circle display-4 text-warning"></i>
                        <h5 class="mt-3 text-warning">Poll Closed</h5>
                        <p class="text-muted">This poll is no longer accepting votes.</p>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Poll Statistics -->
            <div class="card stats-card mb-4">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="bi bi-pie-chart"></i> Statistics
                    </h6>
                </div>
                <div class="card-body">
                    <div class="stat-row">
                        <span class="stat-label">Total Votes</span>
                        <span class="stat-value"><?php echo formatNumber($pollData['total_votes']); ?></span>
                    </div>
                    <div class="stat-row">
                        <span class="stat-label">Options</span>
                        <span class="stat-value"><?php echo count($pollData['options']); ?></span>
                    </div>
                    <div class="stat-row">
                        <span class="stat-label">Status</span>
                        <span class="stat-value">
                            <?php if ($pollData['is_active']): ?>
                                <span class="badge bg-success">Active</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Inactive</span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="stat-row">
                        <span class="stat-label">Multiple Votes</span>
                        <span class="stat-value">
                            <?php echo $pollData['allow_multiple_votes'] ? 'Allowed' : 'Not Allowed'; ?>
                        </span>
                    </div>
                    <div class="stat-row">
                        <span class="stat-label">Created</span>
                        <span class="stat-value"><?php echo formatDate($pollData['created_at'], 'M j, Y'); ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Share Poll -->
            <div class="card share-card">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="bi bi-share"></i> Share This Poll
                    </h6>
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-3">Share this poll with others to get more votes.</p>
                    <div class="input-group">
                        <input type="text" 
                               class="form-control" 
                               id="poll-url" 
                               value="<?php echo getCurrentUrl(); ?>" 
                               readonly>
                        <button class="btn btn-outline-secondary" 
                                type="button" 
                                onclick="copyToClipboard(document.getElementById('poll-url').value)">
                            <i class="bi bi-clipboard"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Results Header */
.results-header-card {
    background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
    color: white;
    border: none;
    border-radius: 1rem;
    box-shadow: 0 1rem 3rem rgba(23, 162, 184, 0.3);
}

.results-icon {
    font-size: 3rem;
    opacity: 0.8;
}

.results-title {
    font-size: 2rem;
    font-weight: 700;
    margin-bottom: 1rem;
    color: white;
}

.results-description {
    font-size: 1.125rem;
    opacity: 0.9;
    margin-bottom: 1rem;
}

.results-meta .badge {
    background: rgba(255, 255, 255, 0.2) !important;
    color: white !important;
    border: 1px solid rgba(255, 255, 255, 0.3);
}

/* Results Chart */
.results-card {
    border: none;
    border-radius: 1rem;
    box-shadow: 0 0.5rem 2rem rgba(0, 0, 0, 0.1);
}

.results-card .card-header {
    background: linear-gradient(135deg, #f8f9fa, #e9ecef);
    border-bottom: 1px solid #dee2e6;
    border-radius: 1rem 1rem 0 0;
}

.result-item {
    animation: fadeInUp 0.6s ease-out;
    animation-fill-mode: both;
}

.result-item:nth-child(1) { animation-delay: 0.1s; }
.result-item:nth-child(2) { animation-delay: 0.2s; }
.result-item:nth-child(3) { animation-delay: 0.3s; }
.result-item:nth-child(4) { animation-delay: 0.4s; }
.result-item:nth-child(5) { animation-delay: 0.5s; }

.result-header {
    margin-bottom: 0.5rem;
}

.option-letter {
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
    margin-right: 0.5rem;
}

.option-text {
    font-weight: 500;
    font-size: 1.125rem;
}

.result-stats {
    text-align: right;
}

.vote-count {
    color: #6c757d;
    font-size: 0.875rem;
    margin-right: 0.5rem;
}

.percentage {
    font-weight: 700;
    font-size: 1.125rem;
    color: var(--primary-color);
}

.result-progress {
    height: 1.5rem;
    background-color: #f8f9fa;
    border-radius: 0.75rem;
    overflow: hidden;
}

.result-progress .progress-bar {
    background: linear-gradient(135deg, var(--primary-color), #0056b3);
    border-radius: 0.75rem;
    transition: width 2s ease-in-out;
    position: relative;
    overflow: hidden;
}

.result-progress .progress-bar::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(45deg, 
        rgba(255,255,255,0.1) 25%, 
        transparent 25%, 
        transparent 50%, 
        rgba(255,255,255,0.1) 50%, 
        rgba(255,255,255,0.1) 75%, 
        transparent 75%);
    background-size: 1rem 1rem;
    animation: progress-stripes 1s linear infinite;
}

/* Sidebar Cards */
.vote-status-card,
.vote-cta-card {
    border: none;
    border-radius: 1rem;
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.1);
}

.vote-status-card {
    background: linear-gradient(135deg, #d4edda, #c3e6cb);
}

.vote-cta-card {
    background: linear-gradient(135deg, #cce5ff, #b3d9ff);
}

.stats-card,
.share-card {
    border: none;
    border-radius: 1rem;
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.1);
}

.stats-card .card-header,
.share-card .card-header {
    background: linear-gradient(135deg, #f8f9fa, #e9ecef);
    border-bottom: 1px solid #dee2e6;
    border-radius: 1rem 1rem 0 0;
}

.stat-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.5rem 0;
    border-bottom: 1px solid #f8f9fa;
}

.stat-row:last-child {
    border-bottom: none;
}

.stat-label {
    color: #6c757d;
    font-weight: 500;
}

.stat-value {
    font-weight: 600;
    color: #495057;
}

/* Animations */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes progress-stripes {
    0% {
        background-position: 0 0;
    }
    100% {
        background-position: 1rem 0;
    }
}

/* Responsive Design */
@media (max-width: 768px) {
    .results-title {
        font-size: 1.5rem;
    }
    
    .results-description {
        font-size: 1rem;
    }
    
    .result-header {
        flex-direction: column;
        align-items: flex-start !important;
        gap: 0.5rem;
    }
    
    .result-stats {
        text-align: left;
    }
    
    .option-text {
        font-size: 1rem;
    }
    
    .percentage {
        font-size: 1rem;
    }
}

/* Loading animation for progress bars */
.progress-bar[data-percentage] {
    width: 0 !important;
    animation: loadProgress 2s ease-in-out forwards;
}

@keyframes loadProgress {
    to {
        width: var(--target-width) !important;
    }
}
</style>

<script>
// Animate progress bars on page load
document.addEventListener('DOMContentLoaded', function() {
    const progressBars = document.querySelectorAll('.progress-bar[data-percentage]');
    
    progressBars.forEach((bar, index) => {
        const percentage = bar.getAttribute('data-percentage');
        bar.style.setProperty('--target-width', percentage + '%');
        
        // Stagger the animations
        setTimeout(() => {
            bar.style.width = percentage + '%';
        }, index * 200);
    });
});

// Copy URL functionality
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        // Show success feedback
        const button = event.target.closest('button');
        const originalHTML = button.innerHTML;
        button.innerHTML = '<i class="bi bi-check"></i>';
        button.classList.add('btn-success');
        button.classList.remove('btn-outline-secondary');
        
        setTimeout(() => {
            button.innerHTML = originalHTML;
            button.classList.remove('btn-success');
            button.classList.add('btn-outline-secondary');
        }, 2000);
    }).catch(() => {
        // Fallback for older browsers
        const input = document.getElementById('poll-url');
        input.select();
        document.execCommand('copy');
    });
}
</script>

<?php includeFooter(); ?>

