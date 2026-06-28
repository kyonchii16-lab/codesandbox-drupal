# ADR-0001: Docker Drupal 11 上に configuration-as-code で構築

- **Status**: Accepted
- **Date**: 2026-06-28

## Context

RCNP 理論グループの公式サイトを新規に作る。現行サイトは Google Sites 製で簡素。
リポジトリには Docker ベースの Drupal 11 環境（`docker-compose.yml` で web + MariaDB）が
用意済みで、これを土台にする。

環境上の重要な注意（詳細は `CLAUDE.md`）:
- コンテナ内で **Composer ルート = `/opt/drupal`**、**docroot = `/opt/drupal/web`（= `/var/www/html`）**
  の二重パス。drush/composer は docroot 基準のパスに注意。
- ホストの `./web/{modules,themes,sites}` が docroot にマウントされる。
- サイトログインは `admin` / `admin`。

## Decision

管理画面のクリック操作ではなく、**configuration-as-code** で構築する。すなわち:
- 構造（コンテンツタイプ・フィールド・ブロック配置・メニュー・言語設定）と初期コンテンツは、
  冪等な **drush php:script**（`web/modules/custom/rcnp_theory/scripts/*.php`）で生成する。
- 見た目はカスタムテーマ、振る舞いはカスタムモジュールにコードとして持つ。

## Consequences

- DB を作り直しても、スクリプト再実行で同じ構造を再現できる（手順は [`STATUS.md`](./STATUS.md)）。
- 変更がコードに残りレビュー・履歴管理しやすい。
- ただしコンテンツ実体は DB にあり、コード化（`drush cex`）は別途必要（→ [ADR-0007](./0007-git-tracking-scope.md)）。
- 個別の設計判断は ADR-0002〜0007 に分割。環境の詳細は本 ADR と `CLAUDE.md` を正とする。
