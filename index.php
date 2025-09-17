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
  $file=null;
  
  if(!empty($_FILES['image']['name']) && $_FILES['image']['error']===UPLOAD_ERR_OK){
    $ext=strtolower(pathinfo($_FILES['image']['name'],PATHINFO_EXTENSION));
    $originalName = $_FILES['image']['name'];
    
    // 圖片檔案
    if(in_array($ext,['jpg','jpeg','png','gif','webp'])){
      if(!is_dir(__DIR__.'/data/uploads')) mkdir(__DIR__.'/data/uploads',0777,true);
      $fn=date('YmdHis').'_'.bin2hex(random_bytes(3)).'.'.$ext;
      move_uploaded_file($_FILES['image']['tmp_name'],__DIR__.'/data/uploads/'.$fn);
      $img='data/uploads/'.$fn;
    }
    // 其他檔案類型
    elseif(in_array($ext,['pdf','zip','rar','7z','doc','docx','xls','xlsx','ppt','pptx','txt'])){
      if(!is_dir(__DIR__.'/data/uploads')) mkdir(__DIR__.'/data/uploads',0777,true);
      $fn=date('YmdHis').'_'.bin2hex(random_bytes(3)).'.'.$ext;
      move_uploaded_file($_FILES['image']['tmp_name'],__DIR__.'/data/uploads/'.$fn);
      $file='data/uploads/'.$fn.'|'.$originalName; // 存儲路徑和原始檔名
    }
    else {
      $errors[]='檔案格式不支援 (支援: jpg,jpeg,png,gif,webp,pdf,zip,rar,7z,doc,docx,xls,xlsx,ppt,pptx,txt)';
    }
  }
  if($name===''||mb_strlen($name)>50) $errors[]='暱稱必填 ≤50字';
  if($content==='' && !$img && !$file) $errors[]='內容、圖片或檔案至少一項';

  if(!$errors){
    $stmt=$pdo->prepare("INSERT INTO messages(room,name,content,image,created_at,ip,ua,parent_id,file)
      VALUES(:r,:n,:c,:i,:t,:ip,:ua,:p,:f)");
    $stmt->execute([
      ':r'=>$room,':n'=>$name,':c'=>$content,':i'=>$img,
      ':t'=>date('Y-m-d H:i:s'),
      ':ip'=>$_SERVER['REMOTE_ADDR']??'',
      ':ua'=>$_SERVER['HTTP_USER_AGENT']??'',
      ':p'=>$parent_id,
      ':f'=>$file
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
 .clickable-image {
   transition: all 0.3s ease;
   cursor: pointer;
 }
 .clickable-image:hover {
   transform: scale(1.05);
   box-shadow: 0 4px 15px rgba(0,0,0,0.2);
 }
 .modal-image {
   max-width: 100%;
   max-height: 90vh;
   object-fit: contain;
 }
 .file-attachment {
   transition: all 0.2s ease;
 }
 .file-attachment:hover {
   transform: translateY(-1px);
 }
 .file-attachment .card {
   border: 1px solid #e0e0e0;
 }
 .file-attachment .card:hover {
   border-color: #007bff;
   box-shadow: 0 2px 8px rgba(0,123,255,0.15);
 }
 .pdf-preview-btn {
   font-size: 0.875rem;
 }
 #pdfViewer {
   min-height: 600px;
 }
 .pdf-fullscreen {
   position: fixed !important;
   top: 0 !important;
   left: 0 !important;
   width: 100vw !important;
   height: 100vh !important;
   max-width: none !important;
   max-height: none !important;
   margin: 0 !important;
   z-index: 1060 !important;
 }
 .pdf-fullscreen .modal-content {
   height: 100vh;
   border-radius: 0;
   border: none;
 }
 .pdf-fullscreen .modal-body {
   flex: 1;
   padding: 0;
 }
 .pdf-fullscreen #pdfViewer {
   height: calc(100vh - 120px) !important;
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
   <div class="d-flex ms-auto align-items-center">
     <form class="d-flex me-2" method="get">
       <input type="number" name="room" min="0" max="999" value="<?=$room?>" 
              class="form-control form-control-sm me-2" style="width: 100px;">
       <button class="btn btn-outline-light btn-sm">切換</button>
     </form>
     <a class="btn btn-sm btn-outline-light" href="admin.php">管理</a>
   </div>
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
      <label class="form-label">檔案</label>
      <input type="file" name="image" accept="image/*,.pdf,.zip,.rar,.7z,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt" class="form-control">
      <div class="form-text">支援圖片 (jpg,png,gif,webp) 和檔案 (pdf,zip,rar,7z,doc,docx,xls,xlsx,ppt,pptx,txt)</div>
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
      <div class="text-end">
        <small class="text-muted"><?=e($r['created_at'])?></small>
        <?php if($r['updated_at']):?><br><small class="text-warning">(已編輯: <?=e($r['updated_at'])?>)</small><?php endif;?>
      </div>
    </div>
    <?php if($r['content']):?><p><?=nl2br(autolink($r['content']))?></p><?php endif;?>
    <?php if($r['image']):?>
      <?php 
        $imageSize = file_exists(__DIR__.'/'.$r['image']) ? filesize(__DIR__.'/'.$r['image']) : 0;
      ?>
      <div class="mb-2">
        <img src="<?=e($r['image'])?>" class="img-fluid rounded chat-img clickable-image" data-bs-toggle="modal" data-bs-target="#imageModal" data-image-src="<?=e($r['image'])?>" style="cursor: pointer;">
        <div class="mt-1">
          <small class="text-muted">圖片大小: <?=formatFileSize($imageSize)?></small>
        </div>
      </div>
    <?php endif;?>
    <?php if($r['file']):?>
      <?php 
        $fileParts = explode('|', $r['file']);
        $filePath = $fileParts[0];
        $originalName = isset($fileParts[1]) ? $fileParts[1] : basename($filePath);
        $fileIcon = getFileIcon($originalName);
        $fileSize = file_exists(__DIR__.'/'.$filePath) ? filesize(__DIR__.'/'.$filePath) : 0;
        $fileName = basename($filePath);
      ?>
      <div class="file-attachment mb-2">
        <div class="card border-light bg-light">
          <div class="card-body py-2 px-3">
            <div class="d-flex align-items-center">
              <span class="fs-4 me-2"><?=$fileIcon?></span>
              <div class="flex-grow-1">
                <div class="fw-medium"><?=e($originalName)?></div>
                <small class="text-muted"><?=formatFileSize($fileSize)?></small>
              </div>
              <div class="btn-group" role="group">
                <?php if(strtolower(pathinfo($originalName, PATHINFO_EXTENSION)) === 'pdf'): ?>
                  <button type="button" class="btn btn-sm btn-outline-info pdf-preview-btn" 
                          data-pdf-src="pdf_viewer.php?file=<?=urlencode($fileName)?>" 
                          data-pdf-name="<?=e($originalName)?>">預覽</button>
                <?php endif; ?>
                <a href="download.php?file=<?=urlencode($fileName)?>&name=<?=urlencode($originalName)?>" class="btn btn-sm btn-outline-primary">下載</a>
              </div>
            </div>
          </div>
        </div>
      </div>
    <?php endif;?>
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
          <input type="file" name="image" accept="image/*,.pdf,.zip,.rar,.7z,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt" class="form-control form-control-sm">
          <div class="form-text small">支援圖片和檔案 (pdf,zip,rar等)</div>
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
             <div class="text-end">
               <small class="text-muted"><?=e($reply['created_at'])?></small>
               <?php if($reply['updated_at']):?><br><small class="text-warning">(已編輯: <?=e($reply['updated_at'])?>)</small><?php endif;?>
             </div>
           </div>
           <?php if($reply['content']):?><p class="mb-1"><?=nl2br(autolink($reply['content']))?></p><?php endif;?>
           <?php if($reply['image']):?>
             <?php 
               $replyImageSize = file_exists(__DIR__.'/'.$reply['image']) ? filesize(__DIR__.'/'.$reply['image']) : 0;
             ?>
             <div class="mb-1">
               <img src="<?=e($reply['image'])?>" class="img-fluid rounded chat-img clickable-image" data-bs-toggle="modal" data-bs-target="#imageModal" data-image-src="<?=e($reply['image'])?>" style="cursor: pointer;">
               <div class="mt-1">
                 <small class="text-muted">圖片大小: <?=formatFileSize($replyImageSize)?></small>
               </div>
             </div>
           <?php endif;?>
           <?php if($reply['file']):?>
             <?php 
               $fileParts = explode('|', $reply['file']);
               $filePath = $fileParts[0];
               $originalName = isset($fileParts[1]) ? $fileParts[1] : basename($filePath);
               $fileIcon = getFileIcon($originalName);
               $fileSize = file_exists(__DIR__.'/'.$filePath) ? filesize(__DIR__.'/'.$filePath) : 0;
               $fileName = basename($filePath);
             ?>
             <div class="file-attachment mb-1">
               <div class="card border-light bg-white">
                 <div class="card-body py-1 px-2">
                   <div class="d-flex align-items-center">
                     <span class="me-2"><?=$fileIcon?></span>
                     <div class="flex-grow-1">
                       <div class="small fw-medium"><?=e($originalName)?></div>
                       <small class="text-muted"><?=formatFileSize($fileSize)?></small>
                     </div>
                     <div class="btn-group" role="group">
                       <?php if(strtolower(pathinfo($originalName, PATHINFO_EXTENSION)) === 'pdf'): ?>
                         <button type="button" class="btn btn-sm btn-outline-info pdf-preview-btn" 
                                 data-pdf-src="pdf_viewer.php?file=<?=urlencode($fileName)?>" 
                                 data-pdf-name="<?=e($originalName)?>">預覽</button>
                       <?php endif; ?>
                       <a href="download.php?file=<?=urlencode($fileName)?>&name=<?=urlencode($originalName)?>" class="btn btn-sm btn-outline-primary">下載</a>
                     </div>
                   </div>
                 </div>
               </div>
             </div>
           <?php endif;?>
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

<!-- 圖片放大 Modal -->
<div class="modal fade" id="imageModal" tabindex="-1" aria-labelledby="imageModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="imageModalLabel">圖片預覽</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body text-center">
        <img id="modalImage" src="" alt="預覽圖片" class="modal-image">
      </div>
      <div class="modal-footer">
        <a id="downloadLink" href="" download class="btn btn-primary">下載圖片</a>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">關閉</button>
      </div>
    </div>
  </div>
</div>

<!-- PDF預覽 Modal -->
<div class="modal fade" id="pdfModal" tabindex="-1" aria-labelledby="pdfModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered" id="pdfModalDialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="pdfModalLabel">PDF預覽</h5>
        <div class="btn-group me-2">
          <button type="button" class="btn btn-sm btn-outline-secondary" id="pdfMaximizeBtn" title="最大化">
            <svg width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
              <path d="M1.5 1a.5.5 0 0 0-.5.5v4a.5.5 0 0 1-1 0v-4A1.5 1.5 0 0 1 1.5 0h4a.5.5 0 0 1 0 1h-4zM10 .5a.5.5 0 0 1 .5-.5h4A1.5 1.5 0 0 1 16 1.5v4a.5.5 0 0 1-1 0v-4a.5.5 0 0 0-.5-.5h-4a.5.5 0 0 1-.5-.5zM.5 10a.5.5 0 0 1 .5.5v4a.5.5 0 0 0 .5.5h4a.5.5 0 0 1 0 1h-4A1.5 1.5 0 0 1 0 14.5v-4a.5.5 0 0 1 .5-.5zm15 0a.5.5 0 0 1 .5.5v4a1.5 1.5 0 0 1-1.5 1.5h-4a.5.5 0 0 1 0-1h4a.5.5 0 0 0 .5-.5v-4a.5.5 0 0 1 .5-.5z"/>
            </svg>
          </button>
          <button type="button" class="btn btn-sm btn-outline-secondary" id="pdfRestoreBtn" title="還原" style="display: none;">
            <svg width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
              <path d="M2.5 0a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-12a2 2 0 0 0-2-2h-11zm5 2h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1v-4a1 1 0 0 1 1-1zm-5 1a1 1 0 0 1 1-1h2v2h-3v-1zm0 3v3h3v-3h-3zm0 4v3a1 1 0 0 1-1-1v-2h1zm4 3v-3h3v2a1 1 0 0 1-1 1h-2z"/>
            </svg>
          </button>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-0">
        <iframe id="pdfViewer" src="" style="width: 100%; height: 80vh; border: none;"></iframe>
      </div>
      <div class="modal-footer">
        <a id="pdfDownloadLink" href="" download class="btn btn-primary">下載PDF</a>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">關閉</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
  // 檢測Safari瀏覽器
  const isSafari = /^((?!chrome|android).)*safari/i.test(navigator.userAgent);
  
  // 圖片點擊事件
  document.querySelectorAll('.clickable-image').forEach(img => {
    img.addEventListener('click', function() {
      const imageSrc = this.dataset.imageSrc;
      const modalImage = document.getElementById('modalImage');
      const downloadLink = document.getElementById('downloadLink');
      
      modalImage.src = imageSrc;
      downloadLink.href = imageSrc;
      downloadLink.download = imageSrc.split('/').pop();
    });
  });

  // PDF預覽按鈕點擊事件
  document.querySelectorAll('.pdf-preview-btn').forEach(btn => {
    btn.addEventListener('click', function() {
      const pdfSrc = this.dataset.pdfSrc;
      const pdfName = this.dataset.pdfName;
      const pdfViewer = document.getElementById('pdfViewer');
      const pdfDownloadLink = document.getElementById('pdfDownloadLink');
      const pdfModalLabel = document.getElementById('pdfModalLabel');
      
      // 從 PDF 預覽 URL 中提取檔案名稱，用於下載連結
      const urlParams = new URLSearchParams(pdfSrc.split('?')[1]);
      const fileName = urlParams.get('file');
      
      // 設置iframe源和下載鏈接
      pdfViewer.src = pdfSrc;
      pdfDownloadLink.href = `download.php?file=${encodeURIComponent(fileName)}&name=${encodeURIComponent(pdfName)}`;
      pdfDownloadLink.download = pdfName;
      pdfModalLabel.textContent = `PDF預覽 - ${pdfName}`;
      
      // Safari 特殊處理：如果 PDF 預覽失敗，提供備用方案
      if (isSafari) {
        pdfViewer.onerror = function() {
          this.style.display = 'none';
          const errorMsg = document.createElement('div');
          errorMsg.className = 'alert alert-warning text-center';
          errorMsg.innerHTML = `
            <h5>Safari PDF 預覽限制</h5>
            <p>您的瀏覽器可能無法直接預覽此 PDF。</p>
            <a href="${pdfDownloadLink.href}" class="btn btn-primary">點擊下載查看</a>
          `;
          this.parentNode.appendChild(errorMsg);
        };
      }
      
      // 顯示modal
      const pdfModal = new bootstrap.Modal(document.getElementById('pdfModal'));
      pdfModal.show();
    });
  });

  // PDF最大化功能
  const pdfModal = document.getElementById('pdfModal');
  const pdfModalDialog = document.getElementById('pdfModalDialog');
  const pdfMaximizeBtn = document.getElementById('pdfMaximizeBtn');
  const pdfRestoreBtn = document.getElementById('pdfRestoreBtn');
  const pdfViewer = document.getElementById('pdfViewer');

  // 最大化按鈕點擊事件
  pdfMaximizeBtn.addEventListener('click', function() {
    pdfModalDialog.classList.add('pdf-fullscreen');
    pdfMaximizeBtn.style.display = 'none';
    pdfRestoreBtn.style.display = 'inline-block';
    
    // 禁用modal背景點擊關閉
    pdfModal.setAttribute('data-bs-backdrop', 'false');
  });

  // 還原按鈕點擊事件
  pdfRestoreBtn.addEventListener('click', function() {
    pdfModalDialog.classList.remove('pdf-fullscreen');
    pdfMaximizeBtn.style.display = 'inline-block';
    pdfRestoreBtn.style.display = 'none';
    
    // 恢復modal背景點擊關閉
    pdfModal.setAttribute('data-bs-backdrop', 'true');
  });

  // ESC鍵退出全螢幕
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && pdfModalDialog.classList.contains('pdf-fullscreen')) {
      pdfRestoreBtn.click();
    }
  });

  // Modal關閉時重置狀態
  pdfModal.addEventListener('hidden.bs.modal', function() {
    const modalBody = pdfModal.querySelector('.modal-body');
    
    // 清空 iframe
    pdfViewer.src = '';
    pdfViewer.style.display = 'block';
    
    // 移除可能的錯誤訊息
    const errorMsg = modalBody.querySelector('.alert');
    if (errorMsg) {
      errorMsg.remove();
    }
    
    // 重置全螢幕狀態
    pdfModalDialog.classList.remove('pdf-fullscreen');
    pdfMaximizeBtn.style.display = 'inline-block';
    pdfRestoreBtn.style.display = 'none';
    pdfModal.setAttribute('data-bs-backdrop', 'true');
  });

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
