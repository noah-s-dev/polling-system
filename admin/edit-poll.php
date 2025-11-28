<?php
require_once '../includes/bootstrap.php';

// Simple session check
if (!isset($_SESSION['admin_id'])) {
    redirect(url('admin/login.php'));
}

$poll = new Poll();
$admin = new Admin();

$errors = [];
$success = '';
$pollId = intval(getGet('id'));

// Get poll data
$pollData = $poll->getPollById($pollId);
if (!$pollData) {
    setFlashMessage('Poll not found.', 'error');
    redirect(url('admin/polls.php'));
}

// Handle form submission
if (isPost()) {
    $title = sanitizeInput(getPost('title'));
    $description = sanitizeInput(getPost('description'));
    $options = getPost('options', []);
    $isActive = getPost('is_active') === '1';
    $allowMultipleVotes = getPost('allow_multiple_votes') === '1';
    $csrfToken = getPost('csrf_token');
    
    // Verify CSRF token
    if (!$admin->verifyCSRFToken($csrfToken)) {
        $errors[] = 'Invalid security token. Please try again.';
    } else {
        // Validate title
        $titleValidation = validatePollTitle($title);
        if (!$titleValidation['valid']) {
            $errors[] = $titleValidation['message'];
        }
        
        // Validate options
        $optionsValidation = validatePollOptions($options);
        if (!$optionsValidation['valid']) {
            $errors[] = $optionsValidation['message'];
        } else {
            $options = $optionsValidation['options'];
        }
        
        // If no errors, update the poll
        if (empty($errors)) {
            $result = $poll->updatePoll($pollId, $title, $description, $options, $isActive, $allowMultipleVotes);
            
            if ($result['success']) {
                setFlashMessage($result['message'], 'success');
                redirect(url('admin/polls.php'));
            } else {
                $errors[] = $result['message'];
            }
        }
    }
} else {
    // Pre-populate form with existing data
    $_POST['title'] = $pollData['title'];
    $_POST['description'] = $pollData['description'];
    $_POST['is_active'] = $pollData['is_active'] ? '1' : '0';
    $_POST['allow_multiple_votes'] = $pollData['allow_multiple_votes'] ? '1' : '0';
    $_POST['options'] = array_column($pollData['options'], 'option_text');
}

// Generate CSRF token
$csrfToken = $admin->generateCSRFToken();

includeAdminHeader('Edit Poll');
?>

<div class="admin-container">
    <?php includeAdminNav(); ?>
    
    <div class="container-fluid py-4">
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-1">
                    <i class="bi bi-pencil"></i> Edit Poll
                </h1>
                <p class="text-muted mb-0">Modify poll details and options</p>
            </div>
            <div>
                <a href="polls.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Back to Polls
                </a>
                <a href="view-results.php?id=<?php echo $pollId; ?>" class="btn btn-outline-info ms-2">
                    <i class="bi bi-bar-chart"></i> View Results
                </a>
            </div>
        </div>
        
        <!-- Poll Info -->
        <div class="alert alert-info" role="alert">
            <div class="d-flex align-items-center">
                <i class="bi bi-info-circle me-2"></i>
                <div>
                    <strong>Poll ID:</strong> <?php echo $pollId; ?> | 
                    <strong>Created:</strong> <?php echo formatDate($pollData['created_at']); ?> | 
                    <strong>Total Votes:</strong> <?php echo formatNumber($pollData['total_votes']); ?>
                </div>
            </div>
        </div>
        
        <!-- Error Messages -->
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger" role="alert">
                <h6><i class="bi bi-exclamation-triangle"></i> Please fix the following errors:</h6>
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <!-- Edit Poll Form -->
        <form method="POST" class="needs-validation" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
            
            <!-- Basic Information -->
            <div class="form-section">
                <h4 class="form-section-title">
                    <i class="bi bi-info-circle"></i> Basic Information
                </h4>
                
                <div class="row">
                    <div class="col-md-8">
                        <div class="mb-3">
                            <label for="title" class="form-label">
                                Poll Title <span class="text-danger">*</span>
                            </label>
                            <input type="text" 
                                   class="form-control" 
                                   id="title" 
                                   name="title" 
                                   value="<?php echo htmlspecialchars(getPost('title', '')); ?>"
                                   placeholder="Enter a clear and engaging poll title"
                                   required 
                                   maxlength="255">
                            <div class="form-text">
                                A good title clearly states what you're asking about.
                            </div>
                            <div class="invalid-feedback">
                                Please enter a poll title.
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">
                                Description <span class="text-muted">(Optional)</span>
                            </label>
                            <textarea class="form-control" 
                                      id="description" 
                                      name="description" 
                                      rows="3"
                                      placeholder="Provide additional context or instructions for voters"><?php echo htmlspecialchars(getPost('description', '')); ?></textarea>
                            <div class="form-text">
                                Add more details to help voters understand the poll better.
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card bg-light">
                            <div class="card-body">
                                <h6 class="card-title">
                                    <i class="bi bi-gear"></i> Poll Settings
                                </h6>
                                
                                <div class="form-check mb-3">
                                    <input class="form-check-input" 
                                           type="checkbox" 
                                           id="is_active" 
                                           name="is_active" 
                                           value="1" 
                                           <?php echo getPost('is_active') === '1' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_active">
                                        <strong>Active Poll</strong>
                                        <div class="form-text">Allow people to vote on this poll</div>
                                    </label>
                                </div>
                                
                                <div class="form-check">
                                    <input class="form-check-input" 
                                           type="checkbox" 
                                           id="allow_multiple_votes" 
                                           name="allow_multiple_votes" 
                                           value="1" 
                                           <?php echo getPost('allow_multiple_votes') === '1' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="allow_multiple_votes">
                                        <strong>Allow Multiple Votes</strong>
                                        <div class="form-text">Let users vote more than once</div>
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <?php if ($pollData['total_votes'] > 0): ?>
                            <div class="alert alert-warning mt-3" role="alert">
                                <i class="bi bi-exclamation-triangle"></i>
                                <strong>Warning:</strong> This poll has <?php echo formatNumber($pollData['total_votes']); ?> votes. 
                                Changing options will reset all vote counts.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Poll Options -->
            <div class="form-section">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4 class="form-section-title mb-0">
                        <i class="bi bi-list-ol"></i> Poll Options
                    </h4>
                    <button type="button" id="add-option" class="btn btn-add-option">
                        <i class="bi bi-plus"></i> Add Option
                    </button>
                </div>
                
                <div id="options-container">
                    <?php 
                    $savedOptions = getPost('options', []);
                    
                    foreach ($savedOptions as $index => $option): 
                    ?>
                        <div class="option-input-group">
                            <div class="option-input">
                                <div class="option-number"><?php echo $index + 1; ?></div>
                                <input type="text" 
                                       class="form-control" 
                                       name="options[]" 
                                       value="<?php echo htmlspecialchars($option); ?>"
                                       placeholder="Enter option <?php echo $index + 1; ?>" 
                                       required>
                                <button type="button" 
                                        class="btn btn-remove-option" 
                                        onclick="removePollOption(this)"
                                        style="<?php echo count($savedOptions) <= 2 ? 'display: none;' : ''; ?>">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="form-text mt-2">
                    <i class="bi bi-info-circle"></i> 
                    Add at least 2 options. You can have up to 10 options per poll.
                </div>
            </div>
            
            <!-- Form Actions -->
            <div class="form-section">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-check-circle"></i> Update Poll
                        </button>
                        <a href="polls.php" class="btn btn-outline-secondary btn-lg ms-2">
                            <i class="bi bi-x"></i> Cancel
                        </a>
                    </div>
                    
                    <div class="text-muted">
                        <small>
                            <i class="bi bi-shield-check"></i> 
                            Changes will be saved immediately.
                        </small>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<style>
/* Reuse styles from create-poll.php */
.option-input-group {
    margin-bottom: 1rem;
    animation: fadeInUp 0.3s ease-out;
}

.option-input {
    display: flex;
    gap: 0.75rem;
    align-items: center;
}

.option-number {
    background: linear-gradient(135deg, var(--primary-color), #0056b3);
    color: white;
    width: 2.5rem;
    height: 2.5rem;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 0.875rem;
    flex-shrink: 0;
    box-shadow: 0 2px 4px rgba(0, 123, 255, 0.2);
}

.btn-add-option {
    background: linear-gradient(135deg, var(--success-color), #1e7e34);
    border: none;
    color: white;
    padding: 0.5rem 1rem;
    border-radius: var(--border-radius);
    font-weight: 500;
    transition: var(--transition);
    box-shadow: 0 2px 4px rgba(40, 167, 69, 0.2);
}

.btn-add-option:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(40, 167, 69, 0.3);
    color: white;
}

.btn-remove-option {
    background: var(--danger-color);
    border: none;
    color: white;
    padding: 0.375rem 0.75rem;
    border-radius: var(--border-radius);
    font-size: 0.875rem;
    transition: var(--transition);
}

.btn-remove-option:hover {
    background: #c82333;
    transform: scale(1.05);
}

.form-section {
    background: white;
    border-radius: var(--border-radius);
    padding: 2rem;
    box-shadow: var(--box-shadow);
    margin-bottom: 2rem;
    border-left: 4px solid var(--warning-color);
}

.form-section-title {
    font-size: 1.25rem;
    font-weight: 600;
    margin-bottom: 1.5rem;
    color: #495057;
    border-bottom: 2px solid #e9ecef;
    padding-bottom: 0.5rem;
}

.card.bg-light {
    border: none;
    background: linear-gradient(135deg, #f8f9fa, #e9ecef) !important;
}

.form-check-label strong {
    color: #495057;
}

@media (max-width: 768px) {
    .option-input {
        flex-direction: column;
        align-items: stretch;
        gap: 0.5rem;
    }
    
    .option-number {
        align-self: flex-start;
        margin-bottom: 0.5rem;
    }
    
    .btn-remove-option {
        align-self: flex-end;
        width: auto;
    }
    
    .form-section {
        padding: 1.5rem;
    }
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
</style>

<?php includeAdminFooter(); ?>

