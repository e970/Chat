<?php
declare(strict_types=1);
require __DIR__.'/db.php';
check_csrf();

$room=max(0,min(999,(int)($_GET['room']??1)));
$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
  $name=trim($_POST['name']??'');
  $content=trim($_POST['content']??'');
  $parent_id = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
  $img=null;
  if(!empty($_FILES['image']['name']) && $_FILES['image']['error']===UPLOAD_ERR_OK){
    $ext=strtolower(pathinfo($_FILES['image']['name'],PATHINFO_EXTENSION));
    if(in_array($ext,['jpg','jpeg','png','gif','webp'])){
      if(!is_dir(__DIR__.'/data/uploads')) mkdir(__DIR__.'/data/uploads',0777,true);
      $fn=date('YmdHis').'_'.bin2hex(random_bytes(3)).'.'.$ext;
      move_uploaded_file($_FILES['image']['tmp_name'],__DIR__.'/data/uploads/'.$fn);
      $img='data/uploads/'.$fn;
    }else $errors[]='檔案格式不支援';
  }
  if($name===''||mb_strlen($name)>50) $errors[]='暱稱必填 ≤50字';
  if($content==='' && !$img) $errors[]='內容或圖片至少一項';

  if(!$errors){
    $stmt=$pdo->prepare("INSERT INTO messages(room,name,content,image,created_at,ip,ua,parent_id)
      VALUES(:r,:n,:c,:i,:t,:ip,:ua,:p)");
    $stmt->execute([
      ':r'=>$room,':n'=>$name,':c'=>$content,':i'=>$img,
      ':t'=>date('Y-m-d H:i:s'),
      ':ip'=>$_SERVER['REMOTE_ADDR']??'',
      ':ua'=>$_SERVER['HTTP_USER_AGENT']??'',
      ':p'=>$parent_id
    ]);
    header("Location:?room=$room&success=1");exit;
  }
}

$page=max(1,(int)($_GET['page']??1));$per=10;$off=($page-1)*$per;
$total=(int)$pdo->query("SELECT COUNT(*) FROM messages WHERE room=$room AND parent_id IS NULL")->fetchColumn();
$pages=max(1,(int)ceil($total/$per));
$stmt=$pdo->prepare("SELECT * FROM messages WHERE room=:r AND parent_id IS NULL ORDER BY id DESC LIMIT :l OFFSET :o");
$stmt->bindValue(':r',$room,PDO::PARAM_INT);
$stmt->bindValue(':l',$per,PDO::PARAM_INT);
$stmt->bindValue(':o',$off,PDO::PARAM_INT);
$stmt->execute();$rows=$stmt->fetchAll();

// 獲取所有回復
$replies = [];
if($rows) {
  $ids = array_column($rows, 'id');
  $placeholders = str_repeat('?,', count($ids) - 1) . '?';
  $stmt = $pdo->prepare("SELECT * FROM messages WHERE parent_id IN ($placeholders) ORDER BY created_at ASC");
  $stmt->execute($ids);
  foreach($stmt->fetchAll() as $reply) {
    $replies[$reply['parent_id']][] = $reply;
  }
}
?>
<!doctype html>
<html lang="zh-Hant">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>聊天室 <?= $room ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<style>
 body{font-size:1.05rem;}
 h4{font-size:1.25rem;}
 .chat-img{max-height:300px;}
 .reply-form {
   background-color: #f8f9fa;
   border-radius: 0.375rem;
   padding: 0.75rem;
 }
 .reply-btn {
   font-size: 0.875rem;
 }
 .reply-indent {
   border-left: 3px solid #dee2e6;
   margin-left: 1rem;
 }
 @media(max-width:576px){
   body{font-size:1.1rem;}
   .chat-img{max-height:180px;}
   .reply-indent {
     margin-left: 0.5rem;
   }
 }
</style>
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
 <div class="container-fluid">
  <a class="navbar-brand" href="index.php">留言板</a>
  <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#nv"><span class="navbar-toggler-icon"></span></button>
  <div class="collapse navbar-collapse" id="nv">
   <form class="d-flex ms-auto" method="get">
     <input type="number" name="room" min="0" max="999" value="<?=$room?>" class="form-control form-control-sm me-2">
     <button class="btn btn-outline-light btn-sm">切換</button>
   </form>
   <a class="btn btn-sm btn-outline-light ms-2" href="admin.php">管理</a>
  </div>
 </div>
</nav>

<div class="container-lg py-4">
 <h4>聊天室 #<?=$room?></h4>
 <?php if(isset($_GET['success'])):?><div class="alert alert-success">留言成功！</div><?php endif;?>
 <?php if($errors):?><div class="alert alert-danger"><ul><?php foreach($errors as $e)echo'<li>'.e($e).'</li>';?></ul></div><?php endif;?>

 <div class="card mb-4">
  <div class="card-header">發表訊息</div>
  <div class="card-body">
   <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
    <input type="hidden" name="room" value="<?=$room?>">
    <div class="row g-3">
      <div class="col-md-4">
        <label class="form-label">暱稱</label>
        <input class="form-control" name="name" maxlength="50" required>
      </div>
    </div>
    <div class="mb-3">
      <label class="form-label">內容</label>
      <textarea class="form-control" name="content" rows="4" maxlength="1000" style="resize:vertical;"></textarea>
    </div>
    <div class="mb-3">
      <label class="form-label">圖片</label>
      <input type="file" name="image" accept="image/*" class="form-control">
    </div>
    <button class="btn btn-primary">送出</button>
   </form>
  </div>
 </div>

 <?php foreach($rows as $r):?>
 <div class="card mb-3">
   <div class="card-body">
    <div class="d-flex justify-content-between">
      <strong><?=e($r['name'])?></strong>
      <small class="text-muted"><?=e($r['created_at'])?></small>
    </div>
    <?php if($r['content']):?><p><?=nl2br(e($r['content']))?></p><?php endif;?>
    <?php if($r['image']):?><img src="<?=e($r['image'])?>" class="img-fluid rounded chat-img"><?php endif;?>
    <div class="d-flex justify-content-between align-items-center mt-2">
      <div class="small text-muted">IP: <?=e((string)$r['ip'])?></div>
      <button class="btn btn-sm btn-outline-primary reply-btn" data-message-id="<?=$r['id']?>">回復</button>
    </div>
    
    <!-- 回復表單 (初始隱藏) -->
    <div class="reply-form mt-3" id="reply-form-<?=$r['id']?>" style="display:none;">
      <form method="post" enctype="multipart/form-data" class="border-top pt-3">
        <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
        <input type="hidden" name="room" value="<?=$room?>">
        <input type="hidden" name="parent_id" value="<?=$r['id']?>">
        <div class="row g-2">
          <div class="col-md-4">
            <input class="form-control form-control-sm" name="name" placeholder="暱稱" maxlength="50" required>
          </div>
        </div>
        <div class="mt-2">
          <textarea class="form-control form-control-sm" name="content" rows="2" placeholder="回復內容..." maxlength="1000" style="resize:vertical;"></textarea>
        </div>
        <div class="mt-2">
          <input type="file" name="image" accept="image/*" class="form-control form-control-sm">
        </div>
        <div class="mt-2">
          <button class="btn btn-sm btn-primary">送出回復</button>
          <button type="button" class="btn btn-sm btn-secondary cancel-reply" data-message-id="<?=$r['id']?>">取消</button>
        </div>
      </form>
    </div>
   </div>
   
   <!-- 顯示回復 -->
   <?php if(isset($replies[$r['id']])):?>
     <div class="reply-indent">
       <?php foreach($replies[$r['id']] as $reply):?>
         <div class="card-body border-top bg-light">
           <div class="d-flex justify-content-between">
             <strong class="text-primary">↳ <?=e($reply['name'])?></strong>
             <small class="text-muted"><?=e($reply['created_at'])?></small>
           </div>
           <?php if($reply['content']):?><p class="mb-1"><?=nl2br(e($reply['content']))?></p><?php endif;?>
           <?php if($reply['image']):?><img src="<?=e($reply['image'])?>" class="img-fluid rounded chat-img"><?php endif;?>
           <div class="small text-muted">IP: <?=e((string)$reply['ip'])?></div>
         </div>
       <?php endforeach;?>
     </div>
   <?php endif;?>
 </div>
 <?php endforeach;?>

 <nav><ul class="pagination justify-content-center flex-wrap pagination-sm">
  <li class="page-item <?=$page<=1?'disabled':''?>"><a class="page-link" href="?room=<?=$room?>&page=<?=$page-1?>">«</a></li>
  <?php for($i=max(1,$page-2);$i<=min($pages,$page+2);$i++):?>
    <li class="page-item <?=$i==$page?'active':''?>"><a class="page-link" href="?room=<?=$room?>&page=<?=$i?>"><?=$i?></a></li>
  <?php endfor;?>
  <li class="page-item <?=$page>=$pages?'disabled':''?>"><a class="page-link" href="?room=<?=$room?>&page=<?=$page+1?>">»</a></li>
 </ul></nav>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
  // 回復按鈕點擊事件
  document.querySelectorAll('.reply-btn').forEach(btn => {
    btn.addEventListener('click', function() {
      const messageId = this.dataset.messageId;
      const replyForm = document.getElementById('reply-form-' + messageId);
      
      // 隱藏所有其他回復表單
      document.querySelectorAll('.reply-form').forEach(form => {
        if (form.id !== 'reply-form-' + messageId) {
          form.style.display = 'none';
        }
      });
      
      // 切換當前表單的顯示狀態
      if (replyForm.style.display === 'none') {
        replyForm.style.display = 'block';
        // 聚焦到暱稱輸入框
        replyForm.querySelector('input[name="name"]').focus();
      } else {
        replyForm.style.display = 'none';
      }
    });
  });
  
  // 取消回復按鈕
  document.querySelectorAll('.cancel-reply').forEach(btn => {
    btn.addEventListener('click', function() {
      const messageId = this.dataset.messageId;
      const replyForm = document.getElementById('reply-form-' + messageId);
      replyForm.style.display = 'none';
      // 清空表單
      replyForm.querySelector('form').reset();
    });
  });
});
</script>
</body></html>
