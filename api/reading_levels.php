<?php
require_once __DIR__ . '/_rules.php';
$user=require_login(); $method=$_SERVER['REQUEST_METHOD']; $id=isset($_GET['id'])?(int)$_GET['id']:0;
switch($method) {
 case 'GET':
   $sql='SELECT id,level_name,rank_order,description,created_at FROM reading_levels'; $args=[];
   if($id){$sql.=' WHERE id=?';$args[]=$id;} $sql.=' ORDER BY rank_order';
   $st=db()->prepare($sql);$st->execute($args);$rows=$st->fetchAll();
   if($id&&!$rows)json_out(['error'=>'Reading level not found'],404);json_out($rows);
 case 'POST':
   $user=require_teacher();$d=json_in();$name=(string)($d['level_name']??'');$rank=(int)($d['rank_order']??0);
   $expected=['frustration'=>1,'instructional'=>2,'independent'=>3];
   if(!isset($expected[$name])||$expected[$name]!==$rank)json_out(['error'=>'Levels must be frustration=1, instructional=2, independent=3'],422);
   $desc=trim((string)($d['description']??'')); if(mb_strlen($desc)>255)json_out(['error'=>'Description max 255 characters'],422);
   try{$st=db()->prepare('INSERT INTO reading_levels(level_name,rank_order,description) VALUES(?,?,?)');$st->execute([$name,$rank,$desc]);}
   catch(PDOException $e){if($e->getCode()==='23000')json_out(['error'=>'Reading level name or rank already exists'],409);throw $e;}
   json_out(['id'=>(int)db()->lastInsertId(),'message'=>'Reading level created'],201);
 case 'PUT':
   $user=require_teacher();if(!$id)json_out(['error'=>'Missing id'],400);$d=json_in();$name=(string)($d['level_name']??'');$rank=(int)($d['rank_order']??0);
   $expected=['frustration'=>1,'instructional'=>2,'independent'=>3];
   if(!isset($expected[$name])||$expected[$name]!==$rank)json_out(['error'=>'Levels must be frustration=1, instructional=2, independent=3'],422);
   $desc=trim((string)($d['description']??''));if(mb_strlen($desc)>255)json_out(['error'=>'Description max 255 characters'],422);
   try{$st=db()->prepare('UPDATE reading_levels SET level_name=?,rank_order=?,description=? WHERE id=?');$st->execute([$name,$rank,$desc,$id]);}
   catch(PDOException $e){if($e->getCode()==='23000')json_out(['error'=>'Reading level name or rank already exists'],409);throw $e;}
   if(!$st->rowCount()){ $check=db()->prepare('SELECT id FROM reading_levels WHERE id=?'); $check->execute([$id]); if(!$check->fetch())json_out(['error'=>'Reading level not found'],404); }
   json_out(['message'=>'Reading level updated']);
 case 'DELETE':
   $user=require_teacher();if(!$id)json_out(['error'=>'Missing id'],400);
   try{$st=db()->prepare('DELETE FROM reading_levels WHERE id=?');$st->execute([$id]);}
   catch(PDOException $e){if($e->getCode()==='23000')json_out(['error'=>'Cannot delete a reading level used by assessments'],409);throw $e;}
   if(!$st->rowCount())json_out(['error'=>'Reading level not found'],404);json_out(['message'=>'Reading level deleted']);
 default:header('Allow: GET, POST, PUT, DELETE');json_out(['error'=>'Method not allowed'],405);
}
