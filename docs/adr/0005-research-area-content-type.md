# ADR-0005: Research は `research_area` コンテンツタイプ

- **Status**: Accepted
- **Date**: 2026-06-28

## Context

現行 Research は「タグライン＋3分野（各図・最小説明、1分野は外部詳細サイトへリンク）」。
分野ごとに独立した詳細を持て、管理画面から追加・並べ替え・翻訳できる構造が望ましい。
単一リッチページ案もあったが拡張性で劣る。

## Decision

専用コンテンツタイプ **`research_area`** を作る。

- フィールド: `field_summary`（概要）, `body`, `field_image`, `field_icon`, `field_weight`（並び順）。
- 概要ページ `/research`（ResearchController）で**カード一覧**を表示し、各カードから
  詳細ページ **`/research/<slug>`**（ノード本体）へ遷移する。
- 投入は `scripts/build_research.php`（3分野を日英で作成）。

## Consequences

- 管理画面で分野の追加・編集・翻訳・並べ替えが可能。
- **落とし穴1**: プログラム生成した新規型には `body` が自動付与されない。
  → `node_add_body_field()` を明示的に呼ぶ（対応済み）。
- **落とし穴2**: 旧 `/research` スタブ（Basic page）削除時、それに紐づく**メニューリンクが
  連動して消えた**（リンクは作成時にノードのルートへ解決され保存されるため）。
  → ルート向けリンクを再作成。**今後スタブを実装へ差し替える際は、メニューリンクの貼り直しを必ず行う。**
- 画像の扱いは [ADR-0006](./0006-gd-generated-images-no-image-style.md)。
