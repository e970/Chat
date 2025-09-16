# 🌟 多功能聊天室系統

支援討論串回復、檔案上傳、多房間的現代化聊天應用

![PHP](https://img.shields.io/badge/PHP-8%2B-blue)
![SQLite](https://img.shields.io/badge/SQLite-3-green)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5-purple)
![License](https://img.shields.io/badge/License-MIT-yellow)

## 🚀 主要功能

### 💬 討論串功能
支援針對特定訊息進行回復，形成有組織的討論串結構，讓對話更有條理。

### 🖼️ 圖片與檔案上傳
支援上傳多種格式：
- **圖片**: JPG、PNG、GIF、WebP （可點擊放大預覽）
- **文件**: PDF、ZIP、RAR、7Z、DOC、DOCX、XLS、XLSX、PPT、PPTX、TXT
- 自動檔案分類和圖標顯示
- 原始檔名保留和檔案大小顯示

### 🏠 多房間系統
支援 0-999 房間號，用戶可以在不同房間間切換，適合不同主題討論。

### 🔗 智能鏈接識別
自動識別訊息中的 URL 並轉換為可點擊的鏈接，支援在新視窗開啟。

### 🔐 安全機制
內建 CSRF 防護、XSS 防護、檔案上傳安全檢查等多重安全機制。

## ⚙️ 系統需求

- 🐘 **PHP 7.4+** (建議 8.0+)
- 🗄️ **SQLite** 支援 (一般 PHP 安裝都包含)
- 🌐 **Web Server** (Apache、Nginx 或內建伺服器)
- 📁 **檔案權限** (data/ 目錄需要寫入權限)
- 📱 **現代瀏覽器** (支援 ES6+)

## 📦 安裝步驟

### 1. 下載檔案
```bash
git clone [repository-url] chat-app
cd chat-app
```

### 2. 設定權限
```bash
chmod -R 755 .
chmod -R 777 data/
```

### 3. 啟動伺服器
```bash
php -S localhost:8000
```

### 4. 訪問應用
瀏覽器開啟: `http://localhost:8000`

## 📖 使用說明

### 💬 發表訊息
1. 在「發表訊息」區域填入暱稱
2. 輸入訊息內容（最多 1000 字）
3. 可選擇上傳圖片或檔案
4. 點擊「送出」按鈕發表

### 📎 檔案上傳功能
- **圖片檔案**: 自動顯示預覽，可點擊放大
- **其他檔案**: 顯示檔案圖標、原始檔名和大小
- **下載**: 點擊「下載」按鈕可下載檔案
- **支援格式**: 
  - 圖片: jpg, jpeg, png, gif, webp
  - 文件: pdf, zip, rar, 7z, doc, docx, xls, xlsx, ppt, pptx, txt

### 🔄 回復討論串
1. 找到想要回復的訊息
2. 點擊該訊息下方的「回復」按鈕
3. 在彈出的表單中填寫回復內容
4. 可同時上傳圖片或檔案
5. 點擊「送出回復」或「取消」

> 💡 **提示**: 回復會顯示在原訊息下方，有縮排效果便於識別

### 🏠 切換房間
1. 在導航欄右側找到房間號輸入框
2. 輸入 0-999 之間的房間號
3. 點擊「切換」按鈕
4. 系統會自動跳轉到指定房間

### 🛠️ 管理功能
1. 點擊導航欄的「管理」按鈕
2. 進入管理頁面 (admin.php)
3. 可以查看和管理所有訊息
4. 支援刪除不當內容等操作

## 📂 檔案結構

```
chat-app/
├── index.php              # 主要聊天頁面
├── admin.php              # 管理後台
├── db.php                 # 數據庫連接和配置
├── README.md              # 使用說明文件
└── data/
    ├── guestbook.sqlite   # SQLite 數據庫檔案
    └── uploads/           # 上傳檔案存放目錄
        ├── 20250915062354_b968af84.png
        ├── 20250915170920_0864ba.jpeg
        ├── 20250915181402_359c99.png
        ├── 20250915215124_e20e0d.jpeg
        └── ...            # 其他上傳的檔案
```

## 🗃️ 數據庫結構

### messages 表

| 欄位名稱 | 類型 | 說明 |
|----------|------|------|
| id | INTEGER | 主鍵，自動遞增 |
| room | INTEGER | 房間號 (0-999) |
| name | TEXT | 用戶暱稱 |
| content | TEXT | 訊息內容 |
| image | TEXT | 圖片路徑 |
| created_at | TEXT | 建立時間 |
| ip | TEXT | 用戶 IP 地址 |
| ua | TEXT | 用戶代理字串 |
| **parent_id** | INTEGER | **父訊息 ID (用於回復功能)** |
| **file** | TEXT | **檔案路徑和原始檔名** |

## 🔒 安全機制

### 🛡️ CSRF 防護
所有表單都包含 CSRF Token，防止跨站請求偽造攻擊。

### 🚫 XSS 防護
所有輸出都經過 `htmlspecialchars()` 處理，防止腳本注入。

### 📎 檔案安全
- 嚴格檢查上傳檔案類型，防止惡意檔案上傳
- 檔案重命名機制，避免路徑遍歷攻擊
- 檔案大小限制和格式驗證

### 🗂️ SQL 注入防護
使用 PDO 預處理語句，防止 SQL 注入攻擊。

## ❓ 常見問題

### Q: 出現「database is readonly」錯誤

**解決方案：**
```bash
chmod 777 data/
chmod 666 data/guestbook.sqlite
```
確保 Web 伺服器有寫入 data 目錄和數據庫檔案的權限。

### Q: 檔案上傳失敗

**可能原因：**
- 檔案格式不支援
- uploads 目錄沒有寫入權限
- 檔案大小超過 PHP 限制

**解決方案：**
```bash
chmod 777 data/uploads/
```

檢查 PHP 設定：
```bash
php -i | grep -E "(upload_max_filesize|post_max_size|max_file_uploads)"
```

### Q: 出現「no such column: parent_id」或「no such column: file」錯誤

**解決方案：**
應用程式會自動檢測並添加缺失的欄位。如果仍有問題，可手動執行：

```sql
ALTER TABLE messages ADD COLUMN parent_id INTEGER DEFAULT NULL;
ALTER TABLE messages ADD COLUMN file TEXT DEFAULT NULL;
```

### Q: 如何備份數據

**備份方法：**
1. 複製整個 `data/` 目錄
2. 特別注意備份 `guestbook.sqlite` 檔案
3. 同時備份 `uploads/` 目錄中的所有檔案

```bash
cp -r data/ backup_$(date +%Y%m%d)/
```

## 🔧 開發說明

### 技術棧
- **後端**: PHP 8+ with PDO
- **數據庫**: SQLite 3
- **前端**: Bootstrap 5 + Vanilla JavaScript
- **安全**: CSRF Protection, XSS Prevention

### 核心特性
- 響應式設計，支援行動裝置
- 即時表單驗證
- 檔案自動分類和重命名
- 分頁機制
- 討論串樹狀結構
- 智能URL鏈接識別
- 圖片Modal預覽功能

### 新功能 (v1.1.0)
- ✨ 支援多種檔案格式上傳
- 🔗 自動URL鏈接轉換
- 🖼️ 圖片點擊放大功能
- 📁 檔案圖標和大小顯示
- 🎨 改進檔案附件UI設計

## 📋 版本資訊

### v1.1.0 (2025-09-15)
- ✨ 新增多種檔案格式上傳支援 (PDF, ZIP, RAR, DOC 等)
- 🔗 自動識別並轉換URL為可點擊鏈接
- 🖼️ 圖片點擊Modal放大預覽功能
- 📁 檔案附件圖標和大小顯示
- 🎨 改進檔案附件UI設計
- 🔧 數據庫結構自動遷移功能

### v1.0.0 (2025-09-15)
- ✨ 新增討論串回復功能
- 🎨 改進用戶界面設計
- 🔧 優化數據庫結構
- 📱 增強響應式設計
- 🛡️ 強化安全機制

## 🤝 貢獻指南

1. Fork 本專案
2. 建立功能分支 (`git checkout -b feature/AmazingFeature`)
3. 提交更改 (`git commit -m 'Add some AmazingFeature'`)
4. 推送到分支 (`git push origin feature/AmazingFeature`)
5. 開啟 Pull Request

## 📄 License

本專案採用 MIT License - 詳見 [LICENSE](LICENSE) 文件

## 🙏 致謝

- [Bootstrap](https://getbootstrap.com/) - 前端框架
- [PHP](https://www.php.net/) - 後端語言
- [SQLite](https://www.sqlite.org/) - 數據庫

---

## 🎉 開始使用吧！

現在您已經了解了所有功能，快去體驗這個功能豐富的聊天室系統吧！

主要特色：
- 💬 支援討論串回復
- 📎 多種檔案格式上傳
- 🖼️ 圖片點擊放大預覽  
- 🔗 智能URL鏈接識別
- 🏠 多房間系統
- 📱 完全響應式設計

如有任何問題或建議，歡迎提出 Issue 或 Pull Request。

---

*© 2025 聊天室系統 - 使用 PHP & SQLite 構建*