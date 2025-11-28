<?php
require_once '../includes/bootstrap.php';

$poll = new Poll();
$vote = new Vote();

$pollId = intval(getGet('id'));
$error = '';
$success = '';

// Get poll data
$pollData = $poll->getPollById($pollId);
if (!$pollData) {
    setFlashMessage('Poll not found.', 'error');
    redirect('/');
}

// Check if poll is active
if (!$pollData['is_active']) {
    setFlashMessage('This poll is no longer active.', 'error');
    redirect('/');
}

// Check if user has already voted
$hasVoted = $vote->hasVoted($pollId);
$userCanVote = !$hasVoted || $pollData['allow_multiple_votes'];

// Handle vote submission
if (isPost() && $userCanVote) {
    $optionId = intval(getPost('option_id'));
    
    if (empty($optionId)) {
        $error = 'Please select an option to vote.';
    } else {
        $result = $vote->castVote($pollId, $optionId);
        
        if ($result['success']) {
            $success = $result['message'];
            // Redirect to results page after successful vote
            setFlashMessage('Thank you for voting!', 'success');
            redirect(url('public/results.php?id=' . $pollId));
        } else {
            $error = $result['message'];
        }
    }
}

includeHeader('Vote - ' . $pollData['title']);
?>

<!-- Navigation -->
<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
    <div class="container">
        <a class="navbar-brand" href="<?php echo url('public/'); ?>">
            <i class="bi bi-bar-chart-fill text-primary"></i>
            <strong><?php echo APP_NAME; ?></strong>
        </a>
        
        <div class="navbar-nav ms-auto">
            <a class="nav-link" href="<?php echo url('public/'); ?>">
                <i class="bi bi-arrow-left"></i> Back to Polls
            </a>
        </div>
    </div>
</nav>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <!-- Poll Header -->
            <div class="poll-header-card mb-4">
                <div class="card-body">
                    <div class="d-flex align-items-start">
                        <div class="poll-icon me-3">
                            <i class="bi bi-question-circle-fill"></i>
                        </div>
                        <div class="flex-grow-1">
                            <h1 class="poll-title"><?php echo htmlspecialchars($pollData['title']); ?></h1>
                            <?php if (!empty($pollData['description'])): ?>
                                <p class="poll-description"><?php echo htmlspecialchars($pollData['description']); ?></p>
                            <?php endif; ?>
                            <div class="poll-meta">
                                <span class="badge bg-primary me-2">
                                    <i class="bi bi-people"></i> <?php echo formatNumber($pollData['total_votes']); ?> votes
                                </span>
                                <span class="text-muted">
                                    <i class="bi bi-clock"></i> Created <?php echo timeAgo($pollData['created_at']); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php if (!$userCanVote): ?>
                <!-- Already Voted Message -->
                <div class="card vote-status-card">
                    <div class="card-body text-center py-5">
                        <i class="bi bi-check-circle-fill text-success display-4"></i>
                        <h3 class="mt-3 text-success">Thank You for Voting!</h3>
                        <p class="text-muted">You have already participated in this poll.</p>
                        <div class="mt-4">
                            <a href="<?php echo url('public/results.php?id=' . $pollId); ?>" class="btn btn-primary">
                                <i class="bi bi-bar-chart"></i> View Results
                            </a>
                            <a href="<?php echo url('public/'); ?>" class="btn btn-outline-secondary ms-2">
                                <i class="bi bi-arrow-left"></i> Back to Polls
                            </a>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <!-- Voting Form -->
                <div class="card vote-form-card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-hand-thumbs-up"></i> Cast Your Vote
                        </h5>
                        <small class="text-muted">Select one option below and click "Submit Vote"</small>
                    </div>
                    
                    <div class="card-body">
                        <!-- Error/Success Messages -->
                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger" role="alert">
                                <i class="bi bi-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($success)): ?>
                            <div class="alert alert-success" role="alert">
                                <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" class="vote-form">
                            <div class="vote-options">
                                <?php foreach ($pollData['options'] as $index => $option): ?>
                                    <div class="vote-option">
                                        <input type="radio" 
                                               class="btn-check" 
                                               name="option_id" 
                                               id="option_<?php echo $option['id']; ?>" 
                                               value="<?php echo $option['id']; ?>"
                                               required>
                                        <label class="btn btn-outline-primary vote-option-label" 
                                               for="option_<?php echo $option['id']; ?>">
                                            <div class="option-content">
                                                <div class="option-number"><?php echo chr(65 + $index); ?></div>
                                                <div class="option-text"><?php echo htmlspecialchars($option['option_text']); ?></div>
                                                <div class="option-check">
                                                    <i class="bi bi-check-circle-fill"></i>
                                                </div>
                                            </div>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <div class="vote-actions mt-4">
                                <button type="submit" class="btn btn-success btn-lg">
                                    <i class="bi bi-send"></i> Submit Vote
                                </button>
                                <a href="results.php?id=<?php echo $pollId; ?>" class="btn btn-outline-info btn-lg ms-2">
                                    <i class="bi bi-bar-chart"></i> View Current Results
                                </a>
                            </div>
                            
                            <?php if ($pollData['allow_multiple_votes']): ?>
                                <div class="alert alert-info mt-3" role="alert">
                                    <i class="bi bi-info-circle"></i> 
                                    <strong>Multiple votes allowed:</strong> You can vote again later if you change your mind.
                                </div>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Poll Information -->
            <div class="card mt-4">
                <div class="card-body">
                    <h6 class="card-title">
                        <i class="bi bi-info-circle"></i> Poll Information
                    </h6>
                    <div class="row">
                        <div class="col-md-6">
                            <ul class="list-unstyled mb-0">
                                <li><strong>Total Options:</strong> <?php echo count($pollData['options']); ?></li>
                                <li><strong>Total Votes:</strong> <?php echo formatNumber($pollData['total_votes']); ?></li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <ul class="list-unstyled mb-0">
                                <li><strong>Created:</strong> <?php echo formatDate($pollData['created_at']); ?></li>
                                <li><strong>Multiple Votes:</strong> <?php echo $pollData['allow_multiple_votes'] ? 'Allowed' : 'Not Allowed'; ?></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Poll Header */
.poll-header-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
    border-radius: 1rem;
    box-shadow: 0 1rem 3rem rgba(102, 126, 234, 0.3);
}

.poll-icon {
    font-size: 3rem;
    opacity: 0.8;
}

.poll-title {
    font-size: 2rem;
    font-weight: 700;
    margin-bottom: 1rem;
    color: white;
}

.poll-description {
    font-size: 1.125rem;
    opacity: 0.9;
    margin-bottom: 1rem;
}

.poll-meta .badge {
    background: rgba(255, 255, 255, 0.2) !important;
    color: white;
    border: 1px solid rgba(255, 255, 255, 0.3);
}

/* Vote Form */
.vote-form-card {
    border: none;
    border-radius: 1rem;
    box-shadow: 0 0.5rem 2rem rgba(0, 0, 0, 0.1);
}

.vote-form-card .card-header {
    background: linear-gradient(135deg, #f8f9fa, #e9ecef);
    border-bottom: 1px solid #dee2e6;
    border-radius: 1rem 1rem 0 0;
}

.vote-options {
    display: grid;
    gap: 1rem;
}

.vote-option {
    position: relative;
}

.vote-option-label {
    width: 100%;
    padding: 1.5rem;
    border: 2px solid #e9ecef;
    border-radius: 0.75rem;
    transition: all 0.3s ease;
    text-align: left;
    background: white;
    position: relative;
    overflow: hidden;
}

.vote-option-label:hover {
    border-color: var(--primary-color);
    transform: translateY(-2px);
    box-shadow: 0 0.5rem 1rem rgba(0, 123, 255, 0.15);
}

.btn-check:checked + .vote-option-label {
    background: linear-gradient(135deg, var(--primary-color), #0056b3);
    border-color: var(--primary-color);
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 0.5rem 1rem rgba(0, 123, 255, 0.3);
}

.option-content {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.option-number {
    background: #f8f9fa;
    color: #495057;
    width: 2.5rem;
    height: 2.5rem;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 1.125rem;
    flex-shrink: 0;
    transition: all 0.3s ease;
}

.btn-check:checked + .vote-option-label .option-number {
    background: rgba(255, 255, 255, 0.2);
    color: white;
}

.option-text {
    flex-grow: 1;
    font-size: 1.125rem;
    font-weight: 500;
}

.option-check {
    opacity: 0;
    transition: all 0.3s ease;
    font-size: 1.5rem;
    color: #28a745;
}

.btn-check:checked + .vote-option-label .option-check {
    opacity: 1;
    color: white;
}

/* Vote Status Card */
.vote-status-card {
    border: none;
    border-radius: 1rem;
    box-shadow: 0 0.5rem 2rem rgba(0, 0, 0, 0.1);
    background: linear-gradient(135deg, #f8f9fa, #ffffff);
}

/* Vote Actions */
.vote-actions {
    text-align: center;
    padding-top: 1rem;
    border-top: 1px solid #e9ecef;
}

.btn-success {
    background: linear-gradient(135deg, #28a745, #1e7e34);
    border: none;
    font-weight: 600;
    padding: 0.75rem 2rem;
    transition: all 0.3s ease;
}

.btn-success:hover {
    transform: translateY(-2px);
    box-shadow: 0 0.5rem 1rem rgba(40, 167, 69, 0.3);
}

/* Responsive Design */
@media (max-width: 768px) {
    .poll-title {
        font-size: 1.5rem;
    }
    
    .poll-description {
        font-size: 1rem;
    }
    
    .vote-option-label {
        padding: 1rem;
    }
    
    .option-content {
        gap: 0.75rem;
    }
    
    .option-number {
        width: 2rem;
        height: 2rem;
        font-size: 1rem;
    }
    
    .option-text {
        font-size: 1rem;
    }
    
    .vote-actions .btn {
        width: 100%;
        margin-bottom: 0.5rem;
    }
}

/* Animation for form submission */
.vote-form.submitting {
    opacity: 0.7;
    pointer-events: none;
}

.vote-form.submitting .btn {
    position: relative;
}

.vote-form.submitting .btn::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 1rem;
    height: 1rem;
    margin: -0.5rem 0 0 -0.5rem;
    border: 2px solid transparent;
    border-top-color: currentColor;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}
</style>

<script>
// Add form submission animation
document.querySelector('.vote-form')?.addEventListener('submit', function() {
    this.classList.add('submitting');
});

// Add click animation to vote options
document.querySelectorAll('.vote-option-label').forEach(label => {
    label.addEventListener('click', function() {
        // Remove active class from all options
        document.querySelectorAll('.vote-option-label').forEach(l => l.classList.remove('selecting'));
        
        // Add active class to clicked option
        this.classList.add('selecting');
        
        // Remove class after animation
        setTimeout(() => {
            this.classList.remove('selecting');
        }, 300);
    });
});
</script>

<?php includeFooter(); ?>

