<?php
require_once 'functions.php';
$page = $_GET['page'] ?? 'dashboard';
require_once 'vendor/autoload.php'; // for Dompdf PDF
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Student Result App</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
  <link href="https://fonts.googleapis.com/css?family=Poppins:400,600&display=swap" rel="stylesheet">
  <style>
    .subject-row-remove{ color:#d63031; cursor:pointer; font-size:1.3em;}
  </style>
</head>
<body>
  <div class="container mt-4">
    <?php show_flash(); ?>
    <div class="card">
      <div class="gradient-header d-flex align-items-center">
        <div>
          <h3>Student Report Cards</h3>
          <small>Modern, dynamic & printable</small>
        </div>
        <div class="ms-auto">
        <?php if(is_logged_in()): ?>
          <a href="action.php?action=logout" class="btn btn-light btn-sm">Logout</a>
        <?php else: ?>
          <a href="index.php?page=login" class="btn btn-light btn-sm">Login</a>
        <?php endif; ?>
        </div>
      </div>
      <div class="card-body">
        <?php
        if($page==='dashboard'){
          $result = $conn->query("SELECT COUNT(*) as n FROM students");
          $scnt = ($result)? intval($result->fetch_assoc()['n']) : 0;
          $pcnt = is_dir('reports')? count(glob('reports/*.pdf')) : 0;
          ?>
          <div class="row text-center mb-5">
            <div class="col animated-counter"><?=$scnt?><div>Total Students</div></div>
            <div class="col animated-counter"><?=$pcnt?><div>PDFs Generated</div></div>
          </div>
          <a class="btn btn-primary mb-2" href="index.php?page=new">&#43; Add New Result</a>
          <a class="btn btn-outline-primary mb-2" href="index.php?page=list">View Results</a>
          <?php
        }
        elseif($page==='login'){
          ?>
          <form method="post" action="action.php?action=login" class="m-auto" style="max-width:350px">
            <h5>Login</h5>
            <input type="email" name="email" placeholder="Email" class="form-control mb-2" required>
            <input type="password" name="password" placeholder="Password" class="form-control mb-2" required>
            <button class="btn btn-primary w-100" type="submit">Login</button>
            <div class="mt-2 text-center">
              <a href="index.php?page=register">No account? Register</a>
            </div>
          </form>
          <?php
        }
        elseif($page==='register'){
          ?>
          <form method="post" action="action.php?action=register" class="m-auto" style="max-width:350px">
            <h5>Register</h5>
            <input type="text" name="name" placeholder="Name" class="form-control mb-2" required>
            <input type="email" name="email" placeholder="Email" class="form-control mb-2" required>
            <input type="password" name="password" placeholder="Password" class="form-control mb-2" required>
            <button class="btn btn-primary w-100" type="submit">Register</button>
          </form>
          <?php
        }
        elseif($page==='list'){
          require_login();
          $q = $conn->query("SELECT * FROM students ORDER BY created_at DESC");
          ?>
          <h5 class="mb-3">Results List</h5>
          <input class="form-control mb-3" id="search" placeholder="Search by Name or Roll">
          <div class="table-responsive">
            <table class="table align-middle table-bordered" id="studentTable">
              <thead><tr>
                <th>Name</th><th>Roll</th><th>Class</th><th>Division</th><th>Summary</th>
                <th>Actions</th>
              </tr></thead><tbody>
              <?php while($s = $q->fetch_assoc()): 
                $sum = @json_decode($s['result_summary'],true);
                ?>
                <tr>
                  <td><?=e($s['name'])?></td>
                  <td><?=e($s['roll_no'])?></td>
                  <td><?=e($s['class'])?></td>
                  <td><?=e($s['division'])?></td>
                  <td>
                    <?php if($sum): ?>
                      <?=e($sum['total']??'-')?>,
                      <?php if(isset($sum['percentage'])): ?>
                        <?=e($sum['percentage'])?>%
                      <?php elseif(isset($sum['sgpa'])): ?>
                        SGPA: <?=e($sum['sgpa'])?>
                      <?php else: ?>
                        -
                      <?php endif;?>
                      , <?=e($sum['grade']??'-')?>
                    <?php endif;?>
                  </td>
                  <td>
                    <a href="index.php?page=view&id=<?=$s['id']?>" class="btn btn-sm btn-secondary">View</a>
                    <a href="index.php?page=edit&id=<?=$s['id']?>" class="btn btn-sm btn-info">Edit</a>
                    <a href="action.php?action=delete&id=<?=$s['id']?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete?')">Del</a>
                    <a href="action.php?action=pdf&id=<?=$s['id']?>" class="btn btn-sm btn-success">PDF</a>
                  </td>
                </tr>
              <?php endwhile;?>
              </tbody>
            </table>
          </div>
          <script>
          document.getElementById('search').addEventListener('input', function(){
            let v = this.value.toLowerCase();
            document.querySelectorAll('#studentTable tbody tr').forEach(function(r){
              r.style.display = r.textContent.toLowerCase().includes(v)?'':'none';
            });
          },false);
          </script>
          <?php
        }
        elseif($page==='view'){
          require_login();
          $id = intval($_GET['id']??0);
          $sq = $conn->prepare("SELECT * FROM students WHERE id=? LIMIT 1");
          $sq->bind_param("i",$id); $sq->execute(); $res=$sq->get_result();
          $student = $res->fetch_assoc();
          if(!$student){ echo "<div class='alert alert-danger'>Not found</div>"; }
          else {
            $subq = $conn->prepare("SELECT * FROM subjects WHERE student_id=?");
            $subq->bind_param("i",$id); $subq->execute();
            $subs = $subq->get_result()->fetch_all(MYSQLI_ASSOC);
            $sum = @json_decode($student['result_summary'],true);
            ?>
            <div class="mb-2">
              <strong>Name:</strong> <?=e($student['name'])?> |
              <strong>Roll:</strong> <?=e($student['roll_no'])?> |
              <strong>Class:</strong> <?=e($student['class'])?> |
              <strong>Division:</strong> <?=e($student['division'])?>
              <br>
              <strong>Total:</strong> <?=e($sum['total']??'-')?> |
              <?php if(isset($sum['percentage'])): ?>
                <strong>Percentage:</strong> <?=e($sum['percentage'])?>%
              <?php elseif(isset($sum['sgpa'])): ?>
                <strong>SGPA:</strong> <?=e($sum['sgpa'])?>
              <?php else: ?>
                <strong>Score:</strong> -
              <?php endif; ?>
              |
              <strong>Grade:</strong>
              <span class="badge badge-pill <?=e(
                ($sum['grade']??'')=='First'?'badge-first':
                (($sum['grade']??'')=='Second'?'badge-second':
                  (($sum['grade']??'')=='Third'?'badge-third':'badge-fail')
                )
              )?>"><?=e($sum['grade']??'-')?></span>
            </div>
            <table class="table table-bordered">
              <thead><tr><th>Subject</th><th>Max</th><th>Marks</th><th>Percent</th><th>Credits</th></tr></thead>
              <tbody>
                <?php foreach($subs as $s): ?>
                  <tr>
                    <td><?=e($s['subject_name'])?></td>
                    <td><?=e($s['max_marks'])?></td>
                    <td><?=e($s['marks_obtained'])?></td>
                    <td><?=e(number_format($s['percent'],2))?></td>
                    <td><?=e($s['credits'])?></td>
                  </tr>
                <?php endforeach;?>
              </tbody>
            </table>
            <a href="action.php?action=pdf&id=<?=$student['id']?>" class="btn btn-success">Download PDF</a>
            <?php
          }
        }
        elseif($page==='new'||$page==='edit'){
          require_login();
          if($page==='edit'){
            $id = intval($_GET['id']??0); $editMode=true;
            $sq = $conn->prepare("SELECT * FROM students WHERE id=? LIMIT 1");
            $sq->bind_param("i",$id); $sq->execute(); $res=$sq->get_result();
            $student = $res->fetch_assoc();
            $subq = $conn->prepare("SELECT * FROM subjects WHERE student_id=?");
            $subq->bind_param("i",$id); $subq->execute();
            $subs = $subq->get_result()->fetch_all(MYSQLI_ASSOC);
          } else {
            $student = ['id'=>'','name'=>'','roll_no'=>'','class'=>'','division'=>''];
            $subs = [];
            $editMode = false;
          }
          ?>
          <form method="post" action="action.php?action=<?=($editMode?'edit&id='.$student['id']:'save')?>">
            <h5><?=($editMode?'Edit':'Add')?> Result</h5>
            <div class="row mb-3">
              <div class="col"><input type="text" name="name" value="<?=e($student['name'])?>" required class="form-control" placeholder="Name"></div>
              <div class="col"><input type="text" name="roll_no" value="<?=e($student['roll_no'])?>" required class="form-control" placeholder="Roll No"></div>
              <div class="col"><input type="text" name="class" value="<?=e($student['class'])?>" required class="form-control" placeholder="Class"></div>
              <div class="col"><input type="text" name="division" value="<?=e($student['division'])?>" required class="form-control" placeholder="Division"></div>
            </div>
            <h6>Subjects</h6>
            <table class="table" id="subjectsTable">
              <thead>
                <tr><th>Subject</th><th>Max</th><th>Marks</th><th>Credits</th><th></th></tr>
              </thead>
              <tbody>
                <?php 
                  $ix=0;
                  if($subs)foreach($subs as $sb) { ?>
                  <tr>
                    <td><input type="text" name="subjects[<?=$ix?>][name]" value="<?=e($sb['subject_name'])?>" class="form-control" required></td>
                    <td><input type="number" name="subjects[<?=$ix?>][max]" value="<?=e($sb['max_marks'])?>" class="form-control" min="1" required></td>
                    <td><input type="number" name="subjects[<?=$ix?>][marks]" value="<?=e($sb['marks_obtained'])?>" class="form-control" min="0" required></td>
                    <td><input type="number" name="subjects[<?=$ix?>][cred]" value="<?=e($sb['credits'])?>" class="form-control" min="0"></td>
                    <td><span class="subject-row-remove" onclick="this.closest('tr').remove()">×</span></td>
                  </tr>
                <?php $ix++; } ?>
              </tbody>
            </table>
            <button type="button" class="btn btn-sm btn-outline-primary mb-2" id="addsubj">Add Subject</button>
            <div class="mb-2">
              <label>Calculation:</label>
              <select name="calc_type" class="form-select w-auto d-inline-block">
                <option value="percent">Percentage</option>
                <option value="sgpa">SGPA</option>
              </select>
            </div>
            <button class="btn btn-success">Save<?=($editMode?' Changes':'')?></button>
          </form>
          <script>
            document.getElementById('addsubj').onclick=function(){
              var t=document.getElementById('subjectsTable').getElementsByTagName('tbody')[0];
              var ix=t.rows.length;
              var row = document.createElement('tr');
              row.innerHTML = `
                <td><input name="subjects[${ix}][name]" class="form-control" required></td>
                <td><input name="subjects[${ix}][max]" type="number" min="1" class="form-control" required></td>
                <td><input name="subjects[${ix}][marks]" type="number" min="0" class="form-control" required></td>
                <td><input name="subjects[${ix}][cred]" type="number" min="0" class="form-control"></td>
                <td><span class="subject-row-remove" onclick="this.closest('tr').remove()">×</span></td>
              `;
              t.appendChild(row);
            }
          </script>
          <?php
        }
        ?>
      </div>
    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
