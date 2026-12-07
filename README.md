# 📝 techmeets-blog

techmeets の Week 6〜17 で作成するブログアプリのリポジトリです。
Week 6 では、Docker（Docker Compose）を使って Laravel の開発環境を構築しました。
Week 7 では、Laravel の MVC を使って、ブログ・商品管理・イベント予約の3つの機能を作成しました。
Week 8 では、Laravel Breeze でユーザー認証を追加し、ブログを会員制にして、コメント機能を作成しました。
Week 9 では、Repository / Service パターンでコントローラーを整理し、タスク管理機能を最初からその設計で追加しました。
Week 10 では、ブログの投稿を API（JSON）として公開し、React（`my-frontend/`）から一覧の表示と新規投稿ができるようにしました。
Week 11 では、このアプリを AWS（EC2・RDS・S3）にデプロイし、インターネットからアクセスできる本番環境を作りました。投稿には画像を付けられるようにし、画像は S3 に保存しています。

🌐 本番環境：https://et-blog.com

---

## ✨ 機能（Week 13）

### 基本課題：独自ドメインと HTTPS で公開

公開 URL：https://et-blog.com

ブラウザ → EC2 の Nginx（80 / 443）→ Docker の nginx（127.0.0.1:8000）→ app（Laravel）

### 練習課題1：コマンドで動作確認

#### `dig et-blog.com +short`

`13.236.170.164` が返ってきた。これは EC2のElastic IP で、DNSが正しく設定されていることがわかる。

#### `curl -I https://et-blog.com`

- `200 OK`：HTTPSでページを正しく返せている
- `Server`：返事を返したのはEC2のNginx
- `Content-Type`：返ってきた中身はHTML

#### `sudo certbot certificates`

有効期限は 2027年3月7日。対象のドメインは et-blog.com  と www.et-blog.com。
自動更新は `certbot.timer` が1日2回、期限を確認している。
`systemctl status certbot.timer` でタイマーが 作動していること、`sudo certbot renew --dry-run` で更新のテストが成功していることを確認した。　

### 練習課題2：www なしに統一

`https://www.et-blog.com` にアクセスすると、https://et-blog.com に転送された。
そのために、Nginx に www.et-blog.com 専用の server ブロックを追加し、et-blog.comへ転送されるようにした。

---

## ✨ 機能（Week 11）

### 基本課題：Laravel アプリを AWS にデプロイ

Week 6 から使っている Docker Compose の構成を、そのまま AWS の EC2 で動かしました。データベースだけは、EC2 の中の MySQL コンテナではなく、AWS が管理する RDS を使っています。公開しているのは Laravel の画面（Blade）だけで、Week 10 の React（`my-frontend/`）は本番には出していません。

```
ブラウザ
   │ http（80番）
   ▼
EC2（Ubuntu・t3.micro・Elastic IP 13.236.170.164）
   ├── nginx コンテナ（80番で受け付ける）
   └── app コンテナ（PHP-FPM / Laravel）
          │ 3306番（同じネットワークの中だけ）        │ https（アクセスキーで認証）
          ▼                                         ▼
   RDS（MySQL 8.4・db.t3.micro）            S3（投稿の画像）
```

| サービス | 使い方 |
|---|---|
| EC2 | Laravel を動かすサーバー。Docker と Docker Compose を入れ、`nginx` と `app` の2つのコンテナを動かす |
| Elastic IP | EC2 の IP アドレスを固定する。EC2 を停止・開始しても `13.236.170.164` のまま変わらない（Week 13 でドメインを設定するときに使う） |
| RDS | 本番のデータベース（MySQL 8.4）。バックアップなどを AWS が管理してくれる。インターネットからは直接つながらない |
| S3 | 投稿に付けた画像の保存先 |
| AWS Budgets | 予算アラート（ゼロ支出予算）。費用が発生しそうなときにメールで知らせてくれる |

- リージョンはシドニー（`ap-southeast-2`）。無料プランのアカウントでは東京リージョンが使えないため、講師の指示でシドニーにした
- 本番の `docker-compose.yml` は、ローカル用から `db`・`phpmyadmin` サービスと、`app` の `depends_on: - db` を外したもの（EC2 の上でだけ変更し、リポジトリにはローカル用を置いている）
- 本番の `src/.env` は `APP_ENV=production`・`APP_DEBUG=false`。`true` のままだと、エラーが起きたときにコードや設定の中身が誰にでも見えてしまう

### 練習課題1：S3 に画像をアップロードする

投稿の作成画面（`/posts/create`）で画像を選べるようにし、選んだ画像を S3 に保存して、投稿の詳細ページ（`/posts/{id}`）に表示しました。

- 画像は `Storage::disk('s3')->put('images', ...)` で S3 に保存し、返ってきたパス（例：`images/xxxx.jpg`）を posts テーブルの `image_path` に保存する
- 画像は任意（`nullable|image|max:2048`）。画像以外のファイルや 2MB を超えるファイルはバリデーションで止める
- フォームに `enctype="multipart/form-data"` を付けた（付けないとファイルが送られない）
- S3 を操作するアクセスキーは、このバケットだけを操作できる IAM ユーザー（`myapp-s3-user`）で発行した。ポリシー（`myapp-uploads-access`）で許可しているのは、バケット `techmeets-blog-uploads-2026` の一覧（`s3:ListBucket`）と、中のファイルの取得・保存・削除（`s3:GetObject`・`s3:PutObject`・`s3:DeleteObject`）だけ。`AmazonS3FullAccess` は使っていない
- アクセスキーは `src/.env` にだけ書き、Git には含めていない

**画像の表示に `url()` ではなく `temporaryUrl()` を使った理由：** バケットは「パブリックアクセスをブロック」のままにしています。この状態で `Storage::disk('s3')->url()` の URL を `<img>` に入れると、誰でも見られる URL ではないので 403 エラーになり、画像が表示されません。表示するためにバケットを公開すると、URL を知っている人なら誰でもすべての画像を見られるようになります。そこで `temporaryUrl($post->image_path, now()->addMinutes(10))` を使い、アクセスキーの署名が付いた「10分間だけ使える URL」を画面を開くたびに作るようにしました。バケットは非公開のまま、画面を開いた人にだけ画像を見せられます。

### 練習課題2：セキュリティグループの設計

セキュリティグループは AWS のファイアウォールです。「最小権限の原則」に従い、必要なポートを、必要な相手にだけ開けています。許可していない通信は、すべて遮断されます。

#### EC2（`launch-wizard-2`）のインバウンドルール

| タイプ | ポート | ソース | 理由 |
|---|---|---|---|
| SSH | 22 | 自分の IP アドレス/32 | サーバーにログインして操作するのは自分だけなので、自分の IP からだけ許可する。`0.0.0.0/0`（全世界）にすると、世界中からパスワードや鍵を総当たりで試す攻撃（ブルートフォース攻撃）の的になる。`/32` は「この IP アドレス1つだけ」という意味 |
| HTTP | 80 | 0.0.0.0/0 | ブログは誰でも見られる公開サイトで、見に来る人の IP アドレスは前もってわからない。そのため全世界から許可する。80番の先にいるのは nginx だけで、データベースやサーバーの操作にはつながらない |
| HTTPS | 443 | 0.0.0.0/0 | Week 13 で独自ドメインを設定して HTTPS 化するときに使う。HTTP と同じく、誰でも見られる必要があるので全世界から許可する |

#### RDS（`rds-ec2-1`）のインバウンドルール

| タイプ | ポート | ソース | 理由 |
|---|---|---|---|
| MySQL/Aurora | 3306 | EC2 のセキュリティグループ（`ec2-rds-1`） | データベースに接続するのは EC2 の Laravel だけなので、EC2 からだけ許可する。IP アドレスではなくセキュリティグループで指定しているので、「このセキュリティグループが付いたサーバーからだけ」という意味になり、IP が変わっても設定を直さなくてよい。RDS の「パブリックアクセス」も「いいえ」にしているので、インターネットからは DB に直接つながらない |

RDS を作るときに「EC2 コンピューティングリソースに接続」を選んだので、EC2 側の `ec2-rds-1` と RDS 側の `rds-ec2-1` の2つのセキュリティグループが自動で作られました。

#### アウトバウンドルール（EC2 から外への通信）

| 送信先 | 理由 |
|---|---|
| すべて（0.0.0.0/0） | `apt`・`git clone`・`composer install`・Docker イメージのダウンロード・S3 への画像の保存など、EC2 から外へ取りに行く通信が必要なため。外から入ってくる通信はインバウンドルールで止めているので、出ていく通信は既定の「すべて許可」のままにしている |
| 3306 → RDS（`rds-ec2-1`） | Laravel から RDS に接続するため（`ec2-rds-1` に自動で作られたルール） |

#### あえて開けていないポート

| ポート | 開けていない理由 |
|---|---|
| 3306（EC2 側） | 本番では EC2 の中で MySQL を動かしていない。データベースは RDS にあり、EC2 からの通信だけを許可している |
| 8080（phpMyAdmin） | ブラウザからデータベースを操作できてしまう管理ツールなので、本番には置いていない（`docker-compose.yml` から外した） |
| 9000（PHP-FPM） | nginx から app コンテナへの通信は Docker のネットワークの中だけで行うので、外に開ける必要がない |

### 工夫したこと

- **費用を抑える**：EC2・RDS は使う日だけ起動し、作業が終わったら「停止」している（「終了」は削除なので押さない）。RDS は止めても7日で自動起動するので、使わない週は止め直す
- **パスワードやキーを外に出さない**：RDS のパスワードと S3 のアクセスキーは `src/.env` にだけ書く。`.env` は `.gitignore` に入っていて Git には含まれない
- **アップロードの上限を合わせた**：nginx（`client_max_body_size 10M`）と PHP（`upload_max_filesize=10M`）の上限を広げ、Laravel のバリデーション（2MB）で止めるようにした。nginx の既定は 1MB なので、そのままだと 1MB を超える画像で `413` エラーになる

---

## ✨ 機能（Week 10）

### 基本課題：投稿 API と React での一覧表示

Laravel の投稿を JSON で返す API を作り、React から axios で呼び出して一覧を表示しました。Laravel（`src/`）と React（`my-frontend/`）は、同じリポジトリに並べて置いています（モノレポ）。

| メソッド | URL | 内容 |
|---|---|---|
| GET | `/api/posts` | 投稿の一覧（新しい順・10件ずつ） |
| GET | `/api/posts/{id}` | 投稿1件（ないときは 404） |
| POST | `/api/posts` | 投稿の新規作成（タイトル・カテゴリー・本文は必須） |

- コントローラーは `App\Http\Controllers\Api\PostController`。Week 9 の設計どおり、読むだけ（一覧・1件）は `PostRepository`、作成は `PostService` を呼んでいる
- レスポンスは `PostResource` で形をそろえ、返すのは `id`・`title`・`category`・`content`・`user.name`・`created_at` だけにしている（投稿者のメールアドレスやパスワードは返さない）
- API にはログイン（認証）がないため、API から作った投稿は Seeder で作るテスト用ユーザー（`test@example.com`）の投稿として保存する

### 練習課題1：新規投稿フォーム

React のフォームからタイトル・カテゴリー・本文を POST で送り、保存できたら一覧を取り直して、再読み込みしなくても新しい投稿が表示されるようにしました。

### 練習課題2：コンポーネントの分割

```
App（posts の state と、一覧を取ってくる fetchPosts を持つ）
├── PostForm   … 入力して POST する。保存できたら onCreated() で App に知らせる
└── PostList   … posts を受け取り、map で並べる
     └── PostCard × 件数 … 投稿1件（タイトル・カテゴリー・本文・投稿者名）を表示する
```

**なぜこの単位で分けたのか：** 画面を「入力して送る（PostForm）」「一覧として並べる（PostList）」「投稿1件を見せる（PostCard）」という仕事ごとに分けました。PostCard は同じ形が投稿の数だけ繰り返されるので、1件分を部品にしておけば、将来の投稿詳細ページなどでも使い回せます。また、PostForm と PostList は兄弟のコンポーネントで、直接データをやり取りできません。そこで、一覧のデータ（`posts`）と取得する関数（`fetchPosts`）は共通の親である App に置き、PostList には props でデータを、PostForm には props で関数を渡しました。こうすることで、フォームで保存したときに App が一覧を取り直し、その結果が PostList に自動で反映されます。


### CORS（オリジン間リソース共有）

React の開発サーバー（`http://localhost:5173`）と Laravel（`http://localhost`）は、ポートが違うので「別のオリジン」です。ブラウザは、ログイン中のユーザーのデータを別のサイトに読まれないように、相手のサーバーが許可していない別オリジンのレスポンスを JavaScript に渡しません（curl や Postman ではこの制限はありません）。そこで `src/config/cors.php` の `allowed_origins` に `http://localhost:5173` だけを追加して、React からの読み取りを許可しました。`*`（すべて許可）にはしていません。

### 工夫したこと

- **カテゴリーも送るようにした**：posts テーブルの `category` は必須（NULL を許さない）なので、教材のタイトル・本文だけでは保存できない。API のバリデーション・`PostResource`・フォームの3か所にカテゴリーを追加した
- **Seeder を何回実行しても大丈夫にした**：テスト用ユーザーは `User::firstOrCreate()` で作るので、`db:seed` を2回実行してもメールアドレスの重複エラーにならない
- **存在しない投稿は 404**：`PostRepository::findById()` で `findOrFail()` を使っている

---

## ✨ 機能（Week 9）

### 基本課題：ブログを Repository / Service でリファクタリング

ブログ（`/posts`）の画面と動きは変えずに、中のコードの役割を分けました。

| クラス | 役割 |
|---|---|
| `PostController` | リクエストを受け取り、Service / Repository に渡して、画面を返すだけ |
| `PostService` | 作成・更新・削除の手順（トランザクションとログ）をまとめる |
| `PostRepository` | DB の読み書き（`Post::〜`）だけを担当する |
| `PostPolicy` | 「自分の投稿だけ編集・削除できる」というルールを1か所にまとめる |

Week 8 で `edit`・`update`・`destroy` の3か所に書いていた `abort(403)` は、`PostPolicy` と `Gate::authorize()` に置き換えました。

### 練習課題1：タスク管理（`/tasks`）

最初から Repository / Service / FormRequest / Policy の形で作りました。タスクはすべて **ログインが必要** で、**自分のタスクだけ** を見る・編集する・削除することができます。

| 機能 | URL | 内容 |
|---|---|---|
| タスク一覧 | `GET /tasks` | 自分のタスクを新しい順に表示。期限（なければ「期限なし」）と完了状態も表示 |
| タスク作成 | `GET /tasks/create` → `POST /tasks` | タイトル（必須）・詳細・期限を入力して作成 |
| タスク詳細 | `GET /tasks/{id}` | タイトル・詳細・期限・完了状態・作成日を表示（他人のタスクは 403） |
| タスク編集 | `GET /tasks/{id}/edit` → `PUT /tasks/{id}` | 自分のタスクだけ編集できる（他人のタスクは 403） |
| タスク削除 | `DELETE /tasks/{id}` | 確認ダイアログのあとに削除（他人のタスクは 403） |
| 完了の切り替え | `PATCH /tasks/{id}/toggle` | 一覧のボタンで「完了」⇔「未完了」を切り替える |

ユーザーを削除すると、そのユーザーのタスクも一緒に削除されます。

### 練習課題2：商品管理・予約のリファクタリング

Week 7 で作った `ProductController` と `ReservationController` を、Repository / Service / FormRequest を使う形に書き直しました。before / after は Week 9 のプルリクエストに記載しています。

### 設計（Week 9 で追加したクラス）

```
src/app/
├── Http/
│   ├── Controllers/   # 受け取って渡すだけ（Post・Product・Reservation・Task）
│   └── Requests/      # バリデーション（ProductRequest・ReservationRequest・TaskRequest）
├── Services/          # 業務の手順：トランザクション＋ログ（Post・Product・Reservation・Task）
├── Repositories/      # DB の読み書きだけ（Post・Product・Reservation・Task）
└── Policies/          # 認可のルール（PostPolicy・TaskPolicy）
```

コントローラーでの使い分けは、次のルールにそろえています。

| やること | 呼ぶ相手 |
|---|---|
| 読むだけ（一覧など） | Repository |
| 作る・変える・消す | Service（中で Repository を呼ぶ） |

### 工夫したこと

- **ER図を先に描いた**：タスク管理は、コードを書く前に ER 図でカラム・型・NULL を許すかを決めてから、マイグレーションを書いた
- **タスクは見るのも本人だけ**：投稿は誰でも見られるが、タスクは個人のものなので、`TaskPolicy` に `view` も用意し、`show` でも `Gate::authorize('view', $task)` をしている。一覧も Repository の `getByUser()` で自分のタスクだけを取得している
- **完了の切り替えを Service に置いた**：「今の状態の反対にする」という業務のルールは `TaskService::toggleComplete()` に書き、DB への保存は Repository の `update()` に任せた
- **期限は過去の日付も入れられるようにした**：`due_date` に「今日より後」のルールを付けると、期限が過ぎたタスクのタイトルを直すだけでも期限を変えないと保存できなくなる。そのため、ルールは `nullable|date` だけにした
- **重複していたバリデーションをまとめた**：商品の `store` と `update` に同じルールが2回書かれていたので、`ProductRequest` 1つにまとめた
- **N+1 対策を Repository に**：予約一覧の `with('event')` は、Repository の `getAll()` の中に入れている
- **`user_id`・`is_completed` はフォームから受け取らない**：`TaskRequest` のルールに入れず、`user_id` はコントローラーで `auth()->id()` を入れている（なりすまし防止）

---

## ✨ 機能（Week 8）

### 基本課題：会員制ブログ

| 機能 | URL | 内容 |
|---|---|---|
| ユーザー登録 | `GET /register` → `POST /register` | 名前・メールアドレス・パスワードで登録（Laravel Breeze） |
| ログイン | `GET /login` → `POST /login` | メールアドレスとパスワードでログイン |
| ログアウト | `POST /logout` | ブログ画面の上部のボタンからログアウト |
| ダッシュボード | `GET /dashboard` | ログイン後のページ（Breeze） |
| プロフィール編集 | `GET /profile` | 名前・メールアドレス・パスワードの変更（Breeze） |

ブログ（`/posts`）は、次のように変わりました。

| 操作 | 未ログイン | ログイン中 |
|---|---|---|
| 投稿一覧・投稿詳細を見る | ○ | ○ |
| 投稿を作成する | ✕（ログイン画面へ移動） | ○ |
| 投稿を編集・削除する | ✕（ログイン画面へ移動） | **自分の投稿だけ** ○（他人の投稿は 403） |

### 練習課題1：コメント機能（投稿詳細ページ）

| 機能 | URL | 内容 |
|---|---|---|
| コメント一覧 | `GET /posts/{id}` | 投稿詳細ページの下に、コメントと投稿者名・日時を表示。未ログインでも見られる |
| コメント投稿 | `POST /posts/{id}/comments` | ログインユーザーだけ投稿できる（1000文字まで） |
| コメント削除 | `DELETE /comments/{id}` | 自分のコメントだけ削除できる（他人のコメントは 403） |

投稿を削除すると、その投稿のコメントも一緒に削除されます。

### 練習課題2：セキュリティテスト

XSS・CSRF・SQLインジェクション・認証・認可・パスワード・`.env` の7項目をテストしました。結果は Week 8 のプルリクエストに記載しています。

### 工夫したこと

- **ルートの分け方**：`posts` の作成・編集・削除だけを `auth` ミドルウェアのグループに入れ、一覧と詳細は誰でも見られるようにした。`/posts/create` が `/posts/{post}` に吸い込まれないよう、ログインが必要なルートを先に書いている
- **認可チェックはコントローラーで行う**：編集・削除ボタンは投稿者にだけ表示するが、ボタンを隠すだけでは開発者ツールでフォームを書き換えれば送れてしまう。そのため `edit`・`update`・`destroy` のすべてで、投稿者とログインユーザーが違えば `abort(403)` にしている
- **投稿者の記録**：`user_id` はフォームから受け取らず、コントローラーで `auth()->id()` を入れている（他人になりすまして投稿できないようにするため）
- **ログアウトは POST**：ログアウトをリンク（GET）にすると、ほかのサイトから勝手にログアウトさせられる（CSRF）ため、`@csrf` 付きのフォームにしている
- **Week 7 の画面を残す**：Breeze が `layouts/app.blade.php` を上書きするため、Week 7 のレイアウトを `layouts/blog.blade.php` に移し、ブログ・商品・イベントの画面はそちらを使っている

---

## ✨ 機能（Week 7）

### 基本課題：ブログ（`/posts`）

| 機能 | URL | 内容 |
|---|---|---|
| 投稿一覧 | `GET /posts` | 新しい順に10件ずつ表示（ページネーション）。カテゴリーと本文の先頭100文字を表示 |
| 投稿詳細 | `GET /posts/{id}` | 本文の改行もそのまま表示 |
| 投稿作成 | `GET /posts/create` → `POST /posts` | タイトル・カテゴリー・本文を入力。未入力や文字数オーバーはエラーを表示 |
| 投稿編集 | `GET /posts/{id}/edit` → `PUT /posts/{id}` | 今の内容をフォームに表示し、更新後は詳細ページに戻る |
| 投稿削除 | `DELETE /posts/{id}` | 確認ダイアログで「OK」を押したときだけ削除 |

### 練習課題1：商品管理（`/products`）

| 機能 | URL | 内容 |
|---|---|---|
| 商品一覧 | `GET /products` | 表形式で10件ずつ表示。価格はカンマ区切り、在庫が0のときは「在庫切れ」と表示 |
| 商品詳細 | `GET /products/{id}` | 説明が空のときは「説明はありません」と表示 |
| 商品登録 | `GET /products/create` → `POST /products` | 商品名・カテゴリー・価格・在庫数・説明（任意）を入力。価格と在庫数は0以上の整数のみ |
| 商品編集 | `GET /products/{id}/edit` → `PUT /products/{id}` | 今の内容をフォームに表示し、更新後は詳細ページに戻る |
| 商品削除 | `DELETE /products/{id}` | 確認ダイアログで「OK」を押したときだけ削除 |

### 練習課題2：イベント予約（`/events`・`/reservations`）

| 機能 | URL | 内容 |
|---|---|---|
| イベント一覧 | `GET /events` | 開催日時の早い順に表示 |
| イベント詳細 | `GET /events/{id}` | イベントの情報と、予約フォームを表示 |
| 予約作成 | `POST /reservations` | 名前・メールアドレス・人数（1〜10人）・日時を入力。過去の日時や存在しないイベントへの予約はエラーにする |
| 予約一覧 | `GET /reservations` | 新しい順に表示。イベント名から、そのイベントの詳細ページに移動できる |
| 予約キャンセル | `DELETE /reservations/{id}` | 確認ダイアログで「OK」を押したときだけ削除 |

イベントの登録画面はありません。イベントは phpMyAdmin で `events` テーブルに直接追加します（[セットアップ手順](#-セットアップ手順)の手順8を参照）。

### 工夫したこと

- **入力チェック**：`$request->validate()` で入力をチェックし、エラーのときは入力した値を `old()` で残したままフォームに戻す
- **エラーメッセージの日本語化**：`lang/ja/validation.php` を作り、エラーメッセージを日本語で表示する。予約フォームでは、項目名を「名前」に上書きしている
- **XSS 対策**：画面への出力は `{{ }}` でエスケープする。改行を表示するところだけ `{!! nl2br(e(...)) !!}` を使い、エスケープしてから改行を `<br>` に変えている
- **CSRF 対策**：すべてのフォームに `@csrf` を付けている
- **削除の確認ダイアログ**：タイトルなどは JavaScript に直接埋め込まず、`data-name` 属性から読み取る
- **テーブルの関連付け**：予約は `event_id` でイベントとつながっている（外部キー制約あり）。モデルに `hasMany` / `belongsTo` を書き、予約一覧では `with('event')` で N+1 問題を防いでいる
- **タイムゾーン**：`config/app.php` を `Asia/Tokyo` にして、日時を日本時間で保存・表示する

---

## 📸 スクリーンショット

### ブログ

| 投稿一覧 | 投稿詳細 |
|---|---|
| ![投稿一覧](docs/images/posts-index.jpg) | ![投稿詳細](docs/images/posts-show.png) |

| 入力エラー |
|---|
| ![入力エラー](docs/images/posts-create-error.png) |

### 商品管理

| 商品一覧 | 商品詳細 |
|---|---|
| ![商品一覧](docs/images/products-index.png) | ![商品詳細](docs/images/products-show.png) |

### イベント予約

| イベント一覧 | イベント詳細・予約フォーム |
|---|---|
| ![イベント一覧](docs/images/events-index.png) | ![イベント詳細](docs/images/events-show.png) |

| 予約一覧 |
|---|
| ![予約一覧](docs/images/reservations-index.png) |

---

## 🗄️ テーブル定義

`id`・`created_at`・`updated_at` は、すべてのテーブルにあります（下の表では省略）。

### users（ユーザー）

Laravel 標準のテーブルです（主なカラムのみ）。

| カラム | 型 | NULL | 説明 |
|---|---|---|---|
| `name` | VARCHAR(255) | ✕ | 名前 |
| `email` | VARCHAR(255) | ✕ | メールアドレス（重複不可） |
| `password` | VARCHAR(255) | ✕ | パスワード（bcrypt でハッシュ化して保存） |

### posts（投稿）

| カラム | 型 | NULL | 説明 |
|---|---|---|---|
| `user_id` | BIGINT UNSIGNED | ✕ | 投稿者の ID（`users.id` への外部キー）※Week 8 で追加 |
| `title` | VARCHAR(200) | ✕ | タイトル |
| `content` | TEXT | ✕ | 本文 |
| `category` | VARCHAR(50) | ✕ | カテゴリー |
| `image_path` | VARCHAR(255) | ○ | S3 に保存した画像のパス（例：`images/xxxx.jpg`。画像なしの投稿は NULL）※Week 11 で追加 |

### comments（コメント）※Week 8 で追加

| カラム | 型 | NULL | 説明 |
|---|---|---|---|
| `post_id` | BIGINT UNSIGNED | ✕ | 投稿の ID（`posts.id` への外部キー。投稿を削除するとコメントも削除される） |
| `user_id` | BIGINT UNSIGNED | ✕ | コメントした人の ID（`users.id` への外部キー） |
| `content` | TEXT | ✕ | コメント本文 |

```
users 1 ──── * posts
users 1 ──── * comments
posts 1 ──── * comments
（1人のユーザーがたくさんの投稿・コメントを書き、1つの投稿にたくさんのコメントが付く）
```

### products（商品）

| カラム | 型 | NULL | 説明 |
|---|---|---|---|
| `name` | VARCHAR(100) | ✕ | 商品名 |
| `price` | INT UNSIGNED | ✕ | 価格（0以上） |
| `description` | TEXT | ○ | 説明 |
| `stock` | INT UNSIGNED | ✕ | 在庫数（0以上、初期値 0） |
| `category` | VARCHAR(50) | ✕ | カテゴリー |

### events（イベント）

| カラム | 型 | NULL | 説明 |
|---|---|---|---|
| `title` | VARCHAR(100) | ✕ | イベント名 |
| `description` | TEXT | ○ | 説明 |
| `location` | VARCHAR(100) | ✕ | 会場 |
| `starts_at` | DATETIME | ✕ | 開催日時 |

### reservations（予約）

| カラム | 型 | NULL | 説明 |
|---|---|---|---|
| `event_id` | BIGINT UNSIGNED | ✕ | イベントの ID（`events.id` への外部キー。イベントを削除すると予約も削除される） |
| `name` | VARCHAR(50) | ✕ | 名前 |
| `email` | VARCHAR(255) | ✕ | メールアドレス |
| `number_of_people` | INT UNSIGNED | ✕ | 人数 |
| `reserved_at` | DATETIME | ✕ | 予約日時 |

```
events 1 ──── * reservations
（1つのイベントに、たくさんの予約がある）
```

### tasks（タスク）※Week 9 で追加

| カラム | 型 | NULL | 説明 |
|---|---|---|---|
| `user_id` | BIGINT UNSIGNED | ✕ | タスクの持ち主の ID（`users.id` への外部キー。ユーザーを削除するとタスクも削除される） |
| `title` | VARCHAR(255) | ✕ | タイトル |
| `description` | TEXT | ○ | 詳細 |
| `due_date` | DATE | ○ | 期限（期限なしのタスクもある） |
| `is_completed` | TINYINT(1) | ✕ | 完了したかどうか（初期値 0 = 未完了） |

```
users 1 ──── * tasks
（1人のユーザーが、たくさんのタスクを持つ）
```

---

## 🛠️ 使用技術

| 分類 | 技術 |
|---|---|
| フレームワーク | Laravel 12 |
| 認証 | Laravel Breeze（Blade） |
| 言語 | PHP 8.2（PHP-FPM） |
| フロントエンド | Tailwind CSS / Vite（Breeze の画面で使用） |
| フロントエンド（`my-frontend/`） | React 19 / Vite / axios |
| Web サーバー | Nginx |
| データベース | MySQL 8.0 / phpMyAdmin（ローカル）、Amazon RDS for MySQL 8.4（本番） |
| ファイル保存 | Amazon S3（`league/flysystem-aws-s3-v3`） |
| 環境 | Docker / Docker Compose |
| 本番環境 | AWS（EC2 / Elastic IP / RDS / S3 / IAM / AWS Budgets）、Ubuntu Server LTS |

---

## 🐳 コンテナ構成

| サービス名 | 役割 | URL・ポート |
|---|---|---|
| `nginx` | Web サーバー。ブラウザからのリクエストを受け付ける | http://localhost |
| `app` | PHP-FPM。Laravel（PHP）を実行する | 9000（コンテナ内のみ） |
| `db` | MySQL。データを保存する | localhost:3306 |
| `phpmyadmin` | ブラウザから MySQL を操作する管理ツール | http://localhost:8080 |

リクエストの流れ：ブラウザ → `nginx` → `app` → `db`

---

## 📁 ディレクトリ構成

```
laravel-docker-app/
├── docker/
│   ├── nginx/
│   │   └── default.conf    # Nginx の設定
│   └── php/
│       └── Dockerfile      # PHP（app コンテナ）のイメージ設定
├── docs/
│   └── images/             # README 用のスクリーンショット
├── my-frontend/            # React プロジェクト（Week 10）
├── src/                    # Laravel プロジェクト
├── docker-compose.yml      # コンテナの構成
├── .env.example            # Docker 用の環境変数のサンプル
└── README.md
```

---

## 🚀 セットアップ手順

### 前提

- Docker Desktop をインストールし、起動して「Engine running」になっていること
- ホストPCに Node.js（npm）がインストールされていること（`node -v` でバージョンが表示されれば OK）
- ポート 80・3306・8080 がほかのソフト（XAMPP など）で使われていないこと

### 1. リポジトリをクローンする

```bash
git clone https://github.com/erika1230s0125-cpu/techmeets-blog.git
cd techmeets-blog
```

### 2. Docker 用の `.env` を作る

```bash
cp .env.example .env
```

ポート番号を変えたい場合は、`.env` の値を書き換えます。

### 3. コンテナを起動する

```bash
docker compose up -d --build
```

初回はイメージのビルドがあるため、数分かかります。`docker compose ps` で 4 つのコンテナが `running` になっていれば OK です。

### 4. Laravel のパッケージをインストールする

`src/vendor/` は Git で管理していないため、Composer でインストールします。

```bash
docker compose exec -e COMPOSER_PROCESS_TIMEOUT=0 app composer install
```

> 💡 Windows では、ファイルの展開に時間がかかり、Composer が時間切れ（300秒）で止まることがあります。`COMPOSER_PROCESS_TIMEOUT=0` で制限時間をなくしています。

### 4-2. フロントエンドをビルドする（ホストPCで実行）

Breeze の画面（登録・ログインなど）は Tailwind CSS を使っているため、CSS のビルドが必要です。ビルド結果の `src/public/build/` は Git で管理していません。
app コンテナには Node.js が入っていないため、**ホストPC**の `src/` で実行します。

```bash
cd src
npm install
npm run build
cd ..
```

### 5. Laravel 用の `.env` を作る

```bash
cp src/.env.example src/.env
```

`src/.env` のデータベース設定を、次のように書き換えます（`DB_HOST` は docker-compose.yml のサービス名 `db`）。

```ini
DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=root
DB_PASSWORD=secret
```

### 6. アプリケーションキーを作り、権限を設定する

```bash
docker compose exec app php artisan key:generate
docker compose exec app chown -R www-data:www-data storage bootstrap/cache
docker compose exec app chmod -R 775 storage bootstrap/cache
```

### 7. マイグレーションを実行する

```bash
docker compose exec app php artisan migrate
```

### 7-2. テスト用ユーザーを作る

API（`POST /api/posts`）から作った投稿は、このユーザーの投稿として保存されます。このユーザーがいないと、API からの投稿は保存できません。何回実行しても、ユーザーが重複することはありません。

```bash
docker compose exec app php artisan db:seed
```

### 8. イベントのデータを登録する

イベントの登録画面はないため、http://localhost:8080（phpMyAdmin）で `laravel` データベースを選び、「SQL」タブで次の SQL を実行します。

```sql
INSERT INTO events (title, description, location, starts_at, created_at, updated_at) VALUES
('はじめての料理教室', '季節の野菜を使った家庭料理を作ります。\nエプロンをお持ちください。', '東京都渋谷区 キッチンスタジオA', '2026-12-05 14:00:00', NOW(), NOW()),
('スマホで写真講座', 'スマートフォンできれいな写真を撮るコツを学びます。', '東京都新宿区 文化センター 3階', '2026-12-12 10:00:00', NOW(), NOW()),
('クリスマスリース作り', NULL, '神奈川県横浜市 市民ホール', '2026-12-20 13:30:00', NOW(), NOW());
```

> 💡 過去の日時には予約できないため、`starts_at` は今日より後の日時にしてください。

### 9. ブラウザで確認する

| URL | 確認すること |
|---|---|
| http://localhost/register | ユーザー登録画面が表示され、登録するとダッシュボードに移動する |
| http://localhost/login | ログイン画面が表示される |
| http://localhost/posts | 投稿一覧が表示される（ログインすると「新規投稿」が表示される） |
| http://localhost/products | 商品一覧が表示される |
| http://localhost/events | イベント一覧が表示される |
| http://localhost/reservations | 予約一覧が表示される |
| http://localhost/tasks | ログインすると、自分のタスク一覧が表示される（未ログインならログイン画面へ移動） |
| http://localhost:8080 | phpMyAdmin で `laravel` データベースのテーブルが見える |
| http://localhost/api/posts | 投稿の一覧が JSON で表示される |

### 10. React（`my-frontend/`）を起動する（ホストPCで実行）

Laravel のコンテナを起動したまま、別のターミナルで実行します。

```bash
cd my-frontend
npm install      # 初回だけ
npm run dev
```

http://localhost:5173 を開くと、投稿フォームと投稿一覧が表示されます。フォームから投稿すると、再読み込みしなくても一覧の一番上に表示されます。`npm run dev` を実行したターミナルは閉じずに開いたままにします（閉じると React の画面が表示されなくなります）。

### 作業を終えるとき

```bash
docker compose down
```

データベースのデータは `db-data` ボリュームに保存されるため、コンテナを削除しても消えません。

### S3 を使う（画像のアップロード）

画像のアップロードはローカルでも S3 に保存します。`src/.env` に次の行を書きます（キーの値は IAM で発行したもの。Git には含めない）。

```env
FILESYSTEM_DISK=s3
AWS_ACCESS_KEY_ID=（IAM ユーザーのアクセスキー）
AWS_SECRET_ACCESS_KEY=（IAM ユーザーのシークレットアクセスキー）
AWS_DEFAULT_REGION=ap-southeast-2
AWS_BUCKET=techmeets-blog-uploads-2026
```

`AWS_DEFAULT_REGION` はリージョン（`ap-southeast-2`）を書きます。EC2 の画面に出る `ap-southeast-2b` などはアベイラビリティーゾーンなので、最後のアルファベットは付けません。

---

## ☁️ AWS へのデプロイ手順（本番）

### 1. AWS 側の準備（AWS マネジメントコンソール）

リージョンはすべてシドニー（`ap-southeast-2`）にそろえます。

1. 無料プラン（Free plan）の AWS アカウントを作り、AWS Budgets で「ゼロ支出予算」の予算アラートを設定する
2. EC2 インスタンスを作る（Ubuntu Server LTS・無料利用枠の対象のインスタンスタイプ・新しいキーペア `.pem`）
3. Elastic IP を割り当て、EC2 インスタンスに関連付ける
4. セキュリティグループのインバウンドルールを、SSH（22）は「マイIP」、HTTP（80）・HTTPS（443）は `0.0.0.0/0` にする（理由は「練習課題2：セキュリティグループの設計」）
5. RDS を作る（フル設定・MySQL 8.4・「無料利用枠」テンプレート・「EC2 コンピューティングリソースに接続」で作った EC2 を選ぶ・追加設定の「最初のデータベース名」に `laravel`）
6. S3 バケットを作り（パブリックアクセスはブロックのまま）、そのバケットだけを操作できる IAM ユーザーとアクセスキーを作る

### 2. EC2 に SSH でログインする（ホストPC の Git Bash）

```bash
chmod 400 ~/.ssh/my-key.pem
ssh -i ~/.ssh/my-key.pem ubuntu@13.236.170.164
```

`.pem`（秘密鍵）はリポジトリの中に置かず、`~/.ssh/` に置いています。

### 3. Docker と Docker Compose を入れる（EC2）

Docker の公式リポジトリを追加して、`docker-ce`・`docker-compose-plugin` などをインストールします。`sudo usermod -aG docker ubuntu` のあと、一度ログアウトしてログインし直すと、`sudo` なしで `docker` が使えます。

```bash
docker --version
docker compose version
```

### 4. リポジトリを clone して、本番用に設定する（EC2）

```bash
git clone https://github.com/erika1230s0125-cpu/techmeets-blog.git
cd techmeets-blog
cp .env.example .env
cp src/.env.example src/.env
nano docker-compose.yml   # db・phpmyadmin サービスと、app の depends_on: - db を消す
nano src/.env             # 下の表のとおりに書き換える
```

| `src/.env` の項目 | 本番の値 |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_URL` | `http://13.236.170.164` |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST` | RDS のエンドポイント（`…ap-southeast-2.rds.amazonaws.com`） |
| `DB_PORT` / `DB_DATABASE` | `3306` / `laravel` |
| `DB_USERNAME` / `DB_PASSWORD` | RDS のマスターユーザー名・パスワード |
| `FILESYSTEM_DISK` と `AWS_` の5行 | 「S3 を使う（画像のアップロード）」と同じ |

`src/.env.example` では `DB_HOST` から `DB_PASSWORD` までの行の先頭に `# ` が付いています。`# ` を消さないと値が読まれません。

### 5. コンテナを起動して、Laravel を準備する（EC2）

```bash
docker compose up -d
docker compose exec app composer install
docker compose exec app chown -R www-data:www-data storage bootstrap/cache
docker compose exec app chmod -R 775 storage bootstrap/cache
docker run --rm -v "$(pwd)/src:/app" -w /app node:lts sh -c "npm ci && npm run build"
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate   # 本番なので確認が出る。yes を選ぶ
docker compose ps
```

ブラウザで http://13.236.170.164 を開き、ログイン画面・ユーザー登録・投稿ができることを確認します。

### 6. コードを更新したとき（EC2）

```bash
cd ~/techmeets-blog
git pull
docker compose exec app composer install                                      # composer.json が変わったとき
docker compose exec app php artisan migrate                                   # マイグレーションを追加したとき
docker run --rm -v "$(pwd)/src:/app" -w /app node:lts sh -c "npm ci && npm run build"   # 画面の CSS/JS が変わったとき
```

EC2 の `docker-compose.yml` は本番用に書き換えたままにしておき、EC2 からはコミットしません。

### 7. 使わないときは止める（AWS マネジメントコンソール）

| サービス | 止め方 | 再開のしかた |
|---|---|---|
| EC2 | 「インスタンスの状態」→「インスタンスを停止」（「終了」は削除なので押さない） | 「インスタンスを開始」→ SSH でログインし、`techmeets-blog` で `docker compose up -d` |
| RDS | 「アクション」→「一時的に停止」（7日たつと自動で起動するので、止め直す） | 「アクション」→「開始」（数分かかる） |

止めている間も、ディスク（EBS・RDS のストレージ）と Elastic IP の分の料金はかかります。EC2・RDS・Elastic IP は Week 17 まで削除しません。

---

## 🧰 よく使うコマンド

| やりたいこと | コマンド |
|---|---|
| コンテナを起動する | `docker compose up -d` |
| コンテナを停止・削除する | `docker compose down` |
| コンテナの状態を見る | `docker compose ps` |
| ログを見る | `docker compose logs app` |
| app コンテナに入る | `docker compose exec app bash` |
| Artisan コマンドを実行する | `docker compose exec app php artisan <コマンド>` |

---

## ⚠️ トラブルシューティング

| 症状 | 対処 |
|---|---|
| `failed to connect to the docker API` | Docker Desktop を起動する |
| `port is already allocated` | 同じポートを使っているソフトを止めるか、`.env` のポート番号を変える |
| Composer が `exceeded the timeout of 300 seconds` で止まる | 手順4のように `COMPOSER_PROCESS_TIMEOUT=0` を付けて `composer install` をやり直す |
| `No application encryption key has been specified.` | `docker compose exec app php artisan key:generate` を実行する |
| データベースに接続できない | `src/.env` の `DB_CONNECTION` が `mysql`、`DB_HOST` が `db` になっているか確認する |
| `Permission denied` | 手順6の `chown` と `chmod` をもう一度実行する |
| `Vite manifest not found` | 手順4-2の `npm install` と `npm run build` を、ホストPCの `src/` で実行する |
| `419 Page Expired` | ページを再読み込みしてから、もう一度送信する（CSRF トークンの期限切れ） |
| ブラウザのコンソールに `blocked by CORS policy` | `src/config/cors.php` の `allowed_origins` に `http://localhost:5173` があるか確認し、`docker compose exec app php artisan config:clear` を実行する |
| `localhost:5173` で `ERR_CONNECTION_REFUSED` | React の開発サーバーが止まっている。`my-frontend/` で `npm run dev` を実行する |
| （本番）SSH が `Connection timed out` | 自分の IP アドレスが変わった（Wi-Fi が変わった、ルーターを再起動したなど）。セキュリティグループの SSH の行のソースを「マイIP」で選び直す |
| （本番）SSH が `Permission denied (publickey)` | `-i` のあとの鍵ファイルの場所が違う。`ssh -i ~/.ssh/my-key.pem ...` のように、鍵がある場所を書く |
| （本番）ブラウザで `http://13.236.170.164` が「応答に時間がかかりすぎました」 | セキュリティグループに HTTP（80）のインバウンドルールがない。`0.0.0.0/0` で追加する |
| （本番）`migrate` が `Unknown database 'laravel'` | RDS を作るときに「最初のデータベース名」を入れ忘れた |
| （本番）S3 の画像が表示されない（403） | 非公開のバケットでは `url()` の URL は開けない。`temporaryUrl()` を使う |
| （本番）S3 に保存するとエラーになる | `AWS_DEFAULT_REGION` が `ap-southeast-2` になっているか（`2b` などが付いていないか）、`AWS_BUCKET` がバケット名と同じか確認する |
| `npm run dev` が `Found another Vite dev process` で止まる | PC の再起動などで Vite が止まったのに、起動中の記録が残っている。`my-frontend/node_modules/.vite/lock/` の中のファイルを消してから、もう一度 `npm run dev` を実行する |
