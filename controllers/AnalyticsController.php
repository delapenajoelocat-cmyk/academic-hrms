<?php
declare(strict_types=1);

final class AnalyticsController
{
    public function __construct(private PDO $db) {}

    public function dashboard(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        if (!canPerform('analytics', 'view', (string)($_SESSION['user']['role'] ?? ''))) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok'=>false,'error'=>'Forbidden']);
            return;
        }
        $presentToday=$this->scalar("SELECT COUNT(DISTINCT employee_id) FROM attendance WHERE attendance_date=CURRENT_DATE AND check_in IS NOT NULL");
        $onLeaveToday=$this->scalar("SELECT COUNT(DISTINCT employee_id) FROM leave_requests WHERE status='Approved' AND CURRENT_DATE BETWEEN start_date AND end_date");
        $hired=$this->scalar("SELECT COUNT(*) FROM recruitment WHERE status='Accepted'");
        $newApplications=$this->scalar("SELECT COUNT(*) FROM recruitment WHERE status='New'");
        $highWorkload=$this->scalar("SELECT COUNT(*) FROM workload_assignments WHERE teaching_hours+administrative_hours+other_hours>=45");
        $expiresBy=(new DateTimeImmutable('today'))->modify('+60 days')->format('Y-m-d');
        $expiringCredentials=$this->scalar("SELECT COUNT(*) FROM credentials WHERE expiry_date IS NOT NULL AND expiry_date BETWEEN CURRENT_DATE AND :expires_by AND verification_status<>'Expired'",['expires_by'=>$expiresBy]);

        $hiringStart=(new DateTimeImmutable('today'))->modify('-5 months')->format('Y-m-d');
        $hiringTrend=$this->rows("SELECT EXTRACT(YEAR FROM date_hired) AS hire_year,EXTRACT(MONTH FROM date_hired) AS hire_month,COUNT(*) AS employee_count FROM employees WHERE date_hired>=:hiring_start GROUP BY EXTRACT(YEAR FROM date_hired),EXTRACT(MONTH FROM date_hired) ORDER BY hire_year,hire_month",['hiring_start'=>$hiringStart]);
        $hiringTrend=array_map(static function(array $row):array{
            return ['month'=>date('M Y',strtotime(sprintf('%04d-%02d-01',(int)$row['hire_year'],(int)$row['hire_month']))),'count'=>(int)$row['employee_count']];
        },$hiringTrend);
        $departments=$this->rows("SELECT COALESCE(department,'Unassigned') department,COUNT(*) count FROM employees WHERE status='Active' GROUP BY department ORDER BY count DESC,department");
        $recruitment=$this->rows("SELECT status,COUNT(*) count FROM recruitment GROUP BY status ORDER BY count DESC");
        $workload=$this->rows("SELECT risk,COUNT(*) count FROM (SELECT CASE WHEN teaching_hours+administrative_hours+other_hours>=45 THEN 'High' WHEN teaching_hours+administrative_hours+other_hours>=35 THEN 'Moderate' ELSE 'Low' END risk FROM workload_assignments) workload GROUP BY risk ORDER BY CASE risk WHEN 'High' THEN 1 WHEN 'Moderate' THEN 2 ELSE 3 END");

        $employees = $this->scalar("SELECT COUNT(*) FROM employees WHERE status<>'Resigned'");
        echo json_encode(['ok'=>true,'generated_at'=>gmdate('c'),'kpis'=>compact('employees','presentToday','onLeaveToday','hired','newApplications','highWorkload','expiringCredentials'),'hiring_trend'=>$hiringTrend,'departments'=>$departments,'recruitment'=>$recruitment,'workload'=>$workload],JSON_THROW_ON_ERROR);
    }

    private function scalar(string $sql, array $params = []): int { $stmt=$this->db->prepare($sql);$stmt->execute($params);return(int)$stmt->fetchColumn(); }
    private function rows(string $sql, array $params = []): array { $stmt=$this->db->prepare($sql);$stmt->execute($params);return$stmt->fetchAll(); }
}
