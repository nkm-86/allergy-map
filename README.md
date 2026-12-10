# allergy-map
アレルギー情報を掲載している飲食店を一覧やマップで検索できるWebサイト。

アイコンはIconifyで配布されているLucide・Lucide Lab（ISC）、Material Design Icons（Apache-2.0）のSVGを使用しています。取得元のアイコン名は `public/img/icons/sources.json`、作者・ライセンス情報と本文は同ディレクトリに保存しています。ブラウザ表示時にIconify APIへアクセスする必要はありません。品目別アイコンは `published` の場合だけカラー、未確認・対象外は白黒です。公式情報源全体の確認状態から品目別の状態は推定しません。

## ローカルで起動

PHP 8以降のCLI、PDO SQLite、SQLite 3.27以降が必要です。Webルートは `public/` に設定します。設定はPHPプロセスの環境変数で渡します。`.env.example` は設定例です。

| 環境 | DBの場所 |
| --- | --- |
| 開発 | 既定はリポジトリ内の `sql/allergy_map.sqlite` |
| 本番 | `DB_SQLITE_PATH` に公開ルートとリポジトリの外にある専用ファイルの絶対パスを指定 |
| テスト | メモリ上のDBまたは自動生成する一時DB |

保存済みのSQLiteを引き続き利用できます。新規環境で試す場合は、リポジトリ直下で次を実行します。

```sh
php database/init.php --demo
php database/seeds/restaurant_locations.php
php -S 127.0.0.1:8765 -t public
```

`--demo` は固定IDの公開デモ店舗10件を入れます。空のDBが必要な場合は `php database/init.php` を使います。初期化はファイルがあると停止します。通常の接続は既存ファイルを開き、外部キーを有効にして書き込みロックを最大5秒待ちます。データベースとバックアップは公開ルートの外に置き、DBのディレクトリにPHP実行アカウントの適切なアクセス権を設定してください。

位置データの出典は `database/seeds/restaurant_locations.json` にあります。位置シードは店舗ID・名前・住所を照合し、未登録の座標だけを更新します。

## 旧SQLiteのスキーマ更新

スキーマが古いSQLiteに対して、保守時間中に以下を順に実行します。各コマンドにより更新前のバックアップが作成されます。既存の店舗ID・旧カラム・公式情報源・確認日時を保持します。旧URLを初めて移行する場合は確認待ちになります。

```sh
php database/migrations/001_official_sources.php
php database/migrations/002_source_updated_at.php
php database/migrations/003_free_menu_status.php
```

`database/seeds/official_sources.php` は確認済みの公式URLを個別に登録する保守コマンドです。実行時に対象店舗名を照合します。初期化やテスト用デモに本番の確認日時は取り込みません。

## バックアップと復元

`DB_BACKUP_DIR` の既定は `storage/backups/` です。本番では公開ルートとリポジトリの外の専用ディレクトリを指定します。DBファイルとバックアップはGitの追跡対象外です。

```sh
php database/backup.php create
php database/backup.php verify /private/backups/allergy-map-YYYYMMDD-HHMMSS-ID.sqlite
php database/backup.php restore /private/backups/allergy-map-YYYYMMDD-HHMMSS-ID.sqlite /private/data/restored.sqlite
```

作成と復元はSQLiteの `VACUUM INTO` でスナップショットを作り、整合性と外部キーを検証します。稼働中のWALにあるコミット済みのデータも含まれます。復元先には新しいパスを指定します。復元後に復元先で店舗・公式情報を確認し、切り替え時は書き込みを止めてPHPプロセスの `DB_SQLITE_PATH` を復元先に設定し、プロセスを再起動します。

既存のジャーナル設定を維持します。並行読み書きが必要で、ローカルディスク上で運用する場合は、保守時に対象DBで `PRAGMA journal_mode=WAL` を実行できます。実行後に戻り値が `wal` であることを確認してください。WAL運用中のバックアップは上記のコマンドを使います。

## 検索と公式情報

一覧と地図は同じ検索処理です。品目による絞り込みは、選択した品目の公式資料への掲載確認を条件にします。公式情報源全体の確認状態は、品目別の掲載・含有・不使用の判断とは区別します。

今回の確認根拠（2026-11-20）：3件ともユーザーが確認済みと明示。スシローは `https://www.akindo-sushiro.co.jp/menu/allergy.html` のアレルギー情報案内を取得でき、吉野家は `https://www.yoshinoya.com/pdf/allergy/` からアレルギー一覧PDFを取得できました。びっくりドンキーの指定PDF `https://www.bikkuri-donkey.com/control-panel/uploads/2026/10/osaka-2.pdf` はツールで取得できず、エージェントによる内容再確認は未実施です。個別店舗・全メニューへの適用範囲はシードから推定しません。異なるURLへの自動差し替えは行いません。

## テスト

```sh
php tests/database.php
php tests/search.php
node tests/official-sources.cjs
node tests/locations.cjs
```

GitHub Actionsでも同じテストをSQLiteで実行します。
