# 🌟 多功能聊天室系統

支援討論串回復、圖片上傳、多房間的現代化聊天應用

![PHP](https://img.shields.io/badge/PHP-8%2B-blue)
![SQLite](https://img.shields.io/badge/SQLite-3-green)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5-purple)
![License](https://img.shields.io/badge/License-MIT-yellow)

## 🚀 主要功能

### 💬 討論串功能
支援針對特定訊息進行回復，形成有組織的討論串結構，讓對話更有條理。

### 🖼️ 圖片上傳
支援上傳 JPG、PNG、GIF、WebP 格式圖片，自動處理檔案命名和存儲。

### 🏠 多房間系統
支援 0-999 房間號，用戶可以在不同房間間切換，適合不同主題討論。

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
3. 可選擇上傳圖片
4. 點擊「送出」按鈕發表

### 🔄 回復討論串
1. 找到想要回復的訊息
2. 點擊該訊息下方的「回復」按鈕
3. 在彈出的表單中填寫回復內容
4. 點擊「送出回復」或「取消」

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
    └── uploads/           # 上傳圖片存放目錄
        ├── 20250915062354_b968af84.png
        ├── 20250915170920_0864ba.jpeg
        └── ...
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

## 🔒 安全機制

### 🛡️ CSRF 防護
所有表單都包含 CSRF Token，防止跨站請求偽造攻擊。

### 🚫 XSS 防護
所有輸出都經過 `htmlspecialchars()` 處理，防止腳本注入。

### 📎 檔案安全
嚴格檢查上傳檔案類型，防止惡意檔案上傳。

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

### Q: 圖片上傳失敗

**可能原因：**
- 檔案格式不支援（只支援 jpg, jpeg, png, gif, webp）
- uploads 目錄沒有寫入權限
- 檔案大小超過 PHP 限制

**解決方案：**
```bash
chmod 777 data/uploads/
```

### Q: 如何備份數據

**備份方法：**
1. 複製整個 `data/` 目錄
2. 特別注意備份 `guestbook.sqlite` 檔案
3. 同時備份 `uploads/` 目錄中的圖片

```bash
cp -r data/ backup_$(date +%Y%m%d)/
```

### Q: 出現「no such column: parent_id」錯誤

**解決方案：**
這表示您的數據庫是舊版本，需要更新結構：

1. 刪除現有數據庫（如果不需要保留數據）：
   ```bash
   rm data/guestbook.sqlite
   ```

2. 或者手動添加欄位（保留現有數據）：
   ```sql
   ALTER TABLE messages ADD COLUMN parent_id INTEGER DEFAULT NULL;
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
- 圖片自動壓縮和重命名
- 分頁機制
- 討論串樹狀結構

### API 端點
- `POST /` - 發表新訊息或回復
- `GET /?room={id}` - 切換房間
- `GET /admin.php` - 管理介面

## 📋 版本資訊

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

如有任何問題或建議，歡迎提出 Issue 或 Pull Request。

**聯絡方式**: [在此添加您的聯絡資訊]

---

*© 2025 聊天室系統 - 使用 PHP & SQLite 構建*