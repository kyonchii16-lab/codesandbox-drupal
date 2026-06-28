# Architecture Decision Records — RCNP Theory Group サイト

このディレクトリは、RCNP 理論グループ Web サイト（Drupal 11）の主要な設計判断を
**ADR（Architecture Decision Record）** として記録する正本です。

## ADR とは / 読み方

1 つの ADR は 1 つの設計判断を、**Status / Context / Decision / Consequences** の
形式（Michael Nygard 形式）で簡潔に記述します。後から「なぜこうなっているのか」を
追えるようにするのが目的です。各 ADR は 200 行未満。

- まず全体像を知りたい → [`STATUS.md`](./STATUS.md)（実装状況・ロードマップ・再現手順）
- 環境やコマンド → リポジトリ直下の `CLAUDE.md`

## ADR 一覧

| # | タイトル | Status |
|---|---|---|
| [0001](./0001-build-on-docker-drupal11.md) | Docker Drupal 11 上に configuration-as-code で構築 | Accepted |
| [0002](./0002-custom-theme-rcnp.md) | starterkit_theme ベースのカスタムテーマ `rcnp` | Accepted |
| [0003](./0003-bilingual-en-ja.md) | 日英バイリンガル（URLプレフィックス＋翻訳エンティティ） | Accepted |
| [0004](./0004-dynamic-content-via-custom-module.md) | 動的コンテンツはカスタムモジュールで描画（Views不採用） | Accepted |
| [0005](./0005-research-area-content-type.md) | Research は `research_area` コンテンツタイプ | Accepted |
| [0006](./0006-gd-generated-images-no-image-style.md) | 研究画像は GD 自前生成・画像スタイル不使用 | Accepted |
| [0007](./0007-git-tracking-scope.md) | git 追跡対象はカスタムコードのみ | Accepted |

## 新しい ADR の追加

連番 `NNNN-kebab-title.md` で追加し、上の表に 1 行追記する。既存の決定を覆す場合は
新しい ADR を作り、古い ADR の Status を `Superseded by ADR-XXXX` に更新する。
