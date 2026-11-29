<?php
declare(strict_types=1);

class NotificationModel
{
    private ?PDO $db;
    public function __construct() { $this->db = getDatabaseConnection(); }

    public function getUnreadForUser(string $userId): array
    {
        if (!$this->db || $userId === '') return [];
        $stmt=$this->db->prepare('SELECT id,message,type,is_read,created_at FROM notifications WHERE user_id=:user_id AND is_read=false ORDER BY created_at DESC LIMIT 5');
        $stmt->execute(['user_id'=>$userId]);
        return array_map(fn($n)=>array_merge($n,['timestamp'=>date('F j, Y H:i',strtotime($n['created_at']))]),$stmt->fetchAll());
    }

    public function getUnreadCount(string $userId): int
    {
        if (!$this->db || $userId === '') return 0;
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=:user_id AND is_read=false');
        $stmt->execute(['user_id' => $userId]);
        return (int)$stmt->fetchColumn();
    }

    public function create(string $userId,string $message,string $type): bool
    {
        if (!$this->db || $userId === '') return false;

        try {
            $stmt=$this->db->prepare('INSERT INTO notifications(id,user_id,message,type,is_read) VALUES(:id,:user_id,:message,:type,false)');
            $stmt->execute([
                'id'=>generateUuid(),
                'user_id'=>$userId,
                'message'=>substr($message,0,1000),
                'type'=>substr($type,0,100),
            ]);
            return true;
        } catch (Throwable $e) {
            error_log('Notification create failed: '.$e->getMessage());
            return false;
        }
    }

    public function createForRoles(array $roles,string $message,string $type): int
    {
        if (!$this->db || !$roles) return 0;
        $roles=array_values(array_unique(array_filter(array_map('strval',$roles))));
        $placeholders=implode(',',array_fill(0,count($roles),'?'));
        $stmt=$this->db->prepare("SELECT id FROM employees WHERE role IN ($placeholders) AND account_enabled=true AND status='Active'");
        $stmt->execute($roles);
        $insert=$this->db->prepare('INSERT INTO notifications(id,user_id,message,type,is_read) VALUES(:id,:user_id,:message,:type,0)');
        $created = 0;
        foreach($stmt->fetchAll(PDO::FETCH_COLUMN) as $userId){
            try {
                $insert->execute([
                    'id'=>generateUuid(),
                    'user_id'=>$userId,
                    'message'=>substr($message,0,1000),
                    'type'=>substr($type,0,100),
                ]);
                $created++;
            } catch (Throwable $e) {
                error_log('Role notification create failed: '.$e->getMessage());
            }
        }
        return $created;
    }

    public function activeUsersByRoles(array $roles): array
    {
        if(!$this->db || !$roles) return [];
        $roles=array_values(array_unique(array_filter(array_map('strval',$roles))));
        $placeholders=implode(',',array_fill(0,count($roles),'?'));
        $stmt=$this->db->prepare("SELECT id,phone FROM employees WHERE role IN ($placeholders) AND account_enabled=true AND status='Active'");
        $stmt->execute($roles);return $stmt->fetchAll();
    }

    public function markAllAsRead(string $userId): void
    {
        if (!$this->db) return;
        $stmt=$this->db->prepare('UPDATE notifications SET is_read=true WHERE user_id=:user_id AND is_read=false');
        $stmt->execute(['user_id'=>$userId]);
    }

    public function getRecentActivity(int $limit=5): array
    {
        if (!$this->db) return [];
        $limit=max(1,min($limit,50));
        $stmt=$this->db->prepare('SELECT id,user_id,message,type,is_read,created_at FROM notifications ORDER BY created_at DESC LIMIT :limit');
        $stmt->bindValue(':limit',$limit,PDO::PARAM_INT); $stmt->execute();
        return array_map(fn($n)=>array_merge($n,['timestamp'=>date('F j, Y H:i',strtotime($n['created_at']))]),$stmt->fetchAll());
    }
    public function getRecentActivityForUser(string $userId,int $limit=5): array
    {
        if (!$this->db || $userId === '') return [];
        $limit=max(1,min($limit,50));
        $stmt=$this->db->prepare('SELECT id,user_id,message,type,is_read,created_at FROM notifications WHERE user_id=:user_id ORDER BY created_at DESC LIMIT :limit');
        $stmt->bindValue(':user_id',$userId,PDO::PARAM_STR); $stmt->bindValue(':limit',$limit,PDO::PARAM_INT); $stmt->execute();
        return array_map(fn($n)=>array_merge($n,['timestamp'=>date('F j, Y H:i',strtotime($n['created_at']))]),$stmt->fetchAll());
    }

}
