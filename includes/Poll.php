<?php
/**
 * Poll Management Class
 * 
 * Handles poll creation, editing, deletion, and poll option management
 */

if (!defined('POLLING_SYSTEM')) {
    die('Direct access not permitted');
}

require_once 'Database.php';

class Poll {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Get all polls with basic information
     */
    public function getAllPolls($activeOnly = false) {
        try {
            $sql = "SELECT p.*, au.username as created_by_username, 
                           (SELECT COUNT(*) FROM votes v WHERE v.poll_id = p.id) as total_votes
                    FROM polls p 
                    LEFT JOIN admin_users au ON p.created_by = au.id";
            
            if ($activeOnly) {
                $sql .= " WHERE p.is_active = 1";
            }
            
            $sql .= " ORDER BY p.created_at DESC";
            
            return $this->db->fetchAll($sql);
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * Get poll by ID with options
     */
    public function getPollById($pollId) {
        try {
            // Get poll details
            $sql = "SELECT p.*, au.username as created_by_username
                    FROM polls p 
                    LEFT JOIN admin_users au ON p.created_by = au.id 
                    WHERE p.id = ?";
            $poll = $this->db->fetchOne($sql, [$pollId]);
            
            if (!$poll) {
                return null;
            }
            
            // Get poll options with vote counts
            $sql = "SELECT po.*, 
                           (SELECT COUNT(*) FROM votes v WHERE v.option_id = po.id) as vote_count
                    FROM poll_options po 
                    WHERE po.poll_id = ? 
                    ORDER BY po.id";
            $poll['options'] = $this->db->fetchAll($sql, [$pollId]);
            
            // Calculate total votes for percentage calculation
            $poll['total_votes'] = array_sum(array_column($poll['options'], 'vote_count'));
            
            return $poll;
        } catch (Exception $e) {
            return null;
        }
    }
    
    /**
     * Create a new poll
     */
    public function createPoll($title, $description, $options, $isActive = true, $allowMultipleVotes = false, $createdBy = null) {
        try {
            $this->db->beginTransaction();
            
            // Insert poll
            $sql = "INSERT INTO polls (title, description, is_active, allow_multiple_votes, created_by) 
                    VALUES (?, ?, ?, ?, ?)";
            $this->db->execute($sql, [$title, $description, $isActive, $allowMultipleVotes, $createdBy]);
            
            $pollId = $this->db->lastInsertId();
            
            // Insert poll options
            if (!empty($options)) {
                $sql = "INSERT INTO poll_options (poll_id, option_text) VALUES (?, ?)";
                foreach ($options as $option) {
                    if (!empty(trim($option))) {
                        $this->db->execute($sql, [$pollId, trim($option)]);
                    }
                }
            }
            
            $this->db->commit();
            
            return ['success' => true, 'poll_id' => $pollId, 'message' => 'Poll created successfully'];
            
        } catch (Exception $e) {
            $this->db->rollback();
            return ['success' => false, 'message' => 'Failed to create poll: ' . $e->getMessage()];
        }
    }
    
    /**
     * Update an existing poll
     */
    public function updatePoll($pollId, $title, $description, $options, $isActive = true, $allowMultipleVotes = false) {
        try {
            $this->db->beginTransaction();
            
            // Update poll
            $sql = "UPDATE polls SET title = ?, description = ?, is_active = ?, allow_multiple_votes = ? 
                    WHERE id = ?";
            $this->db->execute($sql, [$title, $description, $isActive, $allowMultipleVotes, $pollId]);
            
            // Delete existing options
            $sql = "DELETE FROM poll_options WHERE poll_id = ?";
            $this->db->execute($sql, [$pollId]);
            
            // Insert new options
            if (!empty($options)) {
                $sql = "INSERT INTO poll_options (poll_id, option_text) VALUES (?, ?)";
                foreach ($options as $option) {
                    if (!empty(trim($option))) {
                        $this->db->execute($sql, [$pollId, trim($option)]);
                    }
                }
            }
            
            $this->db->commit();
            
            return ['success' => true, 'message' => 'Poll updated successfully'];
            
        } catch (Exception $e) {
            $this->db->rollback();
            return ['success' => false, 'message' => 'Failed to update poll: ' . $e->getMessage()];
        }
    }
    
    /**
     * Delete a poll
     */
    public function deletePoll($pollId) {
        try {
            // Check if poll exists
            $poll = $this->getPollById($pollId);
            if (!$poll) {
                return ['success' => false, 'message' => 'Poll not found'];
            }
            
            // Delete poll (cascade will handle options and votes)
            $sql = "DELETE FROM polls WHERE id = ?";
            $this->db->execute($sql, [$pollId]);
            
            return ['success' => true, 'message' => 'Poll deleted successfully'];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Failed to delete poll: ' . $e->getMessage()];
        }
    }
    
    /**
     * Toggle poll active status
     */
    public function togglePollStatus($pollId) {
        try {
            $sql = "UPDATE polls SET is_active = NOT is_active WHERE id = ?";
            $this->db->execute($sql, [$pollId]);
            
            return ['success' => true, 'message' => 'Poll status updated successfully'];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Failed to update poll status: ' . $e->getMessage()];
        }
    }
    
    /**
     * Get poll statistics
     */
    public function getPollStats($pollId) {
        try {
            $poll = $this->getPollById($pollId);
            if (!$poll) {
                return null;
            }
            
            $stats = [
                'poll_id' => $pollId,
                'title' => $poll['title'],
                'total_votes' => $poll['total_votes'],
                'options' => []
            ];
            
            foreach ($poll['options'] as $option) {
                $percentage = $poll['total_votes'] > 0 ? 
                    round(($option['vote_count'] / $poll['total_votes']) * 100, 2) : 0;
                
                $stats['options'][] = [
                    'id' => $option['id'],
                    'text' => $option['option_text'],
                    'votes' => $option['vote_count'],
                    'percentage' => $percentage
                ];
            }
            
            return $stats;
            
        } catch (Exception $e) {
            return null;
        }
    }
    
    /**
     * Get recent polls for dashboard
     */
    public function getRecentPolls($limit = 5) {
        try {
            $sql = "SELECT p.*, 
                           (SELECT COUNT(*) FROM votes v WHERE v.poll_id = p.id) as total_votes
                    FROM polls p 
                    ORDER BY p.created_at DESC 
                    LIMIT ?";
            
            return $this->db->fetchAll($sql, [$limit]);
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * Search polls by title or description
     */
    public function searchPolls($searchTerm) {
        try {
            $searchTerm = '%' . $searchTerm . '%';
            $sql = "SELECT p.*, au.username as created_by_username,
                           (SELECT COUNT(*) FROM votes v WHERE v.poll_id = p.id) as total_votes
                    FROM polls p 
                    LEFT JOIN admin_users au ON p.created_by = au.id
                    WHERE p.title LIKE ? OR p.description LIKE ?
                    ORDER BY p.created_at DESC";
            
            return $this->db->fetchAll($sql, [$searchTerm, $searchTerm]);
        } catch (Exception $e) {
            return [];
        }
    }
}
?>

