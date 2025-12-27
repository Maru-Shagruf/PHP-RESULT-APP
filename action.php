<?php
require_once 'functions.php';
require_once 'vendor/autoload.php';
use Dompdf\Dompdf;

function go($url){ header("Location: $url"); exit; }

// ---------- LOGIN ----------
if(isset($_GET['action']) && $_GET['action']=='login'){
    $email = trim($_POST['email']??'');
    $pass = trim($_POST['password']??'');
    if($email=='' || $pass==''){ flash('All fields required','danger'); go('index.php?page=login'); }
    $q = $conn->prepare("SELECT * FROM users WHERE email=? LIMIT 1");
    $q->bind_param('s',$email); $q->execute(); $res=$q->get_result();
    $user = $res->fetch_assoc();
    if(!$user || hash('sha256', $pass)!=$user['password']) {
        flash('Invalid login','danger'); go('index.php?page=login');
    }
    session_regenerate_id(true);
    $_SESSION['uid'] = $user['id'];
    $_SESSION['admin'] = ($user['is_admin']==1);
    flash('Welcome, '.$user['name']);
    go('index.php');
}

// ---------- REGISTER ----------
if(isset($_GET['action']) && $_GET['action']=='register'){
    $name = trim($_POST['name']??'');
    $email = trim($_POST['email']??'');
    $pass = trim($_POST['password']??'');
    if($name==''||$email==''||$pass==''){flash('All fields required','danger'); go('index.php?page=register');}
    $check = $conn->prepare("SELECT id FROM users WHERE email=?");
    $check->bind_param('s',$email); $check->execute(); $res=$check->get_result();
    if($res->num_rows>0){flash('Email already registered','danger'); go('index.php?page=register');}
    $pw = hash('sha256',$pass);
    $ins = $conn->prepare("INSERT INTO users (name,email,password) VALUES (?,?,?)");
    $ins->bind_param('sss',$name,$email,$pw); $ins->execute();
    flash('Registered! You may login.','success'); go('index.php?page=login');
}

// ---------- LOGOUT ----------
if(isset($_GET['action']) && $_GET['action']=='logout'){
    session_destroy(); go('index.php?page=login');
}

// ---------- SAVE NEW RESULT ----------
if(isset($_GET['action']) && $_GET['action']=='save'){
    require_login();
    $name = trim($_POST['name']??'');
    $roll = trim($_POST['roll_no']??'');
    $class = trim($_POST['class']??'');
    $division = trim($_POST['division']??'');
    $subjects = $_POST['subjects']??[];
    $calc_type = $_POST['calc_type']??'percent';
    if($name==''||$roll==''||$class==''||$division==''){ flash('Student info required','danger'); go('index.php?page=new'); }
    if(!$subjects || !is_array($subjects)) { flash('Add at least one subject','danger'); go('index.php?page=new'); }
    foreach($subjects as $s){
        if(trim($s['name'])==''||!is_numeric($s['max'])||!is_numeric($s['marks'])){flash('Enter valid subject details','danger'); go('index.php?page=new');}
    }
    $grade_map = default_grade_map();
    if($calc_type == 'percent'){
        $p = calculate_percentage($subjects);
        $grade_arr = grade_from_percent($p, default_thresholds());
        $summary = json_encode(['total'=>array_sum(array_column($subjects,'marks')).'/'.array_sum(array_column($subjects,'max')), 'percentage'=>number_format($p,2), 'grade'=>$grade_arr[0]]);
    }
    else {
        $sgpa = calculate_sgpa($subjects,$grade_map);
        $p = $sgpa*10;
        $grade_arr = grade_from_percent($p, default_thresholds());
        $summary = json_encode(['total'=>array_sum(array_column($subjects,'marks')).'/'.array_sum(array_column($subjects,'max')),'sgpa'=>number_format($sgpa,2),'grade'=>$grade_arr[0]]);
    }
    $ins = $conn->prepare("INSERT INTO students (name,roll_no,class,division,result_summary) VALUES (?,?,?,?,?)");
    $ins->bind_param('sssss',$name,$roll,$class,$division,$summary); $ins->execute();
    $student_id = $conn->insert_id;
    $ins_sub = $conn->prepare("INSERT INTO subjects (student_id,subject_name,max_marks,marks_obtained,credits,percent) VALUES (?,?,?,?,?,?)");
    foreach($subjects as $s){
        $percent = $s['max']?($s['marks']/$s['max']*100):0;
        $cr = $s['cred']!==""?floatval($s['cred']):null;
        $ins_sub->bind_param('isidds',$student_id,$s['name'],$s['max'],$s['marks'],$cr,$percent);
        $ins_sub->execute();
    }
    flash('Saved!','success'); go('index.php?page=list');
}

// ---------- EDIT RESULT ----------
if(isset($_GET['action']) && $_GET['action']=='edit'){
    require_login();
    $id = intval($_GET['id']??0);
    $name = trim($_POST['name']??'');
    $roll = trim($_POST['roll_no']??'');
    $class = trim($_POST['class']??'');
    $division = trim($_POST['division']??'');
    $subjects = $_POST['subjects']??[];
    $calc_type = $_POST['calc_type']??'percent';
    if($name==''||$roll==''||$class==''||$division==''){ flash('Student info required','danger'); go("index.php?page=edit&id=$id"); }
    if(!$subjects || !is_array($subjects)) { flash('Add at least one subject','danger'); go("index.php?page=edit&id=$id"); }
    $grade_map = default_grade_map();
    if($calc_type == 'percent'){
        $p = calculate_percentage($subjects);
        $grade_arr = grade_from_percent($p, default_thresholds());
        $summary = json_encode(['total'=>array_sum(array_column($subjects,'marks')).'/'.array_sum(array_column($subjects,'max')), 'percentage'=>number_format($p,2), 'grade'=>$grade_arr[0]]);
    }
    else {
        $sgpa = calculate_sgpa($subjects,$grade_map);
        $p = $sgpa*10;
        $grade_arr = grade_from_percent($p, default_thresholds());
        $summary = json_encode(['total'=>array_sum(array_column($subjects,'marks')).'/'.array_sum(array_column($subjects,'max')),'sgpa'=>number_format($sgpa,2),'grade'=>$grade_arr[0]]);
    }
    $up = $conn->prepare("UPDATE students SET name=?,roll_no=?,class=?,division=?,result_summary=? WHERE id=?");
    $up->bind_param('sssssi',$name,$roll,$class,$division,$summary,$id); $up->execute();
    $conn->query("DELETE FROM subjects WHERE student_id=$id");
    $ins_sub = $conn->prepare("INSERT INTO subjects (student_id,subject_name,max_marks,marks_obtained,credits,percent) VALUES (?,?,?,?,?,?)");
    foreach($subjects as $s){
        $percent = $s['max']?($s['marks']/$s['max']*100):0;
        $cr = $s['cred']!==""?floatval($s['cred']):null;
        $ins_sub->bind_param('isidds',$id,$s['name'],$s['max'],$s['marks'],$cr,$percent);
        $ins_sub->execute();
    }
    flash('Updated!','success'); go('index.php?page=list');
}

// ---------- DELETE STUDENT ----------
if(isset($_GET['action']) && $_GET['action']=='delete'){
    require_login();
    $id = intval($_GET['id']??0);
    $conn->query("DELETE FROM students WHERE id=$id");
    flash('Deleted!','success'); go('index.php?page=list');
}

// ---------- PDF ACTION ----------
if(isset($_GET['action']) && $_GET['action']=='pdf'){
    require_login();
    $id = intval($_GET['id'] ?? 0);
    $sq = $conn->prepare("SELECT * FROM students WHERE id=? LIMIT 1");
    $sq->bind_param("i", $id); $sq->execute(); $student=$sq->get_result()->fetch_assoc();
    if(!$student){
        flash('Student not found','danger');
        go("index.php?page=list");
    }
    $subq = $conn->prepare("SELECT * FROM subjects WHERE student_id=?");
    $subq->bind_param("i",$id); $subq->execute();
    $subs = $subq->get_result()->fetch_all(MYSQLI_ASSOC);
    ob_start();
    ?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Report Card</title>
  <style>
    body { font-family:'Poppins',Arial,sans-serif; }
    .pdf-header { background:linear-gradient(100deg,#7b2ff2,#f357a8);color:#fff; text-align:center; padding:24px 0;}
    .pdf-info { background:#a52a2a; padding:14px 22px; border-radius:14px; display:inline-block; margin-bottom:18px; font-size:1.15em; }
    .pdf-card { background:#a52a2a; border-radius:18px; padding:24px; margin:16px; text-align:left;}
    .pdf-table{ width:100%; border-collapse:collapse; margin:24px 0;}
    .pdf-table th, .pdf-table td { padding:12px 8px; border-bottom:1px solid #ddd;}
  </style>
</head>
<body>
  <div class="pdf-header">
    <h2>Student Report Card</h2>
    <div class="pdf-info">
      <b>Name:</b> <?=htmlspecialchars($student['name'])?><br>
      <b>Roll No:</b> <?=htmlspecialchars($student['roll_no'])?><br>
      <b>Class:</b> <?=htmlspecialchars($student['class'])?> &nbsp;
      <b>Division:</b> <?=htmlspecialchars($student['division'])?><br>
      <b>Date:</b> <?=date('d M Y')?><br>
    </div>
  </div>
  <div class="pdf-card">
    <table class="pdf-table">
      <thead>
        <tr>
          <th>Subject</th><th>Max</th><th>Marks</th><th>%</th><th>Credits</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($subs as $s): ?>
        <tr>
          <td><?=htmlspecialchars($s['subject_name'])?></td>
          <td><?=htmlspecialchars($s['max_marks'])?></td>
          <td><?=htmlspecialchars($s['marks_obtained'])?></td>
          <td><?=number_format($s['percent'],2)?></td>
          <td><?=htmlspecialchars($s['credits'])?></td>
        </tr>
        <?php endforeach;?>
      </tbody>
    </table>
    <?php $sum = json_decode($student['result_summary'],true); ?>
    <b>Total:</b> <?=htmlspecialchars($sum['total']??'-')?><br>
    <?php if(isset($sum['percentage'])): ?>
      <b>Percentage:</b> <?=htmlspecialchars($sum['percentage'])?>%
    <?php elseif(isset($sum['sgpa'])): ?>
      <b>SGPA:</b> <?=htmlspecialchars($sum['sgpa'])?>
    <?php endif; ?>
    <br>
    <b>Grade:</b> <?=htmlspecialchars($sum['grade']??'-')?>
  </div>
</body>
</html>
    <?php
    $html = ob_get_clean();

    $dompdf = new Dompdf();
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4','portrait');
    $dompdf->render();
    $filename = preg_replace('/\s+/','_', $student['name'].'_'.$student['roll_no'].'_'.$student['class'].'_'.$student['division']).'.pdf';
    file_put_contents('reports/'.$filename, $dompdf->output());
    $dompdf->stream($filename, ['Attachment'=>1]);
    exit;
}

// ---------- CATCH UNKNOWN ----------
flash('Unknown action','danger'); go('index.php');
?>
