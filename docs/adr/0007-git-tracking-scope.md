# ADR-0007: git 追跡対象はカスタムコードのみ

- **Status**: Accepted
- **Date**: 2026-06-28

## Context

当初 `.gitignore` が `/web/` を一括無視していたため、自作の `web/modules/custom/rcnp_theory` と
`web/themes/rcnp`（＝全成果コード）まで無視され、バージョン管理外になっていた。一方で Drupal core /
contrib / 生成物 / 秘密情報は追跡したくない。

## Decision

`.gitignore` を調整し、**自作のカスタムモジュール/テーマのみを追跡**、それ以外の `web/` 配下
（core, contrib, sites, 生成画像）と `.env`・`mysql/data` は無視する。

```gitignore
/web/*
!/web/modules/
/web/modules/*
!/web/modules/custom/
!/web/themes/
/web/themes/*
!/web/themes/rcnp/
```

## Consequences

- 成果コードが履歴管理下に入った（`feature/rcnp-theory-site`、初回コミット `bf199fb`）。
- **コンテンツ・構造は DB（`mysql/data`）にのみ存在**し追跡外。再現は `scripts/*.php`。
  将来 `drush cex` で `./config` にエクスポートしてコード化する選択肢あり（同一サイトUUID前提に注意）。
- 生成画像は再生成可能なため意図的に未追跡。
- **`.env` の実 API キーは未コミット**（無視確認済み・漏洩なし）。要ローテーション検討。
- 関連: 全体方針は [ADR-0001](./0001-build-on-docker-drupal11.md)、状態は [`STATUS.md`](./STATUS.md)。
