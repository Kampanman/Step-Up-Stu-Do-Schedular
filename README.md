# Step-Up-Stu-Do-Schedular

分散学習（間隔反復／ステップアップ学習）のサイクルに基づき、初回学習日から2回目〜5回目の復習スケジュールを自動算出・管理できる個人向け学習スケジュール管理Webアプリケーションです。

![Step-Up-Stu-Do-Schedular](images/Bunner_Step-Up-Stu-Do-Schedular.png)

## 📚 概要

「学んだ内容を最適なタイミングで復習し、記憶を定着させる」ことを目的としたスケジュール管理ツールです。
初回学習日と復習間隔を設定するだけで、2回目〜5回目までの復習予定日を自動計算します。さらに、特定の日に学習タスクが集中しすぎないよう、1日の予定件数を自動で調整する重複回避ロジックを備えています。

## ✨ 主な機能

- **Step-Up 学習サイクルの自動生成**
  - 初回学習日と復習間隔（デフォルト：`+1日`、`+3日`、`+7日`、`+14日`、任意に変更可能）から2回目〜5回目の学習予定日を自動算出
  - 同一日に4件以上の学習予定が重ならないよう、3件未満の空き日へ自動で調整する重複回避機能
- **学習スケジュール照会**
  - 指定日（デフォルトは本日）に実施すべき学習内容（初回〜5回目）を一覧表示
  - キーワードによるスケジュール検索機能
  - Step-Up 学習サイクルの目安ガイド表示
- **学習記録の登録・編集・実施状況管理（CRUD）**
  - 学習した事項・具体的な内容の登録、閲覧、編集、削除
  - 各学習回（初回〜5回目）の実施済み／未実施の切り替え（前の回が完了していないと次の回をチェックできない順序制御付き）
  - 予定日より遅れて実施済みにした場合、以降の未実施予定日を実施日（本日）基準で自動再計算
  - 一定期間（60日以上）経過した学習データの整理・一括削除機能
- **CSVエクスポート**
  - 登録されている学習スケジュール一覧をCSVファイル（BOM付きUTF-8）としてダウンロード可能
- **アカウント管理・認証機能**
  - 新規会員登録・ログイン認証（`password_hash` によるパスワード保護）
  - ランダム英数字による二段階認証
  - ユーザー情報設定・アカウント削除機能
  - 管理者機能（アカウントID `1` のユーザーのみ、他ユーザーのステータス確認・利用停止／再開・削除が可能）

## 📋 システム要件

- **Webサーバー / PHP環境**：PHP 7.4 以上（PHP 8.x 推奨、PDO MySQL拡張が有効であること）
- **データベース**：MySQL 5.7 以上 または MariaDB
- **ブラウザ**：モダンなWebブラウザ（Chrome、Firefox、Safari、Edgeなど）
  - フロントエンドライブラリ（Vue.js、Vuetify、Axios、Moment.js、Google Fonts / Material Icons）はCDN経由で読み込むため、動作にはインターネット接続が必要です。

## 🚀 インストール・セットアップ方法

### 1. リポジトリのクローン

```bash
git clone https://github.com/yourusername/Step-Up-Stu-Do-Schedular.git
cd Step-Up-Stu-Do-Schedular
```

### 2. データベースの準備

MySQL（または phpMyAdmin 等）でデータベースを作成し、`sql/` フォルダ内のSQLファイルをインポートします。

```sql
CREATE DATABASE crud CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
```

その後、以下の順序でSQLファイルをインポートしてください。

1. `sql/wsds_accounts.sql`（アカウントテーブルおよびサンプルデータ）
2. `sql/wsds_notes.sql`（学習スケジュールテーブル）

> [!NOTE]
> データベース名は任意です。`crud` 以外の名前を使用する場合は、次の手順で設定ファイルを変更してください。

### 3. データベース接続設定

[`server/db.php`](server/db.php) を開き、ご自身の環境に合わせて接続情報を編集してください。

```php
$dsn = 'localhost';   // ホスト名
$dbname = 'crud';     // 作成したデータベース名
$username = 'root';   // DBユーザー名
$password = '';       // DBパスワード
```

### 4. アプリケーションの起動

XAMPP / MAMP / Apache / Nginx などのドキュメントルートに配置するか、プロジェクト直下で PHP のビルトインサーバーを起動します。

```bash
php -S localhost:8000
```

ブラウザで以下のURLにアクセスするとログイン画面が表示されます。

```
http://localhost:8000/pages/login.php
```

## 💡 使い方

### ログイン・会員登録

- **新規登録**：ログイン画面の案内から会員登録ページへ進み、ユーザー名・ログインID（メールアドレス形式）・パスワード（英数字混在6〜16文字）などを登録します。
- **サンプルアカウントで試す**：`sql/wsds_accounts.sql` にテスト用アカウントが含まれています。
  - 管理者サンプル：`kampanman.newsoul@mymail.com` / パスワード：`Kampan1234`
- **二段階認証**：ID・パスワード認証後、画面に表示されるランダム英数字を入力してマイページへ進みます。

### 基本的な操作（マイページ）

1. **学習内容の登録**：画面上部の切替ボタンから「学習内容の登録と編集」へ切り替え、「新規登録」から初回学習日・復習間隔・学習事項・具体的な内容を入力して登録します。
2. **本日のスケジュール確認**：「学習スケジュールの照会」画面で、本日（またはプルダウンで選択した日付）に復習すべき学習事項を確認できます。
3. **実施状況の記録**：学習テーブルのチェック操作で各回（初回〜5回目）を「実施済」に更新できます。予定より遅れて実施した場合は、以降の予定日が自動で再調整されます。
4. **CSVダウンロード**：登録済みスケジュールをCSV形式でバックアップ・出力できます。

## 🛠️ 技術仕様

- **バックエンド**：PHP（PDO / セッション管理）
- **データベース**：MySQL（InnoDB / utf8mb4）
- **フロントエンド**：HTML5、CSS3、JavaScript（ES Modules）
- **主要ライブラリ（CDN）**：
  - Vue.js 2.x
  - Vuetify 2.x
  - Axios
  - Moment.js

## 📂 ファイル構成

```text
Step-Up-Stu-Do-Schedular/
├── images/                          # バナー画像・ファビコン
│   ├── Bunner_Step-Up-Stu-Do-Schedular.png
│   └── StuDuSchedular_favicon.ico
├── pages/                           # 各画面（PHP）
│   ├── login.php                    # ログインページ
│   ├── regist.php                   # 会員登録ページ
│   ├── alphanumeric_confirm.php     # 二段階認証ページ
│   └── ownMyPage/
│       ├── index.php                # マイページ（スケジュール照会・登録・編集）
│       └── settings.php             # ユーザー情報設定・管理ページ
├── server/                          # サーバーサイド共通処理・API
│   ├── db.php                       # DB接続設定
│   ├── functions.php                # 共通関数（日付計算・重複回避等）
│   ├── properties.php               # アプリ名・アセット・CDN設定
│   └── api/                         # Ajax用APIエンドポイント
│       ├── accountRegist.php        # 会員登録API
│       ├── accountUpdate.php        # アカウント更新・削除・停止API
│       ├── confirmJudge.php         # 二段階認証完了API
│       ├── getAccounts.php          # ユーザー一覧取得API
│       ├── loginJudge.php           # ログイン判定API
│       └── scheduleCRUD.php         # スケジュールCRUD・実施切替API
├── sql/                             # データベース構築用SQLダンプ
│   ├── wsds_accounts.sql            # アカウントテーブル定義＆テストデータ
│   └── wsds_notes.sql               # 学習ノートテーブル定義
├── static/                          # 静的アセット
│   ├── css/                         # スタイルシート
│   └── js/                          # Vueコンポーネント・各種モジュール
└── README.md                        # このファイル
```

## 🤝 コントリビューション

バグ報告や機能改善の提案は、GitHub の Issues や Pull Request にて歓迎します。

## 📄 ライセンス

MIT License

---

**Happy Step-Up Learning! 📚✨**
