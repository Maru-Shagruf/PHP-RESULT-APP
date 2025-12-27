<?php
session_start();
require_once 'db.php';
function e($str){return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');}

function flash($msg, $type='success'){
  $_SESSION['flash'][]=['msg'=>$msg,'type'=>$type];
}
function show_flash() {
  if(!empty($_SESSION['flash'])) {
    foreach($_SESSION['flash'] as $f)
      echo "<div class='toast alert alert-".e($f['type'])." show'>".e($f['msg'])."</div>";
    unset($_SESSION['flash']);
  }
}
function calculate_percentage($subjects){
  $got=0; $max=0;
  foreach($subjects as $s){ $got+=$s['marks']; $max+=$s['max']; }
  return $max?round($got/$max*100,2):0;
}
function calculate_sgpa($subjects,$grade_map){
  $totgp=0; $totcr=0;
  foreach($subjects as $s){
    $percent = $s['max']?($s['marks']/$s['max']*100):0;
    $gp = 0;
    foreach($grade_map as $row)
      if($percent>=$row[0]&&$percent<=$row[1]){$gp=$row[2];break;}
    $cr = $s['cred']!==""?floatval($s['cred']):1;
    $totgp += $gp*$cr; $totcr += $cr;
  }
  return $totcr?round($totgp/$totcr,2):0;
}
function grade_from_percent($p,$t){
  if($p>=$t['first']) return ['First','badge-first'];
  if($p>=$t['second']) return ['Second','badge-second'];
  if($p>=$t['third']) return ['Third','badge-third'];
  return ['Fail','badge-fail'];
}
function default_grade_map(){
  return [
    [90,100,10],[80,89.99,9],[70,79.99,8],[60,69.99,7],
    [50,59.99,6],[40,49.99,5],[0,39.99,0]
  ];
}
function default_thresholds(){
  return ['first'=>60,'second'=>50,'third'=>40];
}
function is_logged_in(){return !empty($_SESSION['uid']);}
function is_admin(){return !empty($_SESSION['admin']);}
function require_login(){
  if(!is_logged_in()){header("Location: index.php?page=login");exit;}
}
?>
