# プロジェクト状態・ロードマップ

RCNP 理論グループサイトの「生きた」状態ドキュメント。設計判断は [ADR 一覧](./README.md) を参照。
最終更新: 2026-06-28 / ブランチ: `feature/rcnp-theory-site`

## 目的

現行サイト（`https://theory.rcnp.osaka-u.ac.jp/home`、Google Sites 製・簡素）を、
Docker ベースの Drupal 11 上でモダンに刷新し、日英バイリンガルで再構築する。

移植対象ページ: Home / Member / Research / Supercomputer / Activities / Direction

## 実装状況（Done）

- **基盤**: 多言語（language, locale, content_translation, config_translation）有効化、
  日本語(ja)追加、UI翻訳DL、言語URLネゴシエーション。カスタムテーマ `rcnp` を既定化。
- **テーマ** `web/themes/rcnp/`: リージョン定義、デザインCSS（ヘッダー/ヒーロー/ニュース・
  研究カード/詳細/フッター/レスポンシブ）、`page.html.twig` レイアウト。
- **モジュール** `web/modules/custom/rcnp_theory/`: ルート `/home` `/news` `/research`、
  各コントローラ、`NewsCards` 共有ヘルパ、`LatestNewsBlock`、再実行可能な `scripts/*.php`。
- **Home**: 日英ヒーロー挨拶＋What's New（サンプル6件＝プレースホルダー）。
- **メインメニュー**: Home / Member / Research / Supercomputer / Activities / Direction（日英）。
- **Research**: 概要＋3詳細（Hadron Physics / Lattice QCD / Nuclear Structure and Dynamics）、
  GD自前生成画像付き。本文は下書き。
- **その他ページ**: Member / Supercomputer / Activities / Direction はスタブ（日英プレースホルダー）。

## ロードマップ（To Do）

### 1. バージョン管理の是正（最優先）→ ADR-0007
- `.gitignore` 修正でカスタムコードを追跡（実施済み）。`drush cex` での config エクスポート検討。
- 成果のコミット（実施済み: `bf199fb`）。

### 2. 残りページ（Research と同じ流儀）
- **Member**: 教員〜学生の一覧。`member` 型（氏名・役職・所属・email・写真・並び順）＋一覧。
  移植元に実名・メールあり。
- **Activities**: RCNP理論セミナー（Indico）/ 理論グループセミナー（Google Drive）導線。
- **Supercomputer**: 共同利用案内＋外部リンク。
- **Direction**: 住所（〒567-0047 大阪府茨木市美穂ヶ丘10-1）＋地図。
- 注意: スタブ差し替え時はメニューリンク連動削除に注意（→ ADR-0005）。

### 3. Home のニュース運用
- サンプル6件を実データに差し替え（`/admin/content` or `/node/add/news`、Translateタブで日本語）。

### 4. 画像・メディア（任意）
- 詳細ページ内に複数画像: ①本文インライン（CKEditor5 画像アップロード有効済み・即利用可）/
  ②複数画像フィールド追加 / ③Media + Media Library 有効化。

## Open issues（既知の課題）

- **コンテンツが DB のみ**: 構造・本文は DB（`mysql/data`）にあり `setup.sh` 再実行で消える。
  再現は `scripts/*.php`。`drush cex` 未実施。
- **`.env` に実APIキー**: 平文・未コミット（漏洩なし）。要ローテーション検討。
- **AVIF 非対応**（→ ADR-0006）/ **サンプル・本文はプレースホルダー/下書き**。

## 検証・再現

```sh
# 疎通（EN/JA）
for p in "" research research/hadron-physics news member; do
  curl -s -o /dev/null -w "EN /$p %{http_code}\n" "http://localhost:8080/$p"
  curl -s -o /dev/null -w "JA /ja/$p %{http_code}\n" "http://localhost:8080/ja/$p"
done

# 構造の再構築（DBリセット後など、container 内 docroot で実行）
docker compose exec -T -w /opt/drupal/web drupal drush php:script modules/custom/rcnp_theory/scripts/build_site.php
docker compose exec -T -w /opt/drupal/web drupal drush php:script modules/custom/rcnp_theory/scripts/place_blocks.php
docker compose exec -T -w /opt/drupal/web drupal drush php:script modules/custom/rcnp_theory/scripts/build_research.php
docker compose exec -T -w /opt/drupal/web drupal drush php:script modules/custom/rcnp_theory/scripts/generate_research_images.php
docker compose exec -T drupal drush cr
```

表示: CodeSandbox の Ports タブ → 8080。管理: `/user/login`（admin/admin）。

## 主要ファイル

- テーマ: `web/themes/rcnp/{rcnp.info.yml, rcnp.libraries.yml, css/rcnp.css, templates/layout/page.html.twig}`
- モジュール: `web/modules/custom/rcnp_theory/{*.info.yml, *.routing.yml, src/Controller/*, src/NewsCards.php, src/Plugin/Block/LatestNewsBlock.php, scripts/*.php}`
- ドキュメント: `CLAUDE.md`、`docs/adr/`
- 生成画像（未追跡）: `web/sites/default/files/research/*.png`
