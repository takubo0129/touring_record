# Google マップ連携の設計と確認手順

## APIキーがないとき

アプリの起動・コース保存・再走行・共有にキーは不要です。コース詳細と共有画面は、保存順に並べた地点を [Google Maps URLs](https://developers.google.com/maps/documentation/urls/get-started) に渡します。移動モードは自動車です。二輪車専用の通行判定や、保存した時点の経路の再現は保証されません。

- `app/routes.php` の `mapSections` が、出発地と目的地を含む配列を順に処理します。座標や古い経路をメインの地点に優先させません。
- Googleの仕様に合わせ、通常は1区間あたり経由地3か所までにします。例として「A → B → C → D → E → F」は「A → B → C → D → E」と「E → F」です。終点と次の出発地を重ね、運転前に開く順番を確認できる表示にします。
- 経由地9か所以内でURL全体が収まる場合、PC向けの一括リンクも表示します。UTF-8のURLエンコード後に2,048文字を超えた場合は区間を短くします。隣接する2地点でも超えるときは編集を促します。
- 手入力と施設指定が混ざるときは、経由地名と `waypoint_place_ids` の対応が崩れない位置で区間を分けます。高速道路、有料道路、フェリーをなるべく避ける指定も区間ごとに渡します。
- Google マップの製品や端末によって経由地指定が無視される場合があります。出発前にすべての地点と経路を確認してください。

## APIを使う場合の構成

既に承認済みの環境で、Maps JavaScript API、Routes API、Places API（New）に対応するブラウザ用のキーを用意できる場合だけ使用します。リポジトリにはキーを同梱しません。このアプリは課金の有効化やキー作成を行いません。

1. 管理者が許可したブラウザ用キーに、利用するWebサイトのHTTPリファラー制限と使用するAPIの制限を設定します。サーバー専用キーを使わないでください。ブラウザに渡す値は開発者ツールで確認できます。
2. PHPの実行環境で `GOOGLE_MAPS_BROWSER_KEY` を設定してサーバーを起動します。値をソース、READMEやシェル履歴に書き残さないようにしてください。アプリは自動で `.env` を読みません。
3. コース編集で自分の地点名を入力し、虫眼鏡から施設・住所を検索します。[PlaceAutocompleteElement](https://developers.google.com/maps/documentation/javascript/place-autocomplete-new) の選択結果からPlace IDを取得して、入力した名前と関連付けます。名前を手で変えるとIDも解除します。
4. 「道路ルートを表示」を押すと [Maps JavaScript APIのRoutesライブラリ](https://developers.google.com/maps/documentation/javascript/routes/get-a-route) を読み込みます。初回表示とその後の変更でAPI利用料金が発生し得ます。地点を変更した後は700ミリ秒待ち、入力が止まってから再計算します。
5. 地図上の順番、距離、予想時間、注意事項を確認します。地図の読み込みや経路計算が失敗したときは、保存後に外部マップのリンクを利用できます。

## 保存するものと保存しないもの

| 内容 | 扱い |
| --- | --- |
| 本人が入力した地点名・順番・回避設定 | SQLiteに保存 |
| Google候補のPlace ID | 選択した場合だけ個人の記録に保存。共有データから除外 |
| Googleの候補名、住所、位置情報、経路形状、予想距離・時間、警告 | DB、ブラウザストレージ、絵はがき、共有リンクに転記しない |
| 記録の距離・時刻 | ユーザーが記入した実績だけを集計 |
| 手動ピン | 従来の非公開地図メモ。OpenStreetMapの地図にはGoogleの結果を描かない |

[Route.computeRoutesの仕様](https://developers.google.com/maps/documentation/javascript/reference/route) に合わせ、最大25経由地を指定し、順序の最適化は無効にしています。応答からは `path`、`distanceMeters`、`durationMillis`、`warnings` を要求します。再計算時は以前の線と数値を消し、遅れて届く古い応答は破棄します。Googleの道路経路はGoogle マップ上だけに表示します。

## 公開前の確認

- ローカル検証はブラウザ内のテスト用応答で行いました。実キーでの権限・課金・道路データ・地図の帰属表示は未検証です。実際に公開する環境で利用するサービス、契約地域、割当量、予算、表示条件を確認してください。
- [Maps JavaScript APIポリシー](https://developers.google.com/maps/documentation/javascript/policies) と [Routes APIポリシー](https://developers.google.com/maps/documentation/routes/policies) を参照してください。アプリ内の `?p=policy` はアカウント不要で閲覧できます。運営者の利用規約とプライバシーポリシーに合わせて内容を確認してください。
- [CSPの公式ガイド](https://developers.google.com/maps/documentation/javascript/content-security-policy) を参照し、実行環境で許可するドメインと読み込みエラーを確認してください。
