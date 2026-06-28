# ADR-0002: starterkit_theme ベースのカスタムテーマ `rcnp`

- **Status**: Accepted
- **Date**: 2026-06-28

## Context

「モダンに刷新」が要件。Drupal 標準の Olivero は完成度が高い反面、独自デザインに
作り替えるには上書きが多い。フルな見た目制御と保守性を両立したい。

## Decision

`php core/scripts/drupal generate-theme` で **starterkit_theme（stable9 ベース）** から
独立テーマ `rcnp` を生成し、独自 CSS で作り込む。Olivero は starterkit 非対応のため不採用。

- `rcnp.info.yml`: リージョン（header, primary_menu, secondary_menu, hero, highlighted, help,
  breadcrumb, content, sidebar_first, footer_top, footer）と `rcnp/main` ライブラリを定義。
- `css/rcnp.css`: デザイントークン＋ヘッダー/ヒーロー/ニュース・研究カード/詳細/フッター/レスポンシブ。
- `templates/layout/page.html.twig`: ワードマーク＋メニュー＋言語切替のヘッダー、ヒーロー、フッター。

## Consequences

- 生成由来の component CSS / テンプレートを多数内包する（テーマの一部として追跡）。
- **テーマ有効化時に Drupal が既定ブロックを自動生成し、意図した配置と重複**した。
  → `scripts/place_blocks.php` で rcnp のブロックを全削除→意図どおり再配置して解決。
- 初期に生じた **ヘッダーの "Home" 重複**（標準プロファイルの `standard.front_page` を無効化）と
  **ロゴ画像/スローガンによる詰まり**（非表示・ワードマーク化・間隔調整）を修正済み。
- 関連: ブロック描画の方針は [ADR-0004](./0004-dynamic-content-via-custom-module.md)。
