<?php
declare(strict_types=1);
require __DIR__.'/db.php';
check_csrf();

const PW='linSir';
if(isset($_POST['login'])){
  if($_POST['pw']===PW){$_SESSION['admin']=true;header('Location:admin.php');exit;}
  $err='密碼錯誤';
}
if(isset($_GET['logout'])){unset($_SESSION['admin']);header('Location:admin.php');exit;}
$ok=!empty($_SESSION['admin']);
if($ok && $_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['act'])){
  if($_POST['act']==='del'){
    $pdo->prepare("DELETE FROM messages WHERE id=?")->execute([(int)$_POST['id']]);
  }
}
$page=max(1,(int)($_GET['page']??1));$per=20;$off=($page-1)*$per;
$total=(int)$pdo->query("SELECT COUNT(*) FROM messages")->fetchColumn();
$pages=max(1,(int)ceil($total/$per));
$rows=$pdo->query("SELECT * FROM messages ORDER BY id DESC LIMIT $per OFFSET $off")->fetchAll();
?>
<!doctype html><html lang="zh-Hant">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>管理</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<style>body{font-size:1.05rem;}@media(max-width:576px){body{font-size:1.1rem;}}</style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
 <div class="container-fluid">
  <a class="navbar-brand" href="index.php">留言板</a>
  <?php if($ok):?><a class="btn btn-sm btn-outline-light ms-auto" href="?logout=1">登出</a><?php endif;?>
 </div>
</nav>

<div class="container-lg py-4">
<?php if(!$ok):?>
 <div class="col-md-4 mx-auto">
   <div class="card">
    <div class="card-header">管理登入</div>
    <div class="card-body">
     <?php if(!empty($err)):?><div class="alert alert-danger"><?=e($err)?></div><?php endif;?>
     <form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
      <input type="hidden" name="login" value="1">
      <input type="password" class="form-control mb-2" name="pw" placeholder="密碼">
      <button class="btn btn-primary w-100">登入</button>
     </form>
    </div>
   </div>
 </div>
<?php else:?>
 <h4>全部留言 (<?=$total?>)</h4>
 <div class="table-responsive">
  <table class="table table-striped align-middle">
   <thead><tr><th>ID</th><th>聊天室</th><th>暱稱</th><th>內容/圖片</th><th>時間</th><th>操作</th></tr></thead>
   <tbody>
   <?php foreach($rows as $r):?>
    <tr>
     <td><?=$r['id']?></td>
     <td><?=$r['room']?></td>
     <td><?=e($r['name'])?></td>
     <td><?=nl2br(e((string)$r['content']))?><?php if($r['image']):?><br><img src="<?=e($r['image'])?>" class="img-fluid" style="max-height:80px;"><?php endif;?></td>
     <td><?=$r['created_at']?></td>
     <td>
       <form method="post" onsubmit="return confirm('刪除?');" class="d-inline">
        <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
        <input type="hidden" name="act" value="del">
        <input type="hidden" name="id" value="<?=$r['id']?>">
        <button class="btn btn-sm btn-danger">刪</button>
       </form>
     </td>
    </tr>
   <?php endforeach;?>
   </tbody>
  </table>
 </div>
 <nav><ul class="pagination flex-wrap">
  <li class="page-item <?=$page<=1?'disabled':''?>"><a class="page-link" href="?page=<?=$page-1?>">«</a></li>
  <?php for($i=max(1,$page-2);$i<=min($pages,$page+2);$i++):?>
   <li class="page-item <?=$i==$page?'active':''?>"><a class="page-link" href="?page=<?=$i?>"><?=$i?></a></li>
  <?php endfor;?>
  <li class="page-item <?=$page>=$pages?'disabled':''?>"><a class="page-link" href="?page=<?=$page+1?>">»</a></li>
 </ul></nav>
<?php endif;?>
</div>
</body></html>
