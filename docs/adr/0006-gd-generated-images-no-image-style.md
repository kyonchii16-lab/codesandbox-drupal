# ADR-0006: 研究画像は GD 自前生成・画像スタイル不使用

- **Status**: Accepted
- **Date**: 2026-06-28

## Context

各研究分野に「それっぽい」図を載せたいが、実画像ファイルは手元にない。著作権の問題を避け、
かつ環境内（SVG変換ツールなし、PHP GD は利用可）で完結させたい。

## Decision

**PHP GD で物理モチーフの PNG を自前生成**し、各 `research_area` の `field_image` に添付する
（`scripts/generate_research_images.php`）。

- モチーフ: Hadron=色荷クォーク＋グルーオン / Lattice QCD=時空格子 / Nuclear=核子クラスター＋殻。
- 1200×675 PNG。カードは元画像を `background-image`、詳細ページは `<img>` で表示。

## Consequences

- 著作権フリーで、色・モチーフを調整して再生成できる。
- **AVIF 非対応**: この GD ビルドは AVIF 非対応で、Drupal 標準の `large` 画像スタイルが
  `.avif` 派生生成で 500 になった。→ 詳細ページの表示は**画像スタイルを使わず元画像**にした。
- 最適化された画像スタイル（WebP/AVIF/レスポンシブ）が必要になったら、ImageMagick または
  AVIF 対応 GD の導入が前提となる。
- 生成画像 `web/sites/default/files/research/*.png` は git 追跡しない（再生成可能。→ [ADR-0007](./0007-git-tracking-scope.md)）。
