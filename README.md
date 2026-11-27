# allergy-map
アレルギー情報を掲載している飲食店を一覧やマップで検索できるWebサイト。

アイコンはIconifyで配布されているLucide・Lucide Lab（ISC）、Material Design Icons（Apache-2.0）のSVGを使用しています。取得元のアイコン名は `img/icons/sources.json`、作者・ライセンス情報と本文は同ディレクトリに保存しています。ブラウザ表示時にIconify APIへアクセスする必要はありません。品目別アイコンは `published` の場合だけカラー、未確認・対象外は白黒です。公式情報源全体の確認状態から品目別の状態は推定しません。

既存10店舗の位置は `php database/seeds/restaurant_locations.php` で登録できます。座標・出典・確認日・店舗地図か施設代表位置かの区別は `database/seeds/restaurant_locations.json` に保存しています。2026-11-20に10件を登録済みです。店舗ID・店舗名・住所を照合し、バックアップ作成後に未登録の座標だけをトランザクションで更新します。登録済み座標は再実行しても上書きしません。住所が変更された場合や片側だけ座標が存在する場合は停止します。既存の店舗属性や公式アレルギー情報は変更しません。施設の階数や館内入口は座標では表せません。ルクア東館の2店舗は同じ施設座標、ユンユンのルクアイーレ西館は別座標です。

現在の検索仕様：公式アレルギー情報源を確認済みの店舗を探します。アレルゲン不使用や安全性を判定するものではありません。以前の品目別検索は、内容確認データが整うまで画面から外しています。

PHP 8以降とPDO（SQLiteまたはMySQL）が必要です。正式な画面は `index.php`・`map.php`・`detail.php` です。HTML版はPHP版へ転送します。

DBは環境変数 `DB_DRIVER=sqlite`（既定）または `DB_DRIVER=mysql` で明示的に選択します。接続失敗時の別DBへの切り替えや、画面アクセス時のDB初期化は行いません。設定項目は `.env.example` を参照してください。このファイルを自動読込する仕組みはありません。

既存DBの移行コマンド：

```sh
php database/migrations/001_official_sources.php
```

既存のrestaurantsテーブルを対象とします。破壊的な `sql/allergy_map.sql` を移行目的で実行しないでください。コマンドは最初に `storage/backups/` へバックアップを作り、旧カラム・店舗IDを維持して地域・座標・情報源テーブルを追加します。再実行で情報源は重複せず、既存の確認状態も上書きしません。SQLiteバックアップはDB全体、MySQLは全テーブルのスキーマとデータをJSONで保存します。MySQLのDDLは暗黙コミットされるため、保守時間中に実行してください。

移行した旧URLは `pending`、品目は `not_confirmed`、座標はNULLです。今回指定の3URLだけはユーザーの確認済み申告に基づく専用シードで `verified` に登録します。これは品目別の記載確認や、不使用・個別メニューの適合性確認を意味しません。旧 `allergy_codes` は確認済み判定に使いません。既存の品目テーブルと旧カラムは削除せず保持します。

一覧と地図は同じ検索処理を使います。公式情報確認済みのみの条件は `verified` の情報源が1件以上あることです。キーワードは店舗名と住所を対象とし、ジャンル・都道府県も指定できます。旧品目検索のサーバー処理は残していますが、公式情報源単位の確認とは区別しています。座標がNULLの店舗は一覧には表示し、地図には表示しません。

今回追加した移行・登録コマンド（001移行済みDBが対象）：

```sh
php database/migrations/002_source_updated_at.php
php database/seeds/official_sources.php
node tests/official-sources.cjs
```

002はバックアップ作成後に情報源の `updated_at` を追加します。SQLiteはトリガー、MySQLは `ON UPDATE CURRENT_TIMESTAMP` で更新日時を管理します。専用シードは既存の店舗名を完全一致で確認し、同一店舗・同一URLを重複させず登録します。再実行で既存の確認日時や、その後の無効化判定を上書きしません。並列実行せず、保守作業として実行してください。

今回の確認根拠（2026-11-20）：3件ともユーザーが確認済みと明示。スシローは `https://www.akindo-sushiro.co.jp/menu/allergy.html` のアレルギー情報案内を取得でき、吉野家は `https://www.yoshinoya.com/pdf/allergy/` からアレルギー一覧PDFを取得できました。びっくりドンキーの指定PDF `https://www.bikkuri-donkey.com/control-panel/uploads/2026/10/osaka-2.pdf` はツールで取得できず、エージェントによる内容再確認は未実施です。個別店舗・全メニューへの適用範囲はシードから推定しません。異なるURLへの自動差し替えは行いません。

検証コマンド：

```sh
php tests/search.php
```

開発用起動例：`php -S 127.0.0.1:8791`。開発サーバーでは公開範囲を制限し、外部へ公開しないでください。Apache用に `app/`・`database/`・`storage/`・`sql/` のアクセス拒否を設定しています。Nginx等では同等の拒否設定が必要です。`public/`へのディレクトリ分離、管理画面・審査機能、公式資料の内容確認、正確な座標登録は後続作業です。MySQLでの移行・ブラウザ表示は別途実環境で検証してください。
