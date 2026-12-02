<?php
require_once __DIR__ . '/_auth.php';
if($_SERVER['REQUEST_METHOD']!=='GET'){header('Allow: GET');json_out(['error'=>'Method not allowed'],405);}
$user=require_login();
$sql="SELECT p.id AS pupil_id,p.first_name,p.last_name,p.section_id,s.section_name,
 MAX(CASE WHEN a.assessment_type='pre_test' THEN rl.level_name END) AS pre_test_level,
 MAX(CASE WHEN a.assessment_type='pre_test' THEN rl.rank_order END) AS pre_test_rank,
 MAX(CASE WHEN a.assessment_type='post_test' THEN rl.level_name END) AS post_test_level,
 MAX(CASE WHEN a.assessment_type='post_test' THEN rl.rank_order END) AS post_test_rank
 FROM pupils p JOIN sections s ON s.id=p.section_id
 LEFT JOIN assessments a ON a.pupil_id=p.id
 LEFT JOIN reading_levels rl ON rl.id=a.reading_level_id";
$args=[];
if($user['role']==='reading_teacher'){$sql.=' WHERE p.section_id=?';$args[]=(int)$user['section_id'];}
$sql.=' GROUP BY p.id,p.first_name,p.last_name,p.section_id,s.section_name ORDER BY p.last_name,p.first_name';
$st=db()->prepare($sql);$st->execute($args);$rows=$st->fetchAll();
foreach($rows as &$r){
  if($r['pre_test_rank']===null||$r['post_test_rank']===null){$r['progress']='incomplete';}
  elseif((int)$r['post_test_rank']>(int)$r['pre_test_rank']){$r['progress']='improved';}
  elseif((int)$r['post_test_rank']===(int)$r['pre_test_rank']){$r['progress']='unchanged';}
  else{$r['progress']='declined';}
  $r['still_at_frustration']=($r['post_test_level']==='frustration');
  $r['pupil_id']=(int)$r['pupil_id'];
}
unset($r);
if(isset($_GET['still_at_frustration'])&&$_GET['still_at_frustration']==='1'){
  $rows=array_values(array_filter($rows,fn($r)=>$r['still_at_frustration']));
}
json_out($rows);
