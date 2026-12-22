# 旧データをローカルで検証する

## 旅日誌版のSQLiteを使っている場合

起動時に `PRAGMA user_version` が1のDBへ [routes.sql](../app/routes.sql) を適用します。追加するのは計画と実績の区分、順序付きの地点と回避設定、検索用の索引、共有用テーブルと失効処理です。初回の変更は1トランザクションで行います。

過去の記録は実績として扱い、手動ピンとコース原文を保持します。矢印や改行で分けられる原文は経由地として読み込みます。上限超過などで変換できない原文は編集画面で照合してください。元の文字列とピンは共有データに自動転記しません。MySQL用のCLIは不要です。

手元のコピーで試す場合、サーバーを停止してから次のように別ファイルを作成し、そのファイルで起動できます。出力先には未使用の名前を指定してください。

```sh
sqlite3 var/journal.sqlite ".backup var/preview-v2.sqlite"
TOURING_DB="$PWD/var/preview-v2.sqlite" php -S 127.0.0.1:8001 -t public
```

## 初版のMySQLから移行する場合

移行用CLIは、ローカルのMySQLに復元してある旧DBのコピーを読み、新しいSQLiteファイルを作ります。旧版にDDLや本番データは含まれていないため、下記の対応関係はPHPとJavaScriptが参照していた列から推定しています。動作確認には合成データを使用しました。

## 対応関係

| 元のテーブル | 移行先と変換 |
| --- | --- |
| `users` | ID、メール、既存パスワードハッシュ、プロフィール、作成・更新日時を保持 |
| `tour_records` | `date`、`distance`、`cost`、`route`、`rating`、`note` などを `rides` に取り込む |
| `tours` | `tour_date`、`via`、`departure_time`、`cost_range`、`satisfaction`、`notes` を共通項目に対応付ける |
| `records` | `waypoints`、`total_distance`、`memo` をコース、距離、メモに対応付ける |
| `routes` | 旧カード画面からの導線に合わせ、`tour_id` を `tours.id` に対応付ける。`waypoint_order` 順の緯度・経度を保存 |

## 検証の流れ

1. **本番と分離したコピー**を手元のMySQLに復元します。読み取り専用ユーザーを使用し、PHPで `pdo_mysql` を有効にしてください。接続先はCLI内で `127.0.0.1` に固定しています。
2. 各記録テーブルに `id`、`user_id`、日付、`departure`、`destination` があるか確認します。特に旧検索画面の `records` は所有者の列が不明です。所有者を推定して紐付ける処理はありません。対応を確認できないデータがあれば移行を中断します。
3. 接続パスワードは現在のシェルの環境変数 `LEGACY_PASSWORD` に安全に設定します。下記はzshの例です。出力先は未使用のファイル名にします。

```sh
export LEGACY_DATABASE=legacy_copy
export LEGACY_USER=local_reader
export LEGACY_PORT=3306
read -rs 'LEGACY_PASSWORD?Local password '
export LEGACY_PASSWORD
php bin/import.php var/imported.sqlite
unset LEGACY_PASSWORD
```

4. 表示された件数をコピー元と突き合わせます。`legacy_source` と `legacy_id` を組にして識別するので、同じIDが複数テーブルにあっても別々に残ります。例外時には取り込み全体をロールバックします。再試行時は新しい出力先を指定してください。
5. 別ポートで検証用のDBを開き、テスト用アカウントで件数・メモ・費用・時刻・ルートを確認します。出力ファイルを既存のアプリDBに上書きする必要はありません。

```sh
TOURING_DB="$PWD/var/imported.sqlite" php -S 127.0.0.1:8001 -t public
```

時刻は分単位、ピンは1件25地点までです。元テーブルの未知の列、ピンのラベル、レコード固有の更新日時は新しい画面に引き継ぎません。旧DBとバックアップは保持してください。旧コードで参照していた列の再現例は [tests/legacy.php](../tests/legacy.php) にあります。
