<?php
require_once '../includes/bootstrap.php';

$poll = new Poll();
$vote = new Vote();

// Get active polls
$activePolls = $poll->getAllPolls(true);

// Get current page for pagination
$currentPage = max(1, intval(getGet('page', 1)));
$itemsPerPage = 6;
$totalPolls = count($activePolls);
$totalPages = ceil($totalPolls / $itemsPerPage);
$offset = ($currentPage - 1) * $itemsPerPage;
$pollsForPage = array_slice($activePolls, $offset, $itemsPerPage);

includeHeader('Home');
?>

<!-- Enhanced Navigation -->
<nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top shadow-sm public-header">
    <div class="container">
        <a class="navbar-brand" href="<?php echo url('public/'); ?>">
            <div class="brand-container">
                <div class="brand-icon">
                    <i class="bi bi-bar-chart-fill"></i>
                </div>
                <div class="brand-text">
                    <strong><?php echo APP_NAME; ?></strong>
                    <small class="brand-subtitle">Vote & Decide</small>
                </div>
            </div>
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link nav-link-custom" href="#polls">
                        <i class="bi bi-list-check"></i> Polls
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link nav-link-custom" href="<?php echo url('admin/'); ?>" target="_blank">
                        <i class="bi bi-gear"></i> Admin Panel
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Hero Section -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center min-vh-100">
            <div class="col-lg-6">
                <div class="hero-content">
                    <h1 class="hero-title">
                        Make Your Voice <span class="text-gradient">Heard</span>
                    </h1>
                    <p class="hero-subtitle">
                        Participate in polls that matter. Share your opinions and see what others think 
                        about the topics that shape our world.
                    </p>
                    <div class="hero-stats">
                        <div class="row text-center">
                            <div class="col-4">
                                <div class="stat-number"><?php echo formatNumber(count($activePolls)); ?></div>
                                <div class="stat-label">Active Polls</div>
                            </div>
                            <div class="col-4">
                                <div class="stat-number"><?php echo formatNumber(array_sum(array_column($activePolls, 'total_votes'))); ?></div>
                                <div class="stat-label">Total Votes</div>
                            </div>
                            <div class="col-4">
                                <div class="stat-number">24/7</div>
                                <div class="stat-label">Available</div>
                            </div>
                        </div>
                    </div>
                    <?php if (!empty($activePolls)): ?>
                        <a href="#polls" class="btn btn-primary btn-lg mt-4" onclick="scrollToElement('polls')">
                            <i class="bi bi-arrow-down-circle"></i> Start Voting
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="hero-image">
                    <div class="floating-card">
                        <div class="card poll-preview">
                            <div class="card-body">
                                <h6 class="card-title">
                                    <i class="bi bi-bar-chart-fill text-primary"></i>
                                    Sample Poll
                                </h6>
                                <p class="card-text">What's your favorite programming language?</p>
                                <div class="poll-option">
                                    <div class="option-bar" style="width: 45%;">
                                        <span>JavaScript (45%)</span>
                                    </div>
                                </div>
                                <div class="poll-option">
                                    <div class="option-bar" style="width: 30%;">
                                        <span>Python (30%)</span>
                                    </div>
                                </div>
                                <div class="poll-option">
                                    <div class="option-bar" style="width: 25%;">
                                        <span>PHP (25%)</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Polls Section -->
<section id="polls" class="polls-section py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="section-title">Active Polls</h2>
            <p class="section-subtitle">
                Choose a poll below and make your voice heard. Your vote matters!
            </p>
        </div>
        
        <?php if (empty($pollsForPage)): ?>
            <div class="text-center py-5">
                <i class="bi bi-inbox display-1 text-muted"></i>
                <h3 class="mt-4">No Active Polls</h3>
                <p class="text-muted">There are currently no active polls available for voting.</p>
                <p class="text-muted">Check back later or contact the administrator.</p>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($pollsForPage as $pollItem): ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="poll-card h-100">
                            <div class="poll-card-header">
                                <h5 class="poll-card-title"><?php echo htmlspecialchars($pollItem['title']); ?></h5>
                                <?php if (!empty($pollItem['description'])): ?>
                                    <p class="poll-card-description"><?php echo htmlspecialchars($pollItem['description']); ?></p>
                                <?php endif; ?>
                            </div>
                            
                            <div class="poll-card-body">
                                <div class="poll-meta">
                                    <div class="d-flex justify-content-between text-muted small">
                                        <span>
                                            <i class="bi bi-people"></i> 
                                            <?php echo formatNumber($pollItem['total_votes']); ?> votes
                                        </span>
                                        <span>
                                            <i class="bi bi-clock"></i> 
                                            <?php echo timeAgo($pollItem['created_at']); ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <?php 
                                $hasVoted = $vote->hasVoted($pollItem['id']);
                                $userCanVote = !$hasVoted || $pollItem['allow_multiple_votes'];
                                ?>
                                
                                <?php if ($hasVoted && !$pollItem['allow_multiple_votes']): ?>
                                    <div class="alert alert-info mt-3" role="alert">
                                        <i class="bi bi-check-circle"></i> You have already voted in this poll.
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="poll-card-footer">
                                <?php if ($userCanVote): ?>
                                    <a href="<?php echo url('public/vote.php?id=' . $pollItem['id']); ?>" 
                                       class="btn btn-primary w-100">
                                        <i class="bi bi-hand-thumbs-up"></i> Vote Now
                                    </a>
                                <?php endif; ?>
                                
                                <a href="<?php echo url('public/results.php?id=' . $pollItem['id']); ?>" 
                                   class="btn btn-outline-secondary w-100 <?php echo $userCanVote ? 'mt-2' : ''; ?>">
                                    <i class="bi bi-bar-chart"></i> View Results
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="d-flex justify-content-center mt-5">
                    <?php echo generatePagination($currentPage, $totalPages, '/'); ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>



<style>
/* Hero Section */
.hero-section {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    position: relative;
    overflow: hidden;
}

.hero-section::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="50" cy="50" r="1" fill="rgba(255,255,255,0.1)"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
    opacity: 0.3;
}

.hero-content {
    position: relative;
    z-index: 2;
    animation: fadeInUp 1s ease-out;
}

.hero-title {
    font-size: 3.5rem;
    font-weight: 700;
    line-height: 1.2;
    margin-bottom: 1.5rem;
}

.hero-subtitle {
    font-size: 1.25rem;
    opacity: 0.9;
    margin-bottom: 2rem;
    line-height: 1.6;
}

.hero-stats {
    background: rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(10px);
    border-radius: 1rem;
    padding: 2rem;
    margin-bottom: 2rem;
}

.stat-number {
    font-size: 2rem;
    font-weight: 700;
    color: #fff;
}

.stat-label {
    font-size: 0.875rem;
    opacity: 0.8;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.hero-image {
    position: relative;
    z-index: 2;
}

.floating-card {
    animation: float 6s ease-in-out infinite;
}

.poll-preview {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border: none;
    box-shadow: 0 1rem 3rem rgba(0, 0, 0, 0.2);
}

.poll-option {
    margin-bottom: 0.5rem;
}

.option-bar {
    background: linear-gradient(135deg, var(--primary-color), #0056b3);
    color: white;
    padding: 0.5rem;
    border-radius: 0.25rem;
    font-size: 0.875rem;
    font-weight: 500;
    transition: width 2s ease-in-out;
}

/* Polls Section */
.polls-section {
    background: #f8f9fa;
}

.section-title {
    font-size: 2.5rem;
    font-weight: 700;
    color: #495057;
    margin-bottom: 1rem;
}

.section-subtitle {
    font-size: 1.125rem;
    color: #6c757d;
    max-width: 600px;
    margin: 0 auto;
}

.poll-card {
    background: white;
    border-radius: 1rem;
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.1);
    transition: all 0.3s ease;
    overflow: hidden;
    border: none;
}

.poll-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 1rem 2rem rgba(0, 0, 0, 0.15);
}

.poll-card-header {
    padding: 1.5rem 1.5rem 1rem;
    background: linear-gradient(135deg, #f8f9fa, #e9ecef);
}

.poll-card-title {
    font-size: 1.25rem;
    font-weight: 600;
    color: #495057;
    margin-bottom: 0.5rem;
}

.poll-card-description {
    color: #6c757d;
    margin-bottom: 0;
    font-size: 0.95rem;
}

.poll-card-body {
    padding: 1rem 1.5rem;
    flex-grow: 1;
}

.poll-card-footer {
    padding: 1rem 1.5rem 1.5rem;
}

.poll-meta {
    padding: 1rem 0;
    border-top: 1px solid #e9ecef;
}

/* Footer */
.footer {
    margin-top: auto;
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

@keyframes float {
    0%, 100% {
        transform: translateY(0px);
    }
    50% {
        transform: translateY(-20px);
    }
}

/* Responsive Design */
@media (max-width: 768px) {
    .hero-title {
        font-size: 2.5rem;
    }
    
    .hero-subtitle {
        font-size: 1.125rem;
    }
    
    .hero-stats {
        padding: 1.5rem;
    }
    
    .stat-number {
        font-size: 1.5rem;
    }
    
    .section-title {
        font-size: 2rem;
    }
    
    .poll-card-header,
    .poll-card-body,
    .poll-card-footer {
        padding: 1rem;
    }
}

/* Smooth scrolling */
html {
    scroll-behavior: smooth;
}

/* Enhanced Public Header Styles */
.public-header {
    background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
    border-bottom: 1px solid rgba(0,0,0,0.05);
    backdrop-filter: blur(10px);
    transition: all 0.3s ease;
}

.public-header .navbar-brand {
    padding: 0;
    margin: 0;
}

.brand-container {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.brand-icon {
    background: linear-gradient(135deg, #007bff, #0056b3);
    color: white;
    width: 40px;
    height: 40px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
    box-shadow: 0 2px 10px rgba(0, 123, 255, 0.3);
    transition: all 0.3s ease;
}

.brand-icon:hover {
    transform: scale(1.05);
    box-shadow: 0 4px 15px rgba(0, 123, 255, 0.4);
}

.brand-text {
    display: flex;
    flex-direction: column;
    line-height: 1.2;
}

.brand-text strong {
    font-size: 1.25rem;
    font-weight: 700;
    color: #2c3e50;
    margin: 0;
}

.brand-subtitle {
    font-size: 0.75rem;
    color: #6c757d;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin: 0;
}

.nav-link-custom {
    font-weight: 500;
    color: #495057 !important;
    padding: 0.75rem 1rem !important;
    border-radius: 8px;
    margin: 0 0.25rem;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.nav-link-custom::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, #007bff, #0056b3);
    transition: left 0.3s ease;
    z-index: -1;
    border-radius: 8px;
}

.nav-link-custom:hover::before {
    left: 0;
}

.nav-link-custom:hover {
    color: white !important;
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3);
}

.nav-link-custom i {
    margin-right: 0.5rem;
    font-size: 1.1rem;
}

/* Responsive header adjustments */
@media (max-width: 768px) {
    .brand-container {
        gap: 0.5rem;
    }
    
    .brand-icon {
        width: 35px;
        height: 35px;
        font-size: 1.1rem;
    }
    
    .brand-text strong {
        font-size: 1.1rem;
    }
    
    .brand-subtitle {
        font-size: 0.7rem;
    }
    
    .nav-link-custom {
        padding: 0.5rem 0.75rem !important;
        margin: 0.25rem 0;
    }
}

/* Custom button hover effects */
.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 0.5rem 1rem rgba(0, 123, 255, 0.3);
}

.btn-outline-secondary:hover {
    transform: translateY(-1px);
}
</style>

<?php includeFooter(); ?>

