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
  elseif($_POST['act']==='edit'){
    $id = (int)$_POST['id'];
    $name = trim($_POST['name'] ?? '');
    $content = trim($_POST['content'] ?? '');
    
    $errors = [];
    if($name === '' || mb_strlen($name) > 50) $errors[] = '暱稱必填 ≤50字';
    if($content === '') $errors[] = '內容不能為空';
    
    if(!$errors){
      $stmt = $pdo->prepare("UPDATE messages SET name=?, content=?, updated_at=? WHERE id=?");
      $stmt->execute([$name, $content, date('Y-m-d H:i:s'), $id]);
      header('Location: admin.php?page=' . ($_GET['page'] ?? 1) . '&edited=1');
      exit;
    }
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
<?php if(isset($_GET['edited'])):?><div class="alert alert-success">留言編輯成功！</div><?php endif;?>
<?php if(!empty($errors)):?><div class="alert alert-danger"><ul><?php foreach($errors as $e)echo'<li>'.e($e).'</li>';?></ul></div><?php endif;?>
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
    <tr id="row-<?=$r['id']?>">
     <td><?=$r['id']?></td>
     <td><?=$r['room']?></td>
     <td>
       <span id="name-display-<?=$r['id']?>"><?=e($r['name'])?></span>
       <input type="text" id="name-edit-<?=$r['id']?>" class="form-control form-control-sm" value="<?=e($r['name'])?>" style="display:none;" maxlength="50">
     </td>
     <td>
       <div id="content-display-<?=$r['id']?>">
         <?=nl2br(e((string)$r['content']))?>
         <?php if($r['image']):?><br><img src="<?=e($r['image'])?>" class="img-fluid" style="max-height:80px;"><?php endif;?>
       </div>
       <textarea id="content-edit-<?=$r['id']?>" class="form-control form-control-sm" style="display:none;" rows="3"><?=e((string)$r['content'])?></textarea>
     </td>
     <td>
       <?=$r['created_at']?>
       <?php if($r['updated_at']):?><br><small class="text-muted">編輯: <?=$r['updated_at']?></small><?php endif;?>
     </td>
     <td>
       <div id="actions-<?=$r['id']?>">
         <button class="btn btn-sm btn-primary edit-btn" data-id="<?=$r['id']?>">編輯</button>
         <form method="post" onsubmit="return confirm('刪除?');" class="d-inline">
          <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
          <input type="hidden" name="act" value="del">
          <input type="hidden" name="id" value="<?=$r['id']?>">
          <button class="btn btn-sm btn-danger">刪</button>
         </form>
       </div>
       <div id="edit-actions-<?=$r['id']?>" style="display:none;">
         <button class="btn btn-sm btn-success save-btn" data-id="<?=$r['id']?>">保存</button>
         <button class="btn btn-sm btn-secondary cancel-btn" data-id="<?=$r['id']?>">取消</button>
       </div>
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

<script>
document.addEventListener('DOMContentLoaded', function() {
  // 編輯按鈕事件
  document.querySelectorAll('.edit-btn').forEach(btn => {
    btn.addEventListener('click', function() {
      const id = this.dataset.id;
      
      // 顯示編輯欄位，隱藏顯示欄位
      document.getElementById('name-display-' + id).style.display = 'none';
      document.getElementById('name-edit-' + id).style.display = 'block';
      document.getElementById('content-display-' + id).style.display = 'none';
      document.getElementById('content-edit-' + id).style.display = 'block';
      document.getElementById('actions-' + id).style.display = 'none';
      document.getElementById('edit-actions-' + id).style.display = 'block';
      
      // 聚焦到名稱輸入框
      document.getElementById('name-edit-' + id).focus();
    });
  });
  
  // 取消按鈕事件
  document.querySelectorAll('.cancel-btn').forEach(btn => {
    btn.addEventListener('click', function() {
      const id = this.dataset.id;
      
      // 隱藏編輯欄位，顯示顯示欄位
      document.getElementById('name-display-' + id).style.display = 'inline';
      document.getElementById('name-edit-' + id).style.display = 'none';
      document.getElementById('content-display-' + id).style.display = 'block';
      document.getElementById('content-edit-' + id).style.display = 'none';
      document.getElementById('actions-' + id).style.display = 'block';
      document.getElementById('edit-actions-' + id).style.display = 'none';
      
      // 重設輸入框內容
      const originalName = document.getElementById('name-display-' + id).textContent;
      document.getElementById('name-edit-' + id).value = originalName;
      
      const originalContent = document.getElementById('content-display-' + id).textContent.trim();
      document.getElementById('content-edit-' + id).value = originalContent;
    });
  });
  
  // 保存按鈕事件
  document.querySelectorAll('.save-btn').forEach(btn => {
    btn.addEventListener('click', function() {
      const id = this.dataset.id;
      const name = document.getElementById('name-edit-' + id).value.trim();
      const content = document.getElementById('content-edit-' + id).value.trim();
      
      if(!name) {
        alert('暱稱不能為空');
        return;
      }
      
      if(!content) {
        alert('內容不能為空');
        return;
      }
      
      if(name.length > 50) {
        alert('暱稱不能超過50字');
        return;
      }
      
      // 創建表單並提交
      const form = document.createElement('form');
      form.method = 'post';
      form.style.display = 'none';
      
      const csrf = document.createElement('input');
      csrf.type = 'hidden';
      csrf.name = 'csrf';
      csrf.value = document.querySelector('input[name="csrf"]').value;
      
      const act = document.createElement('input');
      act.type = 'hidden';
      act.name = 'act';
      act.value = 'edit';
      
      const idInput = document.createElement('input');
      idInput.type = 'hidden';
      idInput.name = 'id';
      idInput.value = id;
      
      const nameInput = document.createElement('input');
      nameInput.type = 'hidden';
      nameInput.name = 'name';
      nameInput.value = name;
      
      const contentInput = document.createElement('input');
      contentInput.type = 'hidden';
      contentInput.name = 'content';
      contentInput.value = content;
      
      const pageInput = document.createElement('input');
      pageInput.type = 'hidden';
      pageInput.name = 'page';
      pageInput.value = new URLSearchParams(window.location.search).get('page') || '1';
      
      form.appendChild(csrf);
      form.appendChild(act);
      form.appendChild(idInput);
      form.appendChild(nameInput);
      form.appendChild(contentInput);
      form.appendChild(pageInput);
      
      document.body.appendChild(form);
      form.submit();
    });
  });
});
</script>

</body></html>
