<?php
require_once __DIR__ . '/_rules.php';
$user=require_login();$method=$_SERVER['REQUEST_METHOD'];$id=isset($_GET['id'])?(int)$_GET['id']:0;
switch($method) {
 case 'GET':
   $sql='SELECT a.id,a.pupil_id,a.reading_level_id,a.teacher_id,a.assessment_type,a.assessment_date,a.remarks,a.created_at,a.updated_at,p.first_name,p.last_name,p.section_id,rl.level_name,rl.rank_order,t.full_name AS teacher_name FROM assessments a JOIN pupils p ON p.id=a.pupil_id JOIN reading_levels rl ON rl.id=a.reading_level_id JOIN users t ON t.id=a.teacher_id';
   $args=[];if($user['role']==='reading_teacher'){$sql.=' WHERE p.section_id=?';$args[]=(int)$user['section_id'];}
   if($id){$sql.=($args?' AND':' WHERE').' a.id=?';$args[]=$id;}
   if(isset($_GET['pupil_id'])){$sql.=($args?' AND':' WHERE').' a.pupil_id=?';$args[]=(int)$_GET['pupil_id'];}
   $sql.=' ORDER BY a.assessment_date DESC,a.id DESC';$st=db()->prepare($sql);$st->execute($args);$rows=$st->fetchAll();
   if($id&&!$rows)json_out(['error'=>'Assessment not found or not accessible'],404);json_out($rows);
 case 'POST':
   $user=require_teacher();$d=json_in();$pupil=(int)($d['pupil_id']??0);ensure_teacher_for_pupil($user,$pupil);
   $level=(int)($d['reading_level_id']??0);$type=(string)($d['assessment_type']??'');$date=(string)($d['assessment_date']??'');
   $s=db()->prepare('SELECT id FROM reading_levels WHERE id=?');$s->execute([$level]);if(!$s->fetch())json_out(['error'=>'Reading level not found'],422);
   if(!in_array($type,['pre_test','post_test'],true))json_out(['error'=>'assessment_type must be pre_test or post_test'],422);
   if(!valid_date($date))json_out(['error'=>'assessment_date must be YYYY-MM-DD'],422);
   if(duplicate_assessment($pupil,$type))json_out(['error'=>'This pupil already has this assessment type'],409);
   $remarks=trim((string)($d['remarks']??''));if(mb_strlen($remarks)>1000)json_out(['error'=>'Remarks max 1000 characters'],422);
   $st=db()->prepare('INSERT INTO assessments(pupil_id,reading_level_id,teacher_id,assessment_type,assessment_date,remarks) VALUES(?,?,?,?,?,?)');
   try{$st->execute([$pupil,$level,(int)$user['id'],$type,$date,$remarks]);}
   catch(PDOException $e){if($e->getCode()==='23000')json_out(['error'=>'Duplicate assessment or invalid reference'],409);throw $e;}
   json_out(['id'=>(int)db()->lastInsertId(),'message'=>'Assessment created'],201);
 case 'PUT':
   $user=require_teacher();if(!$id)json_out(['error'=>'Missing id'],400);
   $st=db()->prepare('SELECT pupil_id FROM assessments WHERE id=?');$st->execute([$id]);$old=$st->fetch();if(!$old)json_out(['error'=>'Assessment not found'],404);
   ensure_teacher_for_pupil($user,(int)$old['pupil_id']);$d=json_in();$pupil=(int)($d['pupil_id']??$old['pupil_id']);ensure_teacher_for_pupil($user,$pupil);
   $level=(int)($d['reading_level_id']??0);$type=(string)($d['assessment_type']??'');$date=(string)($d['assessment_date']??'');
   $s=db()->prepare('SELECT id FROM reading_levels WHERE id=?');$s->execute([$level]);if(!$s->fetch())json_out(['error'=>'Reading level not found'],422);
   if(!in_array($type,['pre_test','post_test'],true))json_out(['error'=>'assessment_type must be pre_test or post_test'],422);
   if(!valid_date($date))json_out(['error'=>'assessment_date must be YYYY-MM-DD'],422);
   if(duplicate_assessment($pupil,$type,$id))json_out(['error'=>'This pupil already has this assessment type'],409);
   $remarks=trim((string)($d['remarks']??''));if(mb_strlen($remarks)>1000)json_out(['error'=>'Remarks max 1000 characters'],422);
   $st=db()->prepare('UPDATE assessments SET pupil_id=?,reading_level_id=?,teacher_id=?,assessment_type=?,assessment_date=?,remarks=? WHERE id=?');
   try{$st->execute([$pupil,$level,(int)$user['id'],$type,$date,$remarks,$id]);}
   catch(PDOException $e){if($e->getCode()==='23000')json_out(['error'=>'Duplicate assessment or invalid reference'],409);throw $e;}
   json_out(['message'=>'Assessment updated']);
 case 'DELETE':
   $user=require_teacher();if(!$id)json_out(['error'=>'Missing id'],400);$st=db()->prepare('SELECT pupil_id FROM assessments WHERE id=?');$st->execute([$id]);$old=$st->fetch();
   if(!$old)json_out(['error'=>'Assessment not found'],404);ensure_teacher_for_pupil($user,(int)$old['pupil_id']);
   db()->prepare('DELETE FROM assessments WHERE id=?')->execute([$id]);json_out(['message'=>'Assessment deleted']);
 default:header('Allow: GET, POST, PUT, DELETE');json_out(['error'=>'Method not allowed'],405);
}
