<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$ids=['map','ship','clock','flute','watch','arch','hall','wolf','building','catacombs','rosetta','meridian','der-spiegel','ravenna','muenchner-kindl'];
try {
  $token=$_COOKIE['wk_vote'] ?? '';
  if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D',$token)) {
    $token=bin2hex(random_bytes(32));
    setcookie('wk_vote',$token,['expires'=>time()+31536000,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);
  }
  $voter=hash('sha256',$token);
  $db=new PDO('sqlite:/var/lib/wunderkammer/votes.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
  $db->exec('PRAGMA busy_timeout=5000');
  $db->exec('CREATE TABLE IF NOT EXISTS votes (item TEXT NOT NULL, voter TEXT NOT NULL, PRIMARY KEY(item,voter))');
  if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (($_SERVER['HTTP_ORIGIN'] ?? '') !== 'https://wunderkammer.world' || !str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {http_response_code(403); echo '{"error":"Forbidden"}'; exit;}
    $data=json_decode(file_get_contents('php://input',false,null,0,4096),true);
    if (!is_array($data) || !in_array($data['item'] ?? null,$ids,true) || !is_bool($data['wanted'] ?? null)) {http_response_code(400); echo '{"error":"Invalid vote"}'; exit;}
    $q=$db->prepare($data['wanted'] ? 'INSERT OR IGNORE INTO votes(item,voter) VALUES(?,?)' : 'DELETE FROM votes WHERE item=? AND voter=?');
    $q->execute([$data['item'],$voter]);
  } elseif ($_SERVER['REQUEST_METHOD']!=='GET') {http_response_code(405); exit;}
  $counts=array_fill_keys($ids,0);
  foreach($db->query('SELECT item, COUNT(*) AS n FROM votes GROUP BY item') as $row) $counts[$row['item']]=(int)$row['n'];
  $q=$db->prepare('SELECT item FROM votes WHERE voter=?'); $q->execute([$voter]);
  echo json_encode(['counts'=>$counts,'wanted'=>$q->fetchAll(PDO::FETCH_COLUMN)]);
} catch(Throwable $e) {error_log('Wunderkammer voting: '.$e->getMessage()); http_response_code(503); echo '{"error":"Voting temporarily unavailable"}';}
