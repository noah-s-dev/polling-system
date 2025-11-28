<?php
/**
 * Vote Management Class
 * 
 * Handles voting logic, validation, and duplicate vote prevention
 */

if (!defined('POLLING_SYSTEM')) {
    die('Direct access not permitted');
}

require_once 'Database.php';
require_once 'Poll.php';

class Vote {
    private $db;
    private $poll;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->poll = new Poll();
    }
    
    /**
     * Cast a vote
     */
    public function castVote($pollId, $optionId, $voterIp = null, $userAgent = null) {
        try {
            // Get voter IP if not provided
            if ($voterIp === null) {
                $voterIp = $this->getClientIP();
            }
            
            // Get user agent if not provided
            if ($userAgent === null) {
                $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
            }
            
            // Validate poll and option
            $validation = $this->validateVote($pollId, $optionId, $voterIp);
            if (!$validation['valid']) {
                return ['success' => false, 'message' => $validation['message']];
            }
            
            $this->db->beginTransaction();
            
            // Insert vote
            $sql = "INSERT INTO votes (poll_id, option_id, voter_ip, user_agent) VALUES (?, ?, ?, ?)";
            $this->db->execute($sql, [$pollId, $optionId, $voterIp, $userAgent]);
            
            // Update option vote count (for performance)
            $sql = "UPDATE poll_options SET vote_count = vote_count + 1 WHERE id = ?";
            $this->db->execute($sql, [$optionId]);
            
            $this->db->commit();
            
            return ['success' => true, 'message' => 'Vote cast successfully'];
            
        } catch (Exception $e) {
            $this->db->rollback();
            return ['success' => false, 'message' => 'Failed to cast vote: ' . $e->getMessage()];
        }
    }
    
    /**
     * Validate vote before casting
     */
    private function validateVote($pollId, $optionId, $voterIp) {
        try {
            // Check if poll exists and is active
            $poll = $this->poll->getPollById($pollId);
            if (!$poll) {
                return ['valid' => false, 'message' => 'Poll not found'];
            }
            
            if (!$poll['is_active']) {
                return ['valid' => false, 'message' => 'This poll is no longer active'];
            }
            
            // Check if option belongs to this poll
            $validOption = false;
            foreach ($poll['options'] as $option) {
                if ($option['id'] == $optionId) {
                    $validOption = true;
                    break;
                }
            }
            
            if (!$validOption) {
                return ['valid' => false, 'message' => 'Invalid poll option'];
            }
            
            // Check for duplicate votes
            if (!$poll['allow_multiple_votes'] && $this->hasVoted($pollId, $voterIp)) {
                return ['valid' => false, 'message' => 'You have already voted in this poll'];
            }
            
            return ['valid' => true, 'message' => 'Vote is valid'];
            
        } catch (Exception $e) {
            return ['valid' => false, 'message' => 'Validation failed: ' . $e->getMessage()];
        }
    }
    
    /**
     * Check if IP has already voted in a poll
     */
    public function hasVoted($pollId, $voterIp = null) {
        try {
            if ($voterIp === null) {
                $voterIp = $this->getClientIP();
            }
            
            $sql = "SELECT COUNT(*) as count FROM votes WHERE poll_id = ? AND voter_ip = ?";
            $result = $this->db->fetchOne($sql, [$pollId, $voterIp]);
            
            return $result['count'] > 0;
            
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Get client IP address
     */
    private function getClientIP() {
        $ipKeys = ['HTTP_CF_CONNECTING_IP', 'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
        
        foreach ($ipKeys as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                $ip = $_SERVER[$key];
                if (strpos($ip, ',') !== false) {
                    $ip = explode(',', $ip)[0];
                }
                $ip = trim($ip);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
    
    /**
     * Get vote statistics for a poll
     */
    public function getVoteStats($pollId) {
        try {
            $poll = $this->poll->getPollById($pollId);
            if (!$poll) {
                return null;
            }
            
            return $this->poll->getPollStats($pollId);
            
        } catch (Exception $e) {
            return null;
        }
    }
    
    /**
     * Get recent votes for admin dashboard
     */
    public function getRecentVotes($limit = 10) {
        try {
            $sql = "SELECT v.*, p.title as poll_title, po.option_text
                    FROM votes v
                    JOIN polls p ON v.poll_id = p.id
                    JOIN poll_options po ON v.option_id = po.id
                    ORDER BY v.voted_at DESC
                    LIMIT ?";
            
            return $this->db->fetchAll($sql, [$limit]);
            
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * Get vote count by time period
     */
    public function getVotesByPeriod($period = 'day', $pollId = null) {
        try {
            $dateFormat = '';
            switch ($period) {
                case 'hour':
                    $dateFormat = '%Y-%m-%d %H:00:00';
                    break;
                case 'day':
                    $dateFormat = '%Y-%m-%d';
                    break;
                case 'week':
                    $dateFormat = '%Y-%u';
                    break;
                case 'month':
                    $dateFormat = '%Y-%m';
                    break;
                default:
                    $dateFormat = '%Y-%m-%d';
            }
            
            $sql = "SELECT DATE_FORMAT(voted_at, ?) as period, COUNT(*) as vote_count
                    FROM votes";
            $params = [$dateFormat];
            
            if ($pollId !== null) {
                $sql .= " WHERE poll_id = ?";
                $params[] = $pollId;
            }
            
            $sql .= " GROUP BY period ORDER BY period DESC LIMIT 30";
            
            return $this->db->fetchAll($sql, $params);
            
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * Delete votes for a specific poll (admin function)
     */
    public function deleteVotesForPoll($pollId) {
        try {
            $this->db->beginTransaction();
            
            // Reset vote counts in poll_options
            $sql = "UPDATE poll_options SET vote_count = 0 WHERE poll_id = ?";
            $this->db->execute($sql, [$pollId]);
            
            // Delete votes
            $sql = "DELETE FROM votes WHERE poll_id = ?";
            $this->db->execute($sql, [$pollId]);
            
            $this->db->commit();
            
            return ['success' => true, 'message' => 'All votes deleted successfully'];
            
        } catch (Exception $e) {
            $this->db->rollback();
            return ['success' => false, 'message' => 'Failed to delete votes: ' . $e->getMessage()];
        }
    }
    
    /**
     * Get voting activity summary
     */
    public function getVotingActivity() {
        try {
            $stats = [];
            
            // Total votes today
            $sql = "SELECT COUNT(*) as count FROM votes WHERE DATE(voted_at) = CURDATE()";
            $result = $this->db->fetchOne($sql);
            $stats['votes_today'] = $result['count'];
            
            // Total votes this week
            $sql = "SELECT COUNT(*) as count FROM votes WHERE YEARWEEK(voted_at) = YEARWEEK(NOW())";
            $result = $this->db->fetchOne($sql);
            $stats['votes_this_week'] = $result['count'];
            
            // Total votes this month
            $sql = "SELECT COUNT(*) as count FROM votes WHERE YEAR(voted_at) = YEAR(NOW()) AND MONTH(voted_at) = MONTH(NOW())";
            $result = $this->db->fetchOne($sql);
            $stats['votes_this_month'] = $result['count'];
            
            // Total votes all time
            $sql = "SELECT COUNT(*) as count FROM votes";
            $result = $this->db->fetchOne($sql);
            $stats['votes_total'] = $result['count'];
            
            return $stats;
            
        } catch (Exception $e) {
            return [
                'votes_today' => 0,
                'votes_this_week' => 0,
                'votes_this_month' => 0,
                'votes_total' => 0
            ];
        }
    }
}
?>

