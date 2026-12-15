<?php
declare(strict_types=1);
class EmployeeModel {
 private ?PDO $db; public function __construct(){ $this->db=getDatabaseConnection(); }
 private function nameSql(string $alias=''):string{$p=$alias!==''?$alias.'.':'';return "CONCAT({$p}first_name, ' ', {$p}last_name)";}
 public function all():array{if(!$this->db)return[];$s=$this->db->prepare("SELECT id,employee_id,first_name,last_name,{$this->nameSql()} full_name,email,position,role,department,status,account_enabled,date_hired,gender,birthday,employment_status,phone,address,emergency_contact,salary_grade,photo,created_at FROM employees ORDER BY created_at DESC");$s->execute();return$s->fetchAll();}
 public function departmentDistribution():array{if(!$this->db)return[];$s=$this->db->query("SELECT COALESCE(NULLIF(department,''),'Unknown') department,COUNT(*) total FROM employees GROUP BY COALESCE(NULLIF(department,''),'Unknown') ORDER BY department");$rows=$s->fetchAll();$distribution=[];foreach($rows as $row)$distribution[(string)$row['department']]=(int)$row['total'];return$distribution;}
 public function byDepartment(string $department): array { if(!$this->db)return[]; $stmt=$this->db->prepare("SELECT id,employee_id,first_name,last_name,{$this->nameSql()} full_name,email,position AS position,role,department,status,account_enabled,date_hired,gender,birthday,employment_status,phone,address,emergency_contact,salary_grade,photo,created_at FROM employees WHERE department=:department ORDER BY last_name,first_name"); $stmt->execute(['department'=>$department]); return $stmt->fetchAll(); }
 public function findByEmail(string $email):?array{if(!$this->db)return null;$s=$this->db->prepare("SELECT id,employee_id,first_name,last_name,{$this->nameSql()} full_name,email,position AS position,role,department,status,account_enabled,date_hired,gender,birthday,employment_status,phone,address,emergency_contact,salary_grade,photo,password,password_changed_at FROM employees WHERE LOWER(email)=LOWER(:email) LIMIT 1");$s->execute(['email'=>trim($email)]);return$s->fetch()?:null;}
 public function findByEmployeeId(string $id):?array{if(!$this->db)return null;$s=$this->db->prepare("SELECT id,employee_id,first_name,last_name,email,password,password_changed_at,position,role,phone,status,account_enabled,{$this->nameSql()} full_name FROM employees WHERE LOWER(employee_id)=LOWER(:employee_id) LIMIT 1");$s->execute(['employee_id'=>trim($id)]);return$s->fetch()?:null;}
 public function findById(string $id):?array{if(!$this->db)return null;$s=$this->db->prepare("SELECT id,employee_id,first_name,last_name,{$this->nameSql()} full_name,email,position,role,department,status,account_enabled,date_hired,gender,birthday,employment_status,phone,address,emergency_contact,salary_grade,photo,password_changed_at FROM employees WHERE id=:id LIMIT 1");$s->execute(['id'=>$id]);return$s->fetch()?:null;}

 public function issuePasswordResetToken(string $email,string $token):?string
 {
    if(!$this->db)throw new RuntimeException('Database unavailable.');
    $this->db->beginTransaction();
    try{
        $account=$this->db->prepare("SELECT id,email FROM employees WHERE LOWER(email)=LOWER(:email) AND account_enabled=true AND status<>'Resigned' ORDER BY id LIMIT 1 FOR UPDATE");
        $account->execute(['email'=>trim($email)]);
        $user=$account->fetch();
        if(!$user){$this->db->commit();return null;}

        $limit=$this->db->prepare("SELECT COUNT(*) FROM password_reset_tokens WHERE employee_id=:employee_id AND created_at>=CURRENT_TIMESTAMP-INTERVAL '15 minutes'");
        $limit->execute(['employee_id'=>$user['id']]);
        if((int)$limit->fetchColumn()>=3){$this->db->commit();return null;}

        $invalidate=$this->db->prepare('UPDATE password_reset_tokens SET used_at=CURRENT_TIMESTAMP WHERE employee_id=:employee_id AND used_at IS NULL');
        $invalidate->execute(['employee_id'=>$user['id']]);
        $cleanup=$this->db->prepare("DELETE FROM password_reset_tokens WHERE employee_id=:employee_id AND created_at<CURRENT_TIMESTAMP-INTERVAL '1 day'");
        $cleanup->execute(['employee_id'=>$user['id']]);
        $insert=$this->db->prepare("INSERT INTO password_reset_tokens(employee_id,token_hash,email_hash,expires_at) VALUES(:employee_id,:token_hash,:email_hash,CURRENT_TIMESTAMP+INTERVAL '30 minutes')");
        $insert->execute([
            'employee_id'=>$user['id'],
            'token_hash'=>hash('sha256',$token),
            'email_hash'=>hash('sha256',strtolower((string)$user['email'])),
        ]);
        $this->db->commit();
        return (string)$user['email'];
    }catch(Throwable $e){
        if($this->db->inTransaction())$this->db->rollBack();
        throw $e;
    }
 }

 public function passwordResetTokenIsValid(string $token):bool
 {
    if(!$this->db)throw new RuntimeException('Database unavailable.');
    if(!preg_match('/^[a-f0-9]{64}$/i',$token))return false;
    $stmt=$this->db->prepare("SELECT t.email_hash,e.email FROM password_reset_tokens t JOIN employees e ON e.id=t.employee_id WHERE t.token_hash=:token_hash AND t.used_at IS NULL AND t.expires_at>CURRENT_TIMESTAMP AND e.account_enabled=true AND e.status<>'Resigned' LIMIT 1");
    $stmt->execute(['token_hash'=>hash('sha256',$token)]);
    $row=$stmt->fetch();
    return is_array($row)
        && hash_equals((string)$row['email_hash'],hash('sha256',strtolower((string)$row['email'])));
 }

 public function resetPasswordWithToken(string $token,string $password):bool
 {
    if(!$this->db)throw new RuntimeException('Database unavailable.');
    if(!preg_match('/^[a-f0-9]{64}$/i',$token))return false;
    $tokenHash=hash('sha256',$token);
    $this->db->beginTransaction();
    try{
        $lookup=$this->db->prepare("SELECT employee_id,email_hash FROM password_reset_tokens WHERE token_hash=:token_hash AND used_at IS NULL AND expires_at>CURRENT_TIMESTAMP LIMIT 1");
        $lookup->execute(['token_hash'=>$tokenHash]);
        $tokenRecord=$lookup->fetch();
        if(!$tokenRecord){$this->db->commit();return false;}
        $employeeId=$tokenRecord['employee_id'];

        $account=$this->db->prepare("SELECT id,email FROM employees WHERE id=:id AND account_enabled=true AND status<>'Resigned' FOR UPDATE");
        $account->execute(['id'=>$employeeId]);
        $user=$account->fetch();
        if(!$user){$this->db->commit();return false;}
        if(!hash_equals((string)$tokenRecord['email_hash'],hash('sha256',strtolower((string)$user['email'])))){
            $this->db->commit();
            return false;
        }

        $tokenRow=$this->db->prepare("SELECT id FROM password_reset_tokens WHERE token_hash=:token_hash AND employee_id=:employee_id AND used_at IS NULL AND expires_at>CURRENT_TIMESTAMP FOR UPDATE");
        $tokenRow->execute(['token_hash'=>$tokenHash,'employee_id'=>$employeeId]);
        if(!$tokenRow->fetchColumn()){$this->db->commit();return false;}

        $update=$this->db->prepare('UPDATE employees SET password=:password,password_changed_at=CURRENT_TIMESTAMP,updated_at=CURRENT_TIMESTAMP WHERE id=:id');
        $update->execute(['password'=>password_hash($password,PASSWORD_DEFAULT),'id'=>$employeeId]);
        if($update->rowCount()!==1)throw new RuntimeException('Employee record was not found.');
        $invalidate=$this->db->prepare('UPDATE password_reset_tokens SET used_at=CURRENT_TIMESTAMP WHERE employee_id=:employee_id AND used_at IS NULL');
        $invalidate->execute(['employee_id'=>$employeeId]);
        $this->db->commit();
        return true;
    }catch(Throwable $e){
        if($this->db->inTransaction())$this->db->rollBack();
        throw $e;
    }
 }

 public function passwordChangedAt(string $id):string
 {
    if(!$this->db)throw new RuntimeException('Database unavailable.');
    $stmt=$this->db->prepare('SELECT password_changed_at FROM employees WHERE id=:id LIMIT 1');
    $stmt->execute(['id'=>$id]);
    $value=$stmt->fetchColumn();
    if(!is_string($value)||$value==='')throw new RuntimeException('Employee password timestamp was not found.');
    return $value;
 }
 public function create(array $p):string{if(!$this->db)throw new RuntimeException('Database unavailable.');$id=generateUuid();$p['id']=$id;$p['employee_uuid']=$id;$p['full_name']=trim((string)$p['first_name'].' '.(string)($p['last_name']??''));$p['date_hired']=($p['date_hired']??'')?:date('Y-m-d');$p['birthday']=($p['birthday']??'')?:null;$s=$this->db->prepare("INSERT INTO employees(id,employee_uuid,employee_id,first_name,last_name,full_name,email,password,position,role,department,status,account_enabled,date_hired,gender,birthday,employment_status,phone,address,emergency_contact,salary_grade,photo) VALUES(:id,:employee_uuid,:employee_id,:first_name,:last_name,:full_name,:email,:password,:position,:role,:department,:status,:account_enabled,:date_hired,:gender,:birthday,:employment_status,:phone,:address,:emergency_contact,:salary_grade,:photo)");$p['password']=password_hash((string)$p['password'],PASSWORD_DEFAULT);$s->execute($p);return $id;}
 public function update(string $id, array $p): void
    {
        if (!$this->db) {
            throw new RuntimeException('Database unavailable.');
        }

        $sql = "UPDATE employees SET
            employee_uuid = :employee_uuid,
            employee_id = :employee_id,
            first_name = :first_name,
            last_name = :last_name,
            full_name = :full_name,
            gender = :gender,
            birthday = :birthday,
            department = :department,
            position = :position,
            role = :role,
            employment_status = :employment_status,
            email = :email,
            account_enabled = :account_enabled,
            phone = :phone,
            address = :address,
            emergency_contact = :emergency_contact,
            date_hired = :date_hired,
            salary_grade = :salary_grade,
            status = :status,
            photo = COALESCE(NULLIF(:photo, ''), photo),
            updated_at = CURRENT_TIMESTAMP
            WHERE id = :id";

        $passwordChanged = !empty($p['password']);
        if ($passwordChanged) {
            $sql = str_replace('updated_at = CURRENT_TIMESTAMP', 'password = :password, password_changed_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP', $sql);
            $p['password'] = password_hash((string)$p['password'], PASSWORD_DEFAULT);
        } else {
            unset($p['password']);
        }
        $p['birthday'] = ($p['birthday'] ?? '') ?: null;
        $p['date_hired'] = ($p['date_hired'] ?? '') ?: date('Y-m-d');
        $p['employee_uuid'] = $id;
        $p['full_name'] = trim((string)$p['first_name'].' '.(string)($p['last_name']??''));
        $p['id'] = $id;
        if ($passwordChanged) {
            $this->db->beginTransaction();
        }
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($p);
            if ($passwordChanged) {
                $invalidate = $this->db->prepare('UPDATE password_reset_tokens SET used_at=CURRENT_TIMESTAMP WHERE employee_id=:id AND used_at IS NULL');
                $invalidate->execute(['id'=>$id]);
            }

            if ($stmt->rowCount() === 0) {
                $check = $this->db->prepare('SELECT 1 FROM employees WHERE id = :id');
                $check->execute(['id' => $id]);
                if (!$check->fetchColumn()) {
                    throw new RuntimeException('Employee record was not found.');
                }
            }
            if ($passwordChanged) {
                $this->db->commit();
            }
        } catch (Throwable $e) {
            if ($passwordChanged && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
 public function updateProfile(string $id,array $p):void{if(!$this->db)throw new RuntimeException('Database unavailable.');$s=$this->db->prepare('UPDATE employees SET employee_uuid=:employee_uuid,first_name=:first_name,last_name=:last_name,full_name=:full_name,phone=:phone,updated_at=CURRENT_TIMESTAMP WHERE id=:id');$s->execute(['id'=>$id,'employee_uuid'=>$id,'first_name'=>$p['first_name'],'last_name'=>$p['last_name'],'full_name'=>trim((string)$p['first_name'].' '.(string)($p['last_name']??'')),'phone'=>$p['phone']]);}
 public function updateEmployeePosition(string $id,string $position): void{if(!$this->db)throw new RuntimeException('Database unavailable.');$position=trim($position);$s=$this->db->prepare('UPDATE employees SET position=:position, updated_at=CURRENT_TIMESTAMP WHERE id=:id');$s->execute(['id'=>$id,'position'=>$position]);if($s->rowCount()===0){$check=$this->db->prepare('SELECT 1 FROM employees WHERE id=:id LIMIT 1');$check->execute(['id'=>$id]);if(!$check->fetchColumn())throw new RuntimeException('Employee record was not found.');}}
 public function updatePassword(string $id,string $password):string
 {
    if(!$this->db)throw new RuntimeException('Database unavailable.');
    $this->db->beginTransaction();
    try{
        $stmt=$this->db->prepare('UPDATE employees SET password=:password,password_changed_at=CURRENT_TIMESTAMP,updated_at=CURRENT_TIMESTAMP WHERE id=:id');
        $stmt->execute(['id'=>$id,'password'=>password_hash($password,PASSWORD_DEFAULT)]);
        if($stmt->rowCount()!==1)throw new RuntimeException('Employee record was not found.');
        $invalidate=$this->db->prepare('UPDATE password_reset_tokens SET used_at=CURRENT_TIMESTAMP WHERE employee_id=:id AND used_at IS NULL');
        $invalidate->execute(['id'=>$id]);
        $passwordChangedAt=$this->passwordChangedAt($id);
        $this->db->commit();
        return $passwordChangedAt;
    }catch(Throwable $e){
        if($this->db->inTransaction())$this->db->rollBack();
        throw $e;
    }
 }
 public function delete(string $id):void{if(!$this->db)throw new RuntimeException('Database unavailable.');$s=$this->db->prepare('DELETE FROM employees WHERE id=:id');$s->execute(['id'=>$id]);if($s->rowCount()!==1)throw new RuntimeException('Employee record was not found.');}
 public function countActiveAdmins():int{if(!$this->db)throw new RuntimeException('Database unavailable.');$s=$this->db->query("SELECT COUNT(*) FROM employees WHERE role='Admin' AND account_enabled=true AND status<>'Resigned'");return(int)$s->fetchColumn();}
 public function dashboardStats(string $userId='',bool $privileged=false,string $department=''):array{if(!$this->db)return[];$stats=[];if($privileged){$s=$this->db->prepare("SELECT COUNT(*) total_employees,SUM(CASE WHEN status='Active' THEN 1 ELSE 0 END) active_employees,SUM(CASE WHEN status<>'Active' THEN 1 ELSE 0 END) inactive_employees,SUM(CASE WHEN LOWER(position) LIKE '%teacher%' THEN 1 ELSE 0 END) total_teachers FROM employees");$s->execute();$stats=$s->fetch()?:[];$attendanceSql="SELECT COALESCE(ROUND(100*SUM(CASE WHEN a.status IN ('Present','Late') THEN 1 ELSE 0 END)/NULLIF(COUNT(*),0),1),0) FROM attendance a JOIN employees e ON e.id=a.employee_id WHERE a.attendance_date=CURRENT_DATE";$lateSql="SELECT COUNT(DISTINCT a.employee_id) FROM attendance a JOIN employees e ON e.id=a.employee_id WHERE a.attendance_date=CURRENT_DATE AND a.status='Late'";$leaveSql="SELECT COUNT(*) FROM leave_requests l JOIN employees e ON e.id=l.employee_id WHERE l.status='Pending'";$recruitmentSql="SELECT COUNT(*) FROM recruitment WHERE status NOT IN ('Accepted','Rejected')";$params=[];}elseif($department!==''){$s=$this->db->prepare("SELECT COUNT(*) total_employees,SUM(CASE WHEN status='Active' THEN 1 ELSE 0 END) active_employees,SUM(CASE WHEN status<>'Active' THEN 1 ELSE 0 END) inactive_employees,SUM(CASE WHEN LOWER(position) LIKE '%teacher%' THEN 1 ELSE 0 END) total_teachers FROM employees WHERE department=:department");$s->execute(['department'=>$department]);$stats=$s->fetch()?:[];$attendanceSql="SELECT COALESCE(ROUND(100*SUM(CASE WHEN a.status IN ('Present','Late') THEN 1 ELSE 0 END)/NULLIF(COUNT(*),0),1),0) FROM attendance a JOIN employees e ON e.id=a.employee_id WHERE a.attendance_date=CURRENT_DATE AND e.department=:department";$lateSql="SELECT COUNT(DISTINCT a.employee_id) FROM attendance a JOIN employees e ON e.id=a.employee_id WHERE a.attendance_date=CURRENT_DATE AND a.status='Late' AND e.department=:department";$leaveSql="SELECT COUNT(*) FROM leave_requests l JOIN employees e ON e.id=l.employee_id WHERE l.status='Pending' AND e.department=:department";$recruitmentSql='SELECT 0';$params=['department'=>$department];}else{$s=$this->db->prepare("SELECT 1 total_employees,(status='Active') active_employees,(status<>'Active') inactive_employees,(LOWER(position) LIKE '%teacher%') total_teachers FROM employees WHERE id=:id LIMIT 1");$s->execute(['id'=>$userId]);$stats=$s->fetch()?:['total_employees'=>0,'active_employees'=>0,'inactive_employees'=>0,'total_teachers'=>0];$attendanceSql="SELECT COALESCE(ROUND(100*SUM(CASE WHEN status IN ('Present','Late') THEN 1 ELSE 0 END)/NULLIF(COUNT(*),0),1),0) FROM attendance WHERE attendance_date=CURRENT_DATE AND employee_id=:id";$lateSql="SELECT COUNT(*) FROM attendance WHERE attendance_date=CURRENT_DATE AND status='Late' AND employee_id=:id";$leaveSql="SELECT COUNT(*) FROM leave_requests WHERE status='Pending' AND employee_id=:id";$recruitmentSql='SELECT 0';$params=['id'=>$userId];}
 foreach([['attendance',$attendanceSql],['late_employees',$lateSql],['pending_leave',$leaveSql],['open_recruitment',$recruitmentSql]] as [$k,$sql]){$s=$this->db->prepare($sql);$s->execute($params);$stats[$k]=(float)$s->fetchColumn();}
 $stats['total_non_teaching']=max(0,(int)$stats['total_employees']-(int)$stats['total_teachers']);
  if($privileged){
   $stmt=$this->db->prepare("SELECT COUNT(*) FROM payroll p JOIN employees e ON e.id=p.employee_id WHERE e.status='Active' AND p.status='Ready' AND p.pay_period=(SELECT MAX(pay_period) FROM payroll)");
   $stmt->execute();
   $stats['payroll_ready']=(int)$stmt->fetchColumn();
  }elseif($department!==''){
   $stmt=$this->db->prepare("SELECT COUNT(*) FROM payroll p JOIN employees e ON e.id=p.employee_id WHERE e.department=:department AND e.status='Active' AND p.status='Ready' AND p.pay_period=(SELECT MAX(pay_period) FROM payroll)");
   $stmt->execute(['department'=>$department]);
   $stats['payroll_ready']=(int)$stmt->fetchColumn();
  }else{
   $stmt=$this->db->prepare("SELECT COUNT(*) FROM payroll WHERE employee_id=:id AND status='Ready' AND pay_period=(SELECT MAX(pay_period) FROM payroll)");
   $stmt->execute(['id'=>$userId]);
   $stats['payroll_ready']=(int)$stmt->fetchColumn();
  }
  if($privileged){
   $stmt=$this->db->prepare("SELECT COUNT(*) FROM disciplinary_actions WHERE status='Open'");
   $stmt->execute();
   $stats['open_disciplinary']=(int)$stmt->fetchColumn();
  }elseif($department!==''){
   $stmt=$this->db->prepare("SELECT COUNT(*) FROM disciplinary_actions d JOIN employees e ON e.id=d.employee_id WHERE e.department=:department AND d.status='Open'");
   $stmt->execute(['department'=>$department]);
   $stats['open_disciplinary']=(int)$stmt->fetchColumn();
  }else{
   $stmt=$this->db->prepare("SELECT COUNT(*) FROM disciplinary_actions WHERE employee_id=:id AND status='Open'");
   $stmt->execute(['id'=>$userId]);
   $stats['open_disciplinary']=(int)$stmt->fetchColumn();
  }
    return$stats;}
 public function dashboardActivityForMonth(string $month): array
 {
    if(!$this->db) return ['month'=>$month,'recruits'=>0,'hires'=>0,'leaves'=>0];
    if(!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/',$month)) throw new InvalidArgumentException('Invalid dashboard activity month.');
    $start=$month.'-01';
    $end=(new DateTimeImmutable($start))->modify('+1 month')->format('Y-m-d');
    $stmt=$this->db->prepare("SELECT COALESCE(SUM(activity.recruits),0) AS recruits, COALESCE(SUM(activity.hires),0) AS hires, COALESCE(SUM(activity.leaves),0) AS leaves
     FROM (
        SELECT COUNT(*) AS recruits, 0 AS hires, 0 AS leaves FROM recruitment WHERE created_at >= :recruit_start AND created_at < :recruit_end
        UNION ALL
        SELECT 0 AS recruits, COUNT(*) AS hires, 0 AS leaves FROM employees WHERE date_hired >= :hire_start AND date_hired < :hire_end
        UNION ALL
        SELECT 0 AS recruits, 0 AS hires, COUNT(*) AS leaves FROM leave_requests WHERE start_date >= :leave_start AND start_date < :leave_end
     ) AS activity");
    $stmt->execute([
     'recruit_start'=>$start,'recruit_end'=>$end,
     'hire_start'=>$start,'hire_end'=>$end,
     'leave_start'=>$start,'leave_end'=>$end,
    ]);
    $counts=$stmt->fetch() ?: [];
    return [
     'month'=>$month,
     'recruits'=>(int)($counts['recruits'] ?? 0),
     'hires'=>(int)($counts['hires'] ?? 0),
     'leaves'=>(int)($counts['leaves'] ?? 0),
    ];
 }
 public function dashboardActivityForYear(int $year): array
 {
     if(!$this->db) return [];
     $start=sprintf('%04d-01-01',$year);
     $end=sprintf('%04d-01-01',$year+1);
     $stmt=$this->db->prepare("SELECT activity.activity_year, activity.activity_month, SUM(activity.recruits) AS recruits, SUM(activity.hires) AS hires, SUM(activity.leaves) AS leaves
      FROM (
          SELECT EXTRACT(YEAR FROM created_at) AS activity_year, EXTRACT(MONTH FROM created_at) AS activity_month, COUNT(*) AS recruits, 0 AS hires, 0 AS leaves
          FROM recruitment WHERE created_at >= :recruit_start AND created_at < :recruit_end GROUP BY EXTRACT(YEAR FROM created_at), EXTRACT(MONTH FROM created_at)
          UNION ALL
          SELECT EXTRACT(YEAR FROM date_hired) AS activity_year, EXTRACT(MONTH FROM date_hired) AS activity_month, 0 AS recruits, COUNT(*) AS hires, 0 AS leaves
          FROM employees WHERE date_hired >= :hire_start AND date_hired < :hire_end GROUP BY EXTRACT(YEAR FROM date_hired), EXTRACT(MONTH FROM date_hired)
          UNION ALL
          SELECT EXTRACT(YEAR FROM start_date) AS activity_year, EXTRACT(MONTH FROM start_date) AS activity_month, 0 AS recruits, 0 AS hires, COUNT(*) AS leaves
          FROM leave_requests WHERE start_date >= :leave_start AND start_date < :leave_end GROUP BY EXTRACT(YEAR FROM start_date), EXTRACT(MONTH FROM start_date)
      ) AS activity GROUP BY activity.activity_year, activity.activity_month ORDER BY activity.activity_year, activity.activity_month");
     $stmt->execute([
      'recruit_start'=>$start,'recruit_end'=>$end,
      'hire_start'=>$start,'hire_end'=>$end,
      'leave_start'=>$start,'leave_end'=>$end,
     ]);
     $months=[];
     for($month=1;$month<=12;$month++){
      $key=sprintf('%04d-%02d',$year,$month);
      $months[$key]=['month'=>$key,'recruits'=>0,'hires'=>0,'leaves'=>0];
     }
     foreach($stmt->fetchAll() as $row){
      $key=sprintf('%04d-%02d',(int)$row['activity_year'],(int)$row['activity_month']);
      if(isset($months[$key])){
        $months[$key]=[
         'month'=>$key,
         'recruits'=>(int)$row['recruits'],
         'hires'=>(int)$row['hires'],
         'leaves'=>(int)$row['leaves'],
        ];
      }
     }
     return array_values($months);
 }
 public function moduleData(string $userId='', bool $privileged=false, string $department='', array $only=[]): array
 {
  $empty=[
   'attendance_records'=>[], 'leave_requests'=>[], 'overtime_requests'=>[], 'payroll_records'=>[], 'benefits'=>[],
   'performance'=>[], 'disciplinary'=>[], 'training'=>[], 'credentials'=>[], 'workload'=>[]
  ];
  if(!$this->db) return $empty;

  $scope=$privileged?'':($department!==''?' WHERE e.department=:department':' WHERE e.id=:employee_id');
  $params=$privileged?[]:($department!==''?['department'=>$department]:['employee_id'=>$userId]);
  $queries=[
   'attendance_records'=>"SELECT a.*,{$this->nameSql('e')} full_name,e.employee_id AS employee_code,e.department FROM attendance a JOIN employees e ON e.id=a.employee_id{$scope} ORDER BY a.attendance_date DESC,e.last_name,e.first_name",
   'leave_requests'=>"SELECT l.*,{$this->nameSql('e')} full_name,e.employee_id AS employee_code,e.department FROM leave_requests l JOIN employees e ON e.id=l.employee_id{$scope} ORDER BY l.start_date DESC",
   'payroll_records'=>"SELECT p.*,{$this->nameSql('e')} full_name,e.employee_id AS employee_code,e.department,e.position FROM payroll p JOIN employees e ON e.id=p.employee_id{$scope} ORDER BY p.pay_period DESC",
   'overtime_requests'=>"SELECT o.*,{$this->nameSql('e')} full_name,e.employee_id AS employee_code,e.department FROM overtime_requests o JOIN employees e ON e.id=o.employee_id{$scope} ORDER BY o.overtime_date DESC,o.created_at DESC",
   'benefits'=>"SELECT b.*,{$this->nameSql('e')} full_name,e.employee_id AS employee_code,e.department FROM benefits b JOIN employees e ON e.id=b.employee_id{$scope} ORDER BY e.last_name,e.first_name",
   'performance'=>"SELECT p.*,{$this->nameSql('e')} full_name,e.employee_id AS employee_code,e.department,
      (SELECT ROUND(AVG(f.rating),1) FROM performance_feedback f WHERE f.review_id=p.id AND f.evaluator_type='Student') student_rating,
      (SELECT ROUND(AVG(f.rating),1) FROM performance_feedback f WHERE f.review_id=p.id AND f.evaluator_type='Peer') peer_rating,
      (SELECT ROUND(AVG(f.rating),1) FROM performance_feedback f WHERE f.review_id=p.id AND f.evaluator_type='Supervisor') supervisor_rating,
      (SELECT COUNT(*) FROM performance_feedback f WHERE f.review_id=p.id) feedback_count
      FROM performance_reviews p JOIN employees e ON e.id=p.employee_id{$scope} ORDER BY p.review_date DESC,e.last_name,e.first_name",
   'disciplinary'=>"SELECT d.*,{$this->nameSql('e')} full_name,e.employee_id AS employee_code,e.department FROM disciplinary_actions d JOIN employees e ON e.id=d.employee_id{$scope} ORDER BY d.case_date DESC,e.last_name,e.first_name",
   'training'=>"SELECT t.*,{$this->nameSql('e')} full_name,e.employee_id AS employee_code,e.department FROM training_records t LEFT JOIN employees e ON e.id=t.employee_id".($privileged?'':($department!==''?' WHERE e.department=:department':' WHERE e.id=:employee_id'))." ORDER BY t.training_date DESC",
   'credentials'=>"SELECT c.*,CASE WHEN c.expiry_date IS NOT NULL AND c.expiry_date<CURRENT_DATE THEN 'Expired' ELSE c.verification_status END AS verification_status,{$this->nameSql('e')} full_name,e.employee_id AS employee_code,e.department,e.position FROM credentials c JOIN employees e ON e.id=c.employee_id".($privileged?'':($department!==''?' WHERE e.department=:department':' WHERE e.id=:employee_id'))." ORDER BY COALESCE(c.expiry_date,'9999-12-31'),e.last_name,e.first_name",
   'workload'=>"SELECT w.*,{$this->nameSql('e')} full_name,e.employee_id AS employee_code,e.department,e.position,(w.teaching_hours+w.administrative_hours+w.other_hours) total_hours FROM workload_assignments w JOIN employees e ON e.id=w.employee_id".($privileged?'':($department!==''?' WHERE e.department=:department':' WHERE e.id=:employee_id'))." ORDER BY total_hours DESC,e.last_name,e.first_name"
  ];
  $requested=$only ? array_values(array_intersect(array_keys($queries),$only)) : array_keys($queries);
  foreach($requested as $key){
   try{
    $stmt=$this->db->prepare($queries[$key]);
    $stmt->execute($params);
    $empty[$key]=$stmt->fetchAll();
   }catch(Throwable $e){
    error_log('Module data query failed ['.$key.']: '.$e->getMessage());
    $empty[$key]=[];
   }
  }
  return $empty;
 }
 public function attendanceAnalytics(array $employees,array $user,array $filters):array{
  if(!$this->db)return['isAdmin'=>false,'hasAttendanceRecords'=>false,'employee'=>[],'filters'=>$filters];
    $isAdmin=in_array((string)($user['role']??''),['Admin','HR IV'],true);
  $selectedEmployee=trim((string)($filters['selected_employee']??''));
  $selectedDepartment=trim((string)($filters['selected_department']??''));
  $selectedRange=(string)($filters['selected_range']??'30');
  $range=in_array($selectedRange,['7','14','30'],true)?$selectedRange:'30';
  $month=preg_match('/^\d{4}-\d{2}$/',(string)($filters['selected_month']??''))?(string)$filters['selected_month']:'';
  $week=in_array((string)($filters['selected_week']??''),['1','2','3','4','5'],true)?(string)$filters['selected_week']:'';
  $where=['1=1'];$params=[];
  if(!$isAdmin){$where[]='a.employee_id=:employee_id';$params['employee_id']=(string)($user['id']??'');}
  elseif($selectedEmployee!==''){$where[]='a.employee_id=:employee_id';$params['employee_id']=$selectedEmployee;}
  if($selectedDepartment!==''){$where[]='e.department=:department';$params['department']=$selectedDepartment;}
  if($month!==''){
   $monthStart=new DateTimeImmutable($month.'-01');
   $where[]='a.attendance_date>=:period_start AND a.attendance_date<:period_end';
   $params['period_start']=$monthStart->format('Y-m-d');
   $params['period_end']=$monthStart->modify('+1 month')->format('Y-m-d');
  }
  if($week!==''){
   $weekMonth=$month!==''?$month:date('Y-m');
   $weekMonthStart=new DateTimeImmutable($weekMonth.'-01');
   $weekStart=$weekMonthStart->modify('+'.(((int)$week-1)*7).' days');
   $weekEnd=$weekStart->modify('+7 days');
   $monthEnd=$weekMonthStart->modify('+1 month');
   if($weekEnd>$monthEnd)$weekEnd=$monthEnd;
   $where[]='a.attendance_date>=:week_start AND a.attendance_date<:week_end';
   $params['week_start']=$weekStart->format('Y-m-d');
   $params['week_end']=$weekEnd->format('Y-m-d');
  }
  elseif($month===''){
   $where[]='a.attendance_date>=:date_from';
   $params['date_from']=(new DateTimeImmutable('today'))->modify('-'.((int)$range-1).' days')->format('Y-m-d');
  }
  $whereSql=implode(' AND ',$where);
  $selectName=$selectedEmployee!==''||!$isAdmin?$this->nameSql('e'):"'All employees'";
  $selectDept=$selectedEmployee!==''||!$isAdmin?'e.department':($selectedDepartment!==''?':selected_department':'\'All departments\'');
  if($selectedDepartment!=='' && $selectDept===':selected_department'){$params['selected_department']=$selectedDepartment;}
  $group=$selectedEmployee!==''||!$isAdmin?' GROUP BY e.id,e.employee_id,e.first_name,e.last_name,e.department':'';
  $order=$group!==''?' ORDER BY e.last_name,e.first_name':'';
  $sql="SELECT ".($selectedEmployee!==''||!$isAdmin?'e.id':'NULL')." id,".($selectedEmployee!==''||!$isAdmin?'e.employee_id':'\'ALL\'')." employee_id,{$selectName} full_name,{$selectDept} department,COUNT(a.id) total_days,COALESCE(SUM(CASE WHEN a.status IN ('Present','Late') THEN 1 ELSE 0 END),0) present_days,COALESCE(SUM(CASE WHEN a.status='Absent' THEN 1 ELSE 0 END),0) absent_days,COALESCE(SUM(CASE WHEN a.status='Late' THEN 1 ELSE 0 END),0) late_count,COALESCE(SUM(a.minutes_late),0) total_late_minutes FROM employees e JOIN attendance a ON a.employee_id=e.id WHERE {$whereSql}{$group}{$order}";
  $stmt=$this->db->prepare($sql);$stmt->execute($params);$rows=$stmt->fetchAll();
  if(!$rows)return['isAdmin'=>$isAdmin,'hasAttendanceRecords'=>false,'employee'=>[],'filters'=>$filters];
  if($selectedEmployee!==''||!$isAdmin){$row=$rows[0];$historySql='SELECT a.attendance_date date,a.status,a.minutes_late FROM attendance a WHERE a.employee_id=:history_employee ORDER BY a.attendance_date DESC LIMIT 10';$h=$this->db->prepare($historySql);$h->execute(['history_employee'=>$row['id']]);$row['history']=$h->fetchAll();}
  else{
   $row=['id'=>null,'employee_id'=>'ALL','full_name'=>'All employees','department'=>$selectedDepartment!==''?$selectedDepartment:'All departments','total_days'=>0,'present_days'=>0,'absent_days'=>0,'late_count'=>0,'total_late_minutes'=>0,'history'=>[]];
   foreach($rows as $r){$row['total_days']+=(int)$r['total_days'];$row['present_days']+=(int)$r['present_days'];$row['absent_days']+=(int)$r['absent_days'];$row['late_count']+=(int)$r['late_count'];$row['total_late_minutes']+=(int)$r['total_late_minutes'];}
   $h=$this->db->prepare("SELECT a.attendance_date date,a.status,a.minutes_late FROM attendance a JOIN employees e ON e.id=a.employee_id WHERE {$whereSql} ORDER BY a.attendance_date DESC LIMIT 10");$h->execute($params);$row['history']=$h->fetchAll();
  }
  $total=(int)$row['total_days'];$present=(int)$row['present_days'];$row['attendance_percentage']=$total?round($present/$total*100,1):0;$row['punctuality_rate']=$present?round(($present-(int)$row['late_count'])/$present*100,1):0;
  $employeeId=$selectedEmployee!==''||!$isAdmin?(string)$row['id']:'';
  if($employeeId!==''){$s=$this->db->prepare('SELECT COUNT(*) FROM leave_requests WHERE employee_id=:id');$s->execute(['id'=>$employeeId]);$row['leave_records']=(int)$s->fetchColumn();}
  else{$row['leave_records']=0;}
  $summaryWhere=$whereSql;
  $weeklySql="SELECT MIN(a.attendance_date) AS week_start,
             FLOOR((EXTRACT(DAY FROM a.attendance_date)-1)/7)+1 AS week_number,
             COALESCE(SUM(CASE WHEN a.status IN ('Present','Late') THEN 1 ELSE 0 END),0) AS present_days,
             COALESCE(SUM(CASE WHEN a.status='Absent' THEN 1 ELSE 0 END),0) AS absent_days,
             COALESCE(SUM(CASE WHEN a.status='Late' THEN 1 ELSE 0 END),0) AS late_count
      FROM attendance a JOIN employees e ON e.id=a.employee_id
      WHERE {$summaryWhere}
      GROUP BY EXTRACT(YEAR FROM a.attendance_date),EXTRACT(MONTH FROM a.attendance_date),FLOOR((EXTRACT(DAY FROM a.attendance_date)-1)/7)+1
      ORDER BY EXTRACT(YEAR FROM a.attendance_date),EXTRACT(MONTH FROM a.attendance_date),week_number";
  $s=$this->db->prepare($weeklySql);$s->execute($params);$row['weekly_summary']=$s->fetchAll();
  foreach($row['weekly_summary'] as &$summary){
   $summary['label']=date('M Y',strtotime((string)$summary['week_start'])).' · Week '.$summary['week_number'];
  }
  unset($summary);

  $monthlySql="SELECT MIN(a.attendance_date) AS month_start,
             COALESCE(SUM(CASE WHEN a.status IN ('Present','Late') THEN 1 ELSE 0 END),0) AS present_days,
             COALESCE(SUM(CASE WHEN a.status='Absent' THEN 1 ELSE 0 END),0) AS absent_days,
             COALESCE(SUM(CASE WHEN a.status='Late' THEN 1 ELSE 0 END),0) AS late_count
      FROM attendance a JOIN employees e ON e.id=a.employee_id
      WHERE {$summaryWhere}
      GROUP BY EXTRACT(YEAR FROM a.attendance_date),EXTRACT(MONTH FROM a.attendance_date)
      ORDER BY EXTRACT(YEAR FROM a.attendance_date),EXTRACT(MONTH FROM a.attendance_date)";
  $s=$this->db->prepare($monthlySql);$s->execute($params);$row['monthly_summary']=$s->fetchAll();
  foreach($row['monthly_summary'] as &$summary){
   $summary['label']=date('M Y',strtotime((string)$summary['month_start']));
  }
  unset($summary);
  $row['weekly_trend']=array_map(fn($x)=>['label'=>$x['label'],'value'=>(int)$x['present_days']],$row['weekly_summary']);
  $row['monthly_trend']=array_map(fn($x)=>['label'=>$x['label'],'value'=>(int)$x['present_days']],$row['monthly_summary']);
  return['isAdmin'=>$isAdmin,'hasAttendanceRecords'=>true,'employee'=>$row,'filters'=>$filters];
 }
 public function clockIn(string $employeeId): void{
  if(!$this->db)throw new RuntimeException('Database unavailable.');
  $check=$this->db->prepare('SELECT id FROM attendance WHERE employee_id=:employee_id AND attendance_date=CURRENT_DATE LIMIT 1');$check->execute(['employee_id'=>$employeeId]);
  if($check->fetchColumn())throw new RuntimeException('Attendance has already been started for today.');
  $time=date('H:i:s');$minutes=max(0,(int)round((strtotime($time)-strtotime('08:00:00'))/60));$status=$minutes>0?'Late':'Present';
  $stmt=$this->db->prepare("INSERT INTO attendance(id,employee_id,attendance_date,status,minutes_late,check_in) VALUES(:id,:employee_id,CURRENT_DATE,:status,:minutes_late,:check_in)");
  $stmt->execute(['id'=>generateUuid(),'employee_id'=>$employeeId,'status'=>$status,'minutes_late'=>$minutes,'check_in'=>$time]);
 }
 public function clockOut(string $employeeId): void{
  if(!$this->db)throw new RuntimeException('Database unavailable.');
  $stmt=$this->db->prepare('UPDATE attendance SET check_out=:check_out WHERE employee_id=:employee_id AND attendance_date=CURRENT_DATE AND check_in IS NOT NULL');$stmt->execute(['check_out'=>date('H:i:s'),'employee_id'=>$employeeId]);
  if($stmt->rowCount()<1)throw new RuntimeException('No active check-in was found for today.');
 }
 public function todayAttendance(string $employeeId):?array{
  if(!$this->db)return null;$stmt=$this->db->prepare('SELECT attendance_date,status,minutes_late,check_in,check_out FROM attendance WHERE employee_id=:employee_id AND attendance_date=CURRENT_DATE LIMIT 1');$stmt->execute(['employee_id'=>$employeeId]);return $stmt->fetch()?:null;
 }
 public function createLeaveRequest(string $employeeId,string $type,string $start,string $end,string $reason):void{
  if(!$this->db)throw new RuntimeException('Database unavailable.');
  $employee=$this->db->prepare("SELECT status FROM employees WHERE id=:id LIMIT 1");
  $employee->execute(['id'=>$employeeId]);
  if($employee->fetchColumn() !== 'Active') throw new RuntimeException('Only active employees can submit leave requests.');
  $overlap=$this->db->prepare("SELECT COUNT(*) FROM leave_requests WHERE employee_id=:employee_id AND status IN ('Pending','Approved') AND start_date<=:end_date AND end_date>=:start_date");
  $overlap->execute(['employee_id'=>$employeeId,'start_date'=>$start,'end_date'=>$end]);
  if((int)$overlap->fetchColumn()>0) throw new RuntimeException('A pending or approved leave request already covers part of these dates.');
  $stmt=$this->db->prepare("INSERT INTO leave_requests(id,employee_id,leave_type,start_date,end_date,reason,status) VALUES(:id,:employee_id,:leave_type,:start_date,:end_date,:reason,'Pending')");
  $stmt->execute(['id'=>generateUuid(),'employee_id'=>$employeeId,'leave_type'=>$type,'start_date'=>$start,'end_date'=>$end,'reason'=>$reason]);
 }
 public function updateLeaveStatus(string $leaveId,string $status): string
 {
  if(!$this->db) throw new RuntimeException('Database unavailable.');
  $lookup=$this->db->prepare("SELECT employee_id FROM leave_requests WHERE id=:id AND status='Pending' LIMIT 1");
  $lookup->execute(['id'=>$leaveId]);
  $employeeId=$lookup->fetchColumn();
  if(!$employeeId) throw new RuntimeException('Leave request is no longer pending or does not exist.');

  $stmt=$this->db->prepare("UPDATE leave_requests SET status=:status,updated_at=CURRENT_TIMESTAMP WHERE id=:id AND status='Pending'");
  $stmt->execute(['status'=>$status,'id'=>$leaveId]);
  if($stmt->rowCount() !== 1) throw new RuntimeException('Leave request could not be updated.');
  return (string)$employeeId;
 }

 public function createOvertimeRequest(string $employeeId,string $date,float $hours,string $reason): string
 {
  if(!$this->db) throw new RuntimeException('Database unavailable.');
  if($hours<=0 || $hours>24) throw new RuntimeException('Overtime hours must be greater than 0 and no more than 24.');
  $employee=$this->db->prepare("SELECT status FROM employees WHERE id=:id LIMIT 1");$employee->execute(['id'=>$employeeId]);
  if($employee->fetchColumn() !== 'Active') throw new RuntimeException('Only active employees can submit overtime requests.');
  $dup=$this->db->prepare("SELECT COUNT(*) FROM overtime_requests WHERE employee_id=:employee_id AND overtime_date=:overtime_date AND status IN ('Pending','Approved')");
  $dup->execute(['employee_id'=>$employeeId,'overtime_date'=>$date]);
  if((int)$dup->fetchColumn()>0) throw new RuntimeException('An overtime request already exists for this date.');
  $id = $this->newUuid();
  $stmt=$this->db->prepare("INSERT INTO overtime_requests(id,employee_id,overtime_date,hours,reason,status) VALUES(:id,:employee_id,:overtime_date,:hours,:reason,'Pending')");
  $stmt->execute(['id'=>$id,'employee_id'=>$employeeId,'overtime_date'=>$date,'hours'=>$hours,'reason'=>$reason]);
  return $id;
 }
 public function updateOvertimeStatus(string $id,string $status): string
 {
  if(!$this->db) throw new RuntimeException('Database unavailable.');
  if(!in_array($status,['Approved','Rejected'],true)) throw new RuntimeException('Invalid overtime status.');
  $q=$this->db->prepare("SELECT employee_id FROM overtime_requests WHERE id=:id AND status='Pending' LIMIT 1");$q->execute(['id'=>$id]);$employeeId=$q->fetchColumn();
  if(!$employeeId) throw new RuntimeException('Overtime request is no longer pending or does not exist.');
  $stmt=$this->db->prepare("UPDATE overtime_requests SET status=:status,updated_at=CURRENT_TIMESTAMP WHERE id=:id AND status='Pending'");$stmt->execute(['status'=>$status,'id'=>$id]);
  if($stmt->rowCount()!==1) throw new RuntimeException('Overtime request could not be updated.');
  return (string)$employeeId;
 }
 public function createPayroll(array $p): string
    {
        if (!$this->db) {
            throw new RuntimeException('Database unavailable.');
        }

        $id = $this->newUuid();
        $p['id'] = $id;
        $stmt = $this->db->prepare(
            'INSERT INTO payroll (id, employee_id, pay_period, basic_salary, deductions, sss_contribution, philhealth_contribution, pagibig_contribution, other_deductions, status)
             VALUES (:id, :employee_id, :pay_period, :basic_salary, :deductions, :sss_contribution, :philhealth_contribution, :pagibig_contribution, :other_deductions, :status)'
        );
        $stmt->execute($p);
        return $id;
    }
 public function updatePayroll(string $id,array $p): void
 {
  if(!$this->db) throw new RuntimeException('Database unavailable.');
    $stmt=$this->db->prepare("UPDATE payroll SET employee_id=:employee_id,pay_period=:pay_period,basic_salary=:basic_salary,deductions=:deductions,sss_contribution=:sss_contribution,philhealth_contribution=:philhealth_contribution,pagibig_contribution=:pagibig_contribution,other_deductions=:other_deductions,status=:status,updated_at=CURRENT_TIMESTAMP WHERE id=:id");$p['id']=$id;$stmt->execute($p);
  if($stmt->rowCount()===0){$q=$this->db->prepare('SELECT 1 FROM payroll WHERE id=:id');$q->execute(['id'=>$id]);if(!$q->fetchColumn())throw new RuntimeException('Payroll record was not found.');}
 }
 public function payrollRecords(): array
 {
    if(!$this->db) throw new RuntimeException('Database unavailable.');
    $stmt=$this->db->query("SELECT p.*,e.employee_id AS employee_code,CONCAT(e.first_name,' ',e.last_name) AS full_name,e.position FROM payroll p JOIN employees e ON e.id=p.employee_id ORDER BY p.pay_period DESC,e.last_name,e.first_name");
    return $stmt->fetchAll();
 }
 public function payrollRecordsForEmployee(string $employeeId): array
 {
     if(!$this->db) throw new RuntimeException('Database unavailable.');
     $stmt=$this->db->prepare("SELECT p.*,e.employee_id AS employee_code,CONCAT(e.first_name,' ',e.last_name) AS full_name,e.position FROM payroll p JOIN employees e ON e.id=p.employee_id WHERE p.employee_id=:employee_id ORDER BY p.pay_period DESC");
     $stmt->execute(['employee_id'=>$employeeId]);
     return $stmt->fetchAll();
 }
 public function payrollRecord(string $id): ?array
 {
    if(!$this->db) throw new RuntimeException('Database unavailable.');
    $stmt=$this->db->prepare("SELECT p.*,e.employee_id AS employee_code,CONCAT(e.first_name,' ',e.last_name) AS full_name,e.position FROM payroll p JOIN employees e ON e.id=p.employee_id WHERE p.id=:id LIMIT 1");
    $stmt->execute(['id'=>$id]);
    $record=$stmt->fetch();
    return $record ?: null;
 }
 public function deletePayroll(string $id): void
 {
  if (!$this->db) throw new RuntimeException('Database unavailable.');
  $stmt = $this->db->prepare('DELETE FROM payroll WHERE id = :id');
  $stmt->execute(['id' => $id]);
  if ($stmt->rowCount() !== 1) throw new RuntimeException('Payroll record was not found.');
 }
 public function archivePayroll(string $id): void
 {
  if(!$this->db) throw new RuntimeException('Database unavailable.');
  $stmt=$this->db->prepare("UPDATE payroll SET status='Archived', updated_at=CURRENT_TIMESTAMP WHERE id=:id AND status <> 'Archived'");
  $stmt->execute(['id'=>$id]);
  if($stmt->rowCount()!==1){$exists=$this->db->prepare('SELECT 1 FROM payroll WHERE id=:id LIMIT 1');$exists->execute(['id'=>$id]);if(!$exists->fetchColumn()) throw new RuntimeException('Payroll record was not found.');}
 }
 public function unarchivePayroll(string $id): void
 {
  if(!$this->db) throw new RuntimeException('Database unavailable.');
  $stmt=$this->db->prepare("UPDATE payroll SET status='Ready', updated_at=CURRENT_TIMESTAMP WHERE id=:id AND status='Archived'");
  $stmt->execute(['id'=>$id]);
  if($stmt->rowCount()!==1){$exists=$this->db->prepare('SELECT 1 FROM payroll WHERE id=:id LIMIT 1');$exists->execute(['id'=>$id]);if(!$exists->fetchColumn()) throw new RuntimeException('Payroll record was not found.');}
 }
 public function createBenefit(array $p): string
    {
        if (!$this->db) {
            throw new RuntimeException('Database unavailable.');
        }

        $id = $this->newUuid();
        $p['id'] = $id;
        $stmt = $this->db->prepare(
            'INSERT INTO benefits (id, employee_id, benefit_name, status, enrolled_on)
             VALUES (:id, :employee_id, :benefit_name, :status, :enrolled_on)'
        );
        $stmt->execute($p);
        return $id;
    }
 public function updateBenefit(string $id,array $p): void
 {
  if(!$this->db) throw new RuntimeException('Database unavailable.');
  $p['id']=$id;
  $s=$this->db->prepare("UPDATE benefits SET employee_id=:employee_id,benefit_name=:benefit_name,status=:status,enrolled_on=:enrolled_on,updated_at=CURRENT_TIMESTAMP WHERE id=:id");
  $s->execute($p);
  if($s->rowCount()===0){$q=$this->db->prepare('SELECT 1 FROM benefits WHERE id=:id');$q->execute(['id'=>$id]);if(!$q->fetchColumn())throw new RuntimeException('Benefit record was not found.');}
 }
 public function deleteBenefit(string $id): void
 {
  if (!$this->db) throw new RuntimeException('Database unavailable.');
  $stmt = $this->db->prepare('DELETE FROM benefits WHERE id = :id');
  $stmt->execute(['id' => $id]);
  if ($stmt->rowCount() !== 1) throw new RuntimeException('Benefit record was not found.');
 }
 public function createTraining(array $p): string
    {
        if (!$this->db) {
            throw new RuntimeException('Database unavailable.');
        }

        $id = $this->newUuid();
        $p['employee_id'] = ($p['employee_id'] ?? '') ?: null;
        $p['id'] = $id;
        $stmt = $this->db->prepare(
            "INSERT INTO training_records
             (id, employee_id, program_name, training_date, facilitator, status)
             VALUES (:id, :employee_id, :program_name, :training_date, :facilitator, :status)"
        );
        $stmt->execute($p);
        return $id;
    }
 public function updateTraining(string $id,array $p): void
 {
  if(!$this->db) throw new RuntimeException('Database unavailable.');
  $p['id']=$id;
  $p['employee_id']=($p['employee_id']??'')?:null;
  $s=$this->db->prepare("UPDATE training_records SET employee_id=:employee_id,program_name=:program_name,training_date=:training_date,facilitator=:facilitator,status=:status,updated_at=CURRENT_TIMESTAMP WHERE id=:id");
  $s->execute($p);
  if($s->rowCount()===0){$q=$this->db->prepare('SELECT 1 FROM training_records WHERE id=:id');$q->execute(['id'=>$id]);if(!$q->fetchColumn())throw new RuntimeException('Training record was not found.');}
 }
 public function deleteTraining(string $id): void
 {
  if (!$this->db) throw new RuntimeException('Database unavailable.');
  $stmt = $this->db->prepare('DELETE FROM training_records WHERE id = :id');
  $stmt->execute(['id' => $id]);
  if ($stmt->rowCount() !== 1) throw new RuntimeException('Training record was not found.');
 }
 public function createDisciplinary(array $p): string
    {
        if (!$this->db) {
            throw new RuntimeException('Database unavailable.');
        }

        $id = $this->newUuid();
        $p['id'] = $id;
        $stmt = $this->db->prepare(
            'INSERT INTO disciplinary_actions
             (id, employee_id, case_date, case_type, status, notes)
             VALUES (:id, :employee_id, :case_date, :case_type, :status, :notes)'
        );
        $stmt->execute($p);
        return $id;
    }
 public function updateDisciplinary(string $id,array $p): void
 {
  if(!$this->db) throw new RuntimeException('Database unavailable.');
  $p['id']=$id;
  $s=$this->db->prepare("UPDATE disciplinary_actions SET employee_id=:employee_id,case_date=:case_date,case_type=:case_type,status=:status,notes=:notes,updated_at=CURRENT_TIMESTAMP WHERE id=:id");
  $s->execute($p);
  if($s->rowCount()===0){$q=$this->db->prepare('SELECT 1 FROM disciplinary_actions WHERE id=:id');$q->execute(['id'=>$id]);if(!$q->fetchColumn())throw new RuntimeException('Case record was not found.');}
 }
 public function deleteDisciplinary(string $id): void
 {
  if (!$this->db) throw new RuntimeException('Database unavailable.');
  $stmt = $this->db->prepare('DELETE FROM disciplinary_actions WHERE id = :id');
  $stmt->execute(['id' => $id]);
  if ($stmt->rowCount() !== 1) throw new RuntimeException('Case record was not found.');
 }
 public function disciplinaryStatus(string $id): ?string
 {
  if (!$this->db) return null;
  $stmt=$this->db->prepare('SELECT status FROM disciplinary_actions WHERE id=:id LIMIT 1');
  $stmt->execute(['id'=>$id]);
  $status=$stmt->fetchColumn();
  return $status===false?null:(string)$status;
 }
 public function credentials(string $employeeId='', string $department=''): array
 {
  if (!$this->db) return [];
  $where='';$params=[];if($employeeId!==''){$where=' WHERE c.employee_id=:employee_id';$params=['employee_id'=>$employeeId];}elseif($department!==''){$where=' WHERE e.department=:department';$params=['department'=>$department];}
  $stmt=$this->db->prepare("SELECT c.*,CASE WHEN c.expiry_date IS NOT NULL AND c.expiry_date<CURRENT_DATE THEN 'Expired' ELSE c.verification_status END AS verification_status,{$this->nameSql('e')} full_name,e.employee_id AS employee_code,e.department,e.position FROM credentials c JOIN employees e ON e.id=c.employee_id{$where} ORDER BY COALESCE(c.expiry_date,'9999-12-31'),e.last_name");
  $stmt->execute($params); return $stmt->fetchAll();
 }
 public function createCredential(array $p): string
 {
  if(!$this->db) throw new RuntimeException('Database unavailable.');
  $id=generateUuid();
  $p['issued_date']=($p['issued_date']??'')?:null;
  $p['expiry_date']=($p['expiry_date']??'')?:null;
  $p['id']=$id;
  $stmt=$this->db->prepare("INSERT INTO credentials(id,employee_id,credential_type,credential_name,issued_date,expiry_date,verification_status,reference_no,notes) VALUES(:id,:employee_id,:credential_type,:credential_name,:issued_date,:expiry_date,:verification_status,:reference_no,:notes)");
  $stmt->execute($p);
  return $id;
 }
 public function updateCredential(string $id,array $p): void
 {
  if(!$this->db) throw new RuntimeException('Database unavailable.');
  $p['issued_date']=($p['issued_date']??'')?:null;
  $p['expiry_date']=($p['expiry_date']??'')?:null;
  $stmt=$this->db->prepare("UPDATE credentials SET credential_type=:credential_type,credential_name=:credential_name,issued_date=:issued_date,expiry_date=:expiry_date,verification_status=:verification_status,reference_no=:reference_no,notes=:notes WHERE id=:id");
  $p['id']=$id; $stmt->execute($p);
  if($stmt->rowCount()===0){$check=$this->db->prepare('SELECT 1 FROM credentials WHERE id=:id');$check->execute(['id'=>$id]);if(!$check->fetchColumn())throw new RuntimeException('Credential record was not found.');}
 }
 public function deleteCredential(string $id): void
 {
  if(!$this->db) throw new RuntimeException('Database unavailable.');
  $stmt=$this->db->prepare('DELETE FROM credentials WHERE id=:id');$stmt->execute(['id'=>$id]);
 }
 public function createPerformanceReview(array $p): string
 {
  if(!$this->db) throw new RuntimeException('Database unavailable.');
  $this->db->beginTransaction();
  try {
   $id=generateUuid();
   $stmt=$this->db->prepare("INSERT INTO performance_reviews(id,employee_id,review_date,rating,status,comments) VALUES(:id,:employee_id,:review_date,:rating,:status,:comments)");
   $stmt->execute(['id'=>$id,'employee_id'=>$p['employee_id'],'review_date'=>$p['review_date'],'rating'=>$p['rating'],'status'=>$p['status'],'comments'=>$p['comments']]);
   foreach (['Student','Peer','Supervisor'] as $type) {
    $text=trim((string)($p['feedback'][$type]['comments']??''));
    $rating=(float)($p['feedback'][$type]['rating']??0);
    if($text!=='' || $rating>0){
     $feedback=$this->db->prepare("INSERT INTO performance_feedback(id,review_id,evaluator_type,rating,comments) VALUES(:id,:review_id,:evaluator_type,:rating,:comments)");
     $feedback->execute(['id'=>generateUuid(),'review_id'=>$id,'evaluator_type'=>$type,'rating'=>$rating,'comments'=>$text]);
    }
   }
   $this->db->commit(); return $id;
  } catch(Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
 }
 public function performanceReviewEmployee(string $reviewId): ?array
 {
  if(!$this->db)return null; $stmt=$this->db->prepare("SELECT p.id,e.id employee_id,e.department FROM performance_reviews p JOIN employees e ON e.id=p.employee_id WHERE p.id=:id LIMIT 1");$stmt->execute(['id'=>$reviewId]);return $stmt->fetch()?:null;
 }
 public function getPerformanceFeedback(string $reviewId): array
 {
  if(!$this->db) return [];
  $stmt=$this->db->prepare('SELECT evaluator_type,rating,comments,created_at FROM performance_feedback WHERE review_id=:review_id ORDER BY CASE evaluator_type WHEN \'Student\' THEN 1 WHEN \'Peer\' THEN 2 WHEN \'Supervisor\' THEN 3 END');
  $stmt->execute(['review_id'=>$reviewId]); return $stmt->fetchAll();
 }
 public function workloadForReview(string $reviewId): array
 {
  if(!$this->db)return[];
  $stmt=$this->db->prepare("SELECT w.teaching_hours,w.administrative_hours,w.other_hours FROM workload_assignments w JOIN performance_reviews p ON p.employee_id=w.employee_id WHERE p.id=:review_id ORDER BY w.school_year DESC LIMIT 1");
  $stmt->execute(['review_id'=>$reviewId]);return $stmt->fetch()?:[];
 }
 public function updatePerformanceAnalysis(string $reviewId,array $analysis): void
 {
  if(!$this->db) throw new RuntimeException('Database unavailable.');
  $stmt=$this->db->prepare('UPDATE performance_reviews SET ai_summary=:ai_summary,ai_sentiment=:ai_sentiment,burnout_risk=:burnout_risk,status=CASE WHEN status=\'Draft\' THEN \'Completed\' ELSE status END,updated_at=CURRENT_TIMESTAMP WHERE id=:id');
  $stmt->execute(['ai_summary'=>substr((string)$analysis['summary'],0,4000),'ai_sentiment'=>$analysis['sentiment'],'burnout_risk'=>$analysis['workload_concern'],'id'=>$reviewId]);
  if($stmt->rowCount()===0){$check=$this->db->prepare('SELECT 1 FROM performance_reviews WHERE id=:id');$check->execute(['id'=>$reviewId]);if(!$check->fetchColumn())throw new RuntimeException('Performance review was not found.');}
 }
 public function workloadRiskSummary(bool $privileged=true,string $employeeId='',string $department=''): array
 {
  if(!$this->db) return [];
  $where=$privileged?'':($department!==''?' WHERE e.department=:department':' WHERE w.employee_id=:employee_id');$params=$privileged?[]:($department!==''?['department'=>$department]:['employee_id'=>$employeeId]);
  $sql="SELECT w.employee_id,{$this->nameSql('e')} full_name,e.employee_id AS employee_code,e.department,(w.teaching_hours+w.administrative_hours+w.other_hours) total_hours,CASE WHEN (w.teaching_hours+w.administrative_hours+w.other_hours)>=45 THEN 'High' WHEN (w.teaching_hours+w.administrative_hours+w.other_hours)>=35 THEN 'Moderate' ELSE 'Low' END workload_risk FROM workload_assignments w JOIN employees e ON e.id=w.employee_id{$where} ORDER BY total_hours DESC";
  $stmt=$this->db->prepare($sql);$stmt->execute($params);return $stmt->fetchAll();
 }
 private function newUuid(): string
 {
  return generateUuid();
 }

 public function auditRecent(int $limit=10, string $department=''): array
 {
  if(!$this->db)return[];
  $limit=max(1,min($limit,50));

  $where = '';
  $params = [];
  if ($department !== '') {
   $where = ' WHERE e.department = :department';
   $params['department'] = $department;
  }

    $sql = "SELECT a.action,a.entity_type,a.entity_id,a.created_at,COALESCE({$this->nameSql('e')},'System') actor,COALESCE(e.role,'System') actor_role
          FROM audit_logs a
          LEFT JOIN employees e ON e.id=a.user_id
          {$where}
          ORDER BY a.created_at DESC
          LIMIT :limit";
  $stmt=$this->db->prepare($sql);
  foreach($params as $key=>$value)$stmt->bindValue(':'.$key,$value,PDO::PARAM_STR);
  $stmt->bindValue(':limit',$limit,PDO::PARAM_INT);
  $stmt->execute();
  return array_map(fn($r)=>array_merge($r,['timestamp'=>date('F j, Y H:i',strtotime($r['created_at']))]),$stmt->fetchAll());
 }

 public function hr2Departments(): array
 {
  if(!$this->db) return [];
  try{
   $stmt=$this->db->query("SELECT DISTINCT department FROM employees WHERE TRIM(COALESCE(department,''))<>'' ORDER BY department");
   return array_values(array_filter(array_map(static fn(array $row): string => (string)($row['department'] ?? ''),$stmt->fetchAll())));
  }catch(Throwable $e){
   error_log('HR II departments load failed: '.$e->getMessage());
   return [];
  }
 }

 public function hr2AttendanceMonitoring(string $date, string $department=''): array
 {
  $empty=[
   'date'=>$date,
   'department'=>$department,
   'records'=>[],
   'totals'=>['present'=>0,'late'=>0,'absent'=>0,'total'=>0,'rate'=>0.0],
   'weekly'=>[],
   'weekly_max'=>0,
  ];
  $dt=DateTimeImmutable::createFromFormat('!Y-m-d',$date);
  if(!$dt || $dt->format('Y-m-d')!==$date){$date=date('Y-m-d');$dt=new DateTimeImmutable('today');$empty['date']=$date;}
  if(!$this->db) return $empty;
  try{
   $params=['date'=>$date];
   $departmentSql='';
   if($department!==''){$departmentSql=' AND e.department=:department';$params['department']=$department;}
   $stmt=$this->db->prepare("SELECT a.id,a.attendance_date,a.status,a.minutes_late,a.check_in,a.check_out,{$this->nameSql('e')} full_name,e.employee_id AS employee_code,e.department
    FROM attendance a JOIN employees e ON e.id=a.employee_id
    WHERE a.attendance_date=:date{$departmentSql}
    ORDER BY CASE a.status WHEN 'Late' THEN 0 WHEN 'Absent' THEN 1 ELSE 2 END,e.last_name,e.first_name");
   $stmt->execute($params);
   $records=$stmt->fetchAll();
   $totals=['present'=>0,'late'=>0,'absent'=>0,'total'=>count($records),'rate'=>0.0];
   foreach($records as &$record){
    $status=(string)($record['status']??'');
    if($status==='Present')$totals['present']++;
    elseif($status==='Late')$totals['late']++;
    elseif($status==='Absent')$totals['absent']++;
    if(!empty($record['check_in']))$record['check_in']=substr((string)$record['check_in'],0,5);
    if(!empty($record['check_out']))$record['check_out']=substr((string)$record['check_out'],0,5);
   }
   unset($record);
   $totals['rate']=$totals['total']>0?round(($totals['present']+$totals['late'])/$totals['total']*100,1):0.0;

   $start=$dt->modify('-6 days');
   $weekParams=['start'=>$start->format('Y-m-d'),'end'=>$dt->format('Y-m-d')];
   $weekDepartmentSql='';
   if($department!==''){$weekDepartmentSql=' AND e.department=:department';$weekParams['department']=$department;}
   $stmt=$this->db->prepare("SELECT a.attendance_date,
     COALESCE(SUM(CASE WHEN a.status='Present' THEN 1 ELSE 0 END),0) AS present,
     COALESCE(SUM(CASE WHEN a.status='Late' THEN 1 ELSE 0 END),0) AS late,
     COALESCE(SUM(CASE WHEN a.status='Absent' THEN 1 ELSE 0 END),0) AS absent
    FROM attendance a JOIN employees e ON e.id=a.employee_id
    WHERE a.attendance_date>=:start AND a.attendance_date<=:end{$weekDepartmentSql}
    GROUP BY a.attendance_date ORDER BY a.attendance_date");
   $stmt->execute($weekParams);
   $byDate=[];
   foreach($stmt->fetchAll() as $row)$byDate[(string)$row['attendance_date']]=$row;
   $weekly=[];
   $weeklyMax=0;
   for($offset=0;$offset<7;$offset++){
    $day=$start->modify('+'.$offset.' days');
    $key=$day->format('Y-m-d');
    $row=$byDate[$key]??[];
    $present=(int)($row['present']??0);
    $late=(int)($row['late']??0);
    $absent=(int)($row['absent']??0);
    $total=$present+$late+$absent;
    $weeklyMax=max($weeklyMax,$present,$late,$absent);
    $weekly[]=[
     'date'=>$key,
     'label'=>$day->format('D'),
     'label_full'=>$day->format('M j'),
     'present'=>$present,
     'late'=>$late,
     'absent'=>$absent,
     'total'=>$total,
     'rate'=>$total>0?round(($present+$late)/$total*100,1):0.0,
     'is_selected'=>$key===$date,
    ];
   }
   return ['date'=>$date,'department'=>$department,'records'=>$records,'totals'=>$totals,'weekly'=>$weekly,'weekly_max'=>$weeklyMax];
  }catch(Throwable $e){
   error_log('HR II attendance load failed: '.$e->getMessage());
   return $empty;
  }
 }

 public function hr2LeaveOvertime(): array
 {
  $result=[
   'leave_counts'=>['Pending'=>0,'Approved'=>0,'Rejected'=>0],
   'leave_requests'=>[],
   'overtime_counts'=>['Pending'=>0,'Approved'=>0,'Rejected'=>0],
   'overtime_requests'=>[],
   'approved_overtime_hours'=>0.0,
  ];
  if(!$this->db) return $result;
  try{
   $stmt=$this->db->query("SELECT status,COUNT(*) total FROM leave_requests GROUP BY status");
   foreach($stmt->fetchAll() as $row){
    $status=(string)($row['status']??'');
    if(array_key_exists($status,$result['leave_counts']))$result['leave_counts'][$status]=(int)$row['total'];
   }
   $stmt=$this->db->query("SELECT l.id,l.employee_id,l.leave_type,l.start_date,l.end_date,l.reason,l.status,l.created_at,l.updated_at,
     {$this->nameSql('e')} full_name,e.employee_id AS employee_code,e.department
    FROM leave_requests l JOIN employees e ON e.id=l.employee_id
    ORDER BY CASE l.status WHEN 'Pending' THEN 0 ELSE 1 END,l.created_at DESC");
   $result['leave_requests']=$stmt->fetchAll();
  }catch(Throwable $e){
   error_log('HR II leave load failed: '.$e->getMessage());
  }
  try{
   $stmt=$this->db->query("SELECT status,COUNT(*) total FROM overtime_requests GROUP BY status");
   foreach($stmt->fetchAll() as $row){
    $status=(string)($row['status']??'');
    if(array_key_exists($status,$result['overtime_counts']))$result['overtime_counts'][$status]=(int)$row['total'];
   }
   $stmt=$this->db->query("SELECT o.id,o.employee_id,o.overtime_date,o.hours,o.reason,o.status,o.created_at,o.updated_at,
     {$this->nameSql('e')} full_name,e.employee_id AS employee_code,e.department
    FROM overtime_requests o JOIN employees e ON e.id=o.employee_id
    ORDER BY CASE o.status WHEN 'Pending' THEN 0 ELSE 1 END,o.overtime_date DESC,o.created_at DESC");
   $result['overtime_requests']=$stmt->fetchAll();
   $stmt=$this->db->query("SELECT COALESCE(SUM(hours),0) FROM overtime_requests WHERE status='Approved'");
   $result['approved_overtime_hours']=round((float)$stmt->fetchColumn(),2);
  }catch(Throwable $e){
   error_log('HR II overtime load failed: '.$e->getMessage());
  }
  return $result;
 }

 public function hr2PayrollMonitoring(): array
 {
  $empty=[
   'has_records'=>false,
   'current_period'=>null,
   'current_period_label'=>'No payroll records',
   'summary'=>[
    'basic_salary'=>0.0,
    'overtime_pay'=>0.0,
    'holiday_pay'=>0.0,
    'allowances'=>0.0,
    'deductions'=>0.0,
    'gross_salary'=>0.0,
    'net_salary'=>0.0,
   ],
   'status_counts'=>[],
   'current_records'=>[],
   'history'=>[],
   'total_records'=>0,
   'overtime_multiplier'=>1.25,
   'standard_monthly_hours'=>176,
  ];
  if(!$this->db) return $empty;
  try{
   $records=$this->payrollRecords();
  }catch(Throwable $e){
   error_log('HR II payroll load failed: '.$e->getMessage());
   return $empty;
  }
  if(!$records) return $empty;

  $approvedOvertime=[];
  try{
   $stmt=$this->db->query("SELECT employee_id,TO_CHAR(overtime_date,'YYYY-MM') AS period_month,COALESCE(SUM(hours),0) AS total_hours
    FROM overtime_requests WHERE status='Approved'
    GROUP BY employee_id,TO_CHAR(overtime_date,'YYYY-MM')");
   foreach($stmt->fetchAll() as $row){
    $approvedOvertime[(string)$row['employee_id'].'|'.(string)$row['period_month']]=(float)$row['total_hours'];
   }
  }catch(Throwable $e){
   error_log('HR II payroll overtime load failed: '.$e->getMessage());
  }

  $byPeriod=[];
  foreach($records as $record){
   $period=substr((string)($record['pay_period']??''),0,10);
   if($period==='')continue;
   $byPeriod[$period][]=$record;
  }
  if(!$byPeriod) return $empty;
  krsort($byPeriod);

  $currentPeriod=null;
  foreach($byPeriod as $period=>$rows){
   foreach($rows as $row){
    if((string)($row['status']??'')!=='Archived'){$currentPeriod=(string)$period;break 2;}
   }
  }
  if($currentPeriod===null){$periods=array_keys($byPeriod);$currentPeriod=(string)($periods[0]??'');}

  $buildRows=function(array $rows,string $period) use ($approvedOvertime): array {
   $monthKey=substr($period,0,7);
   $built=[];
   foreach($rows as $row){
    if((string)($row['status']??'')==='Archived')continue;
    $employeeId=(string)($row['employee_id']??'');
    $basic=(float)($row['basic_salary']??0);
    $deductions=(float)($row['deductions']??0);
    $overtimeHours=(float)($approvedOvertime[$employeeId.'|'.$monthKey]??0);
    $hourlyRate=$basic>0?$basic/176:0.0;
    $overtimePay=round($overtimeHours*$hourlyRate*1.25,2);
    $holidayPay=0.0;
    $allowances=0.0;
    $gross=round($basic+$overtimePay+$holidayPay+$allowances,2);
    $net=round($gross-$deductions,2);
    $built[]=array_merge($row,[
     'basic_salary'=>(float)$row['basic_salary'],
     'deductions'=>$deductions,
     'overtime_hours'=>$overtimeHours,
     'overtime_pay'=>$overtimePay,
     'holiday_pay'=>$holidayPay,
     'allowances'=>$allowances,
     'gross_salary'=>$gross,
     'estimated_net_salary'=>$net,
    ]);
   }
   return $built;
  };

  $emptyTotals=$empty['summary'];
  $summarize=static function(array $rows) use ($emptyTotals): array {
   $totals=$emptyTotals;
   foreach($rows as $row){
    $totals['basic_salary']+=(float)$row['basic_salary'];
    $totals['overtime_pay']+=(float)$row['overtime_pay'];
    $totals['holiday_pay']+=(float)$row['holiday_pay'];
    $totals['allowances']+=(float)$row['allowances'];
    $totals['deductions']+=(float)$row['deductions'];
    $totals['gross_salary']+=(float)$row['gross_salary'];
    $totals['net_salary']+=(float)$row['estimated_net_salary'];
   }
   return array_map(static fn(float $value): float => round($value,2),$totals);
  };

  $periodLabel=static function(string $period): string {
   $parsed=DateTimeImmutable::createFromFormat('!Y-m-d',$period);
   return $parsed?$parsed->format('F Y'):$period;
  };

  $currentRows=$buildRows($byPeriod[$currentPeriod]??[],$currentPeriod);
  $statusCounts=[];
  foreach($currentRows as $row){
   $status=(string)($row['status']??'Ready');
   $statusCounts[$status]=($statusCounts[$status]??0)+1;
  }

  $history=[];
  foreach($byPeriod as $period=>$rows){
   $periodRows=$buildRows($rows,(string)$period);
   if(!$periodRows)continue;
   $totals=$summarize($periodRows);
   $statuses=array_values(array_unique(array_map(static fn(array $row): string => (string)($row['status']??'Ready'),$periodRows)));
   $history[]=[
    'period'=>(string)$period,
    'label'=>$periodLabel((string)$period),
    'records'=>count($periodRows),
    'employee_count'=>count(array_unique(array_map(static fn(array $row): string => (string)($row['employee_id']??''),$periodRows))),
    'basic_salary'=>$totals['basic_salary'],
    'overtime_pay'=>$totals['overtime_pay'],
    'deductions'=>$totals['deductions'],
    'gross_salary'=>$totals['gross_salary'],
    'net_salary'=>$totals['net_salary'],
    'statuses'=>$statuses,
    'status_label'=>count($statuses)===1?$statuses[0]:'Mixed',
   ];
  }

  return [
   'has_records'=>true,
   'current_period'=>$currentPeriod,
   'current_period_label'=>$periodLabel((string)$currentPeriod),
   'summary'=>$summarize($currentRows),
   'status_counts'=>$statusCounts,
   'current_records'=>$currentRows,
   'history'=>array_slice($history,0,6),
   'total_records'=>count($records),
   'overtime_multiplier'=>1.25,
   'standard_monthly_hours'=>176,
  ];
 }

 public function hr2PayrollOverview(): array
 {
  $payroll=$this->hr2PayrollMonitoring();
  return [
   'current_period'=>$payroll['current_period'] ?? null,
   'current_period_label'=>$payroll['current_period_label'] ?? 'No payroll records',
   'gross_salary'=>(float)($payroll['summary']['gross_salary'] ?? 0),
   'gross_label'=>formatMoney($payroll['summary']['gross_salary'] ?? 0),
   'net_salary'=>(float)($payroll['summary']['net_salary'] ?? 0),
   'status_counts'=>$payroll['status_counts'] ?? [],
  ];
 }

 public function hr2RecentActivities(int $limit=12): array
 {
  if(!$this->db) return [];
  $limit=max(1,min($limit,30));
  try{
   $stmt=$this->db->prepare("SELECT a.action,a.entity_type,a.entity_id,a.metadata_json,a.created_at,
     COALESCE({$this->nameSql('e')},'System') actor,COALESCE(e.role,'System') actor_role
    FROM audit_logs a LEFT JOIN employees e ON e.id=a.user_id
    WHERE a.entity_type IN ('attendance','leave_request','overtime_request','payroll')
    ORDER BY a.created_at DESC LIMIT :limit");
   $stmt->bindValue(':limit',$limit,PDO::PARAM_INT);
   $stmt->execute();
   return array_map(static function(array $row): array {
    $metadata=[];
    if(!empty($row['metadata_json'])){
     $decoded=json_decode((string)$row['metadata_json'],true);
     if(is_array($decoded))$metadata=$decoded;
    }
    unset($row['metadata_json']);
    $row['metadata']=$metadata;
    $row['timestamp']=date('M j, Y g:i A',strtotime((string)($row['created_at']??'now')));
    return $row;
   },$stmt->fetchAll());
  }catch(Throwable $e){
   error_log('HR II activities load failed: '.$e->getMessage());
   return [];
  }
 }

}
