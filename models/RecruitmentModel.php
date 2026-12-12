<?php
declare(strict_types=1);

class RecruitmentModel
{
    private ?PDO $db;

    public function __construct() { $this->db = getDatabaseConnection(); }

    public function all(): array
    {
        if (!$this->db) return [];
        $stmt = $this->db->prepare('SELECT id,candidate_name,department,status,email,phone,position,cover_message,resume_name,created_at FROM recruitment ORDER BY created_at DESC');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function status(string $id): ?string
    {
        if (!$this->db) return null;
        $stmt = $this->db->prepare('SELECT status FROM recruitment WHERE id=:id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $status = $stmt->fetchColumn();
        return $status === false ? null : (string)$status;
    }

    public function resumeForApplicant(string $id): ?array
    {
        if (!$this->db) return null;
        $stmt = $this->db->prepare('SELECT resume_path,resume_name FROM recruitment WHERE id=:id LIMIT 1');
        $stmt->execute(['id'=>$id]);
        $resume = $stmt->fetch();
        return $resume === false ? null : $resume;
    }

    public function create(array $payload): string
    {
        if (!$this->db) throw new RuntimeException('Database unavailable.');
        $payload = array_merge(['phone'=>'','position'=>'Teacher','cover_message'=>'','resume_path'=>null,'resume_name'=>null], $payload);
        $id = $payload['id'] ?? null;
        if (!is_string($id) || !preg_match('/^[0-9a-fA-F-]{36}$/', $id)) {
            $id = generateUuid();
        }
        $stmt = $this->db->prepare('INSERT INTO recruitment (id,candidate_name,department,status,email,phone,position,cover_message,resume_path,resume_name) VALUES (:id,:candidate_name,:department,:status,:email,:phone,:position,:cover_message,:resume_path,:resume_name)');
        $stmt->execute([...$payload, 'id'=>$id]);
        return $id;
    }

    public function update(string $id, array $payload): void
    {
        if (!$this->db) throw new RuntimeException('Database unavailable.');
        $payload=array_merge(['phone'=>'','position'=>'Teacher','cover_message'=>''], $payload);
        $stmt=$this->db->prepare('UPDATE recruitment SET candidate_name=:candidate_name,department=:department,status=:status,email=:email,phone=:phone,position=:position,cover_message=:cover_message WHERE id=:id');
        $stmt->execute([...$payload,'id'=>$id]);
        if ($stmt->rowCount() === 0) {
            $check = $this->db->prepare('SELECT 1 FROM recruitment WHERE id=:id');
            $check->execute(['id'=>$id]);
            if (!$check->fetchColumn()) throw new RuntimeException('Applicant record was not found.');
        }
    }

    public function delete(string $id): void
    {
        if (!$this->db) throw new RuntimeException('Database unavailable.');
        $stmt=$this->db->prepare('DELETE FROM recruitment WHERE id=:id');
        $stmt->execute(['id'=>$id]);
        if ($stmt->rowCount() === 0) throw new RuntimeException('Applicant record was not found.');
    }
}
