# ADR-0004: 動的コンテンツはカスタムモジュールで描画（Views 不採用）

- **Status**: Accepted
- **Date**: 2026-06-28

## Context

Home の「What's New」や Research の一覧など、エンティティを一覧表示する箇所が必要。
Drupal 標準の Views でも実現できるが、Views 設定の YAML は手書きが冗長・壊れやすく、
カードの細かなマークアップ制御がしづらい。

## Decision

カスタムモジュール **`rcnp_theory`** に、**コントローラ＋ブロックプラグイン＋インライン Twig**で
描画ロジックを持つ。Views は使わない。

- ルート: `/home`（HomeController）, `/news`（NewsController）, `/research`（ResearchController）。
- `src/NewsCards.php`: ニュースカードのデータ取得と Twig テンプレートを共有（ブロックと一覧で再利用）。
- `src/Plugin/Block/LatestNewsBlock.php`: Home の最新6件。
- フロントページは **HomeController が（ほぼ空の）本体を返し**、ヒーロー/ニュースは
  front-page 可視性のブロックとしてリージョンに配置する。

## Consequences

- カードのマークアップ・クラスを完全に制御でき、テーマ CSS と一体で調整できる。
- 一覧ロジックがコードに集約され、再利用（`NewsCards`）とテストがしやすい。
- 反面、サイト管理者が Views UI で一覧を編集することはできない（コード変更が必要）。
- 関連: 一覧の対象データ構造は [ADR-0005](./0005-research-area-content-type.md)。
