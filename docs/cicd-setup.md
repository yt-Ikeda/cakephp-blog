# GitHub CI/CD セットアップ手順書（cakephp-setup / blog）

対象: `projects/cakephp-setup/blog`（CakePHP 5.4）
参照: https://qiita.com/ham0215/items/8060dca416b04dae95de （GitHub Actions CI/CD で自動化）

本書は**ユーザー側で実施する作業**の手順書です。実サーバーのホスト名・鍵・パスワード等の秘密情報は本書に**記載しません**。

---

## 1. 前提（確認済みの環境事実）

- `git 2.56.1.windows.1` 利用可
- `gh` CLI は**未インストール** → リポジトリ作成は GitHub Web UI で行う
- ローカルにはまだ `.git` が無い（未初期化）
- `.gitignore` はスケルトン由来で以下を除外済み:
  - `config/app_local.php`, `config/.env`, `logs/*`, `tmp/*`, `vendor/*`, `.phpunit.cache`, `tests.sqlite`

## 2. GitHub リポジトリ作成と push

1. GitHub Web UI → **New repository**
   - 名前: 例 `cakephp-blog`
   - **Public / Private** を選択（社内運用ルールに従う）
   - **Add a README / .gitignore / license は追加しない**（ローカルに既存ファイルがあるため）
2. ローカルで git init と初回コミット（実行前に確認画面を出す）:

   ```powershell
   cd C:\data\yellowtails\AI_Test\projects\cakephp-setup\blog
   git init
   git add .
   git commit -m "Initial commit: CakePHP 5 blog app with CI/CD workflows"
   ```

3. push（認証はユーザー側で設定。HTTPS の場合は GitHub トークン、または SSH 鍵）:

   ```powershell
   git branch -M main
   git remote add origin https://github.com/<owner>/<repo>.git
   git push -u origin main
   ```

> 注意: `git add .` の前に `git status` で **`config/app_local.php` / `.env` / `tmp/` / `logs/` / `vendor/` が含まれないこと**を必ず確認する（機密・巨大ファイルの push 防止）。

## 3. ブランチ保護ルール（テスト失敗PRのマージ禁止）

記事の「Require status checks to pass」に相当します。

1. GitHub リポジトリ → **Settings** → 左メニュー **Branches**（または **Rules → Rulesets**）
2. **Add branch protection rule**（または new rule set）
3. Branch name pattern: `main`
4. 有効化する項目:
   - **Require a pull request before merging**
   - **Require status checks to pass before merging** → 次のチェックを追加:
     - `testsuite`（PHPUnit マトリクス）
     - `Coding Standard & Static Analysis`（phpcs / phpstan）
5. （推奨）**Do not allow bypassing the above settings**

これで、CI が失敗した PR はマージボタンが押せなくなります。

## 4. Secrets / Variables の登録（CD 用・SSH デプロイ）

1. リポジトリ → **Settings** → 左メニュー **Secrets and variables** → **Actions**
2. **Secrets** タブ → **New repository secret**:

   | Name | 中身（登録はユーザーが行う） |
   |---|---|
   | `SSH_PRIVATE_KEY` | SSH 秘密鍵（鍵ファイルの中身を貼り付け） |
   | `SSH_HOST_KEY_FINGERPRINT` | サーバーのホスト鍵フィンガープリント（known_hosts 確認用） |

3. **Variables** タブ → **New repository variable**:

   | Name | 中身 |
   |---|---|
   | `DEPLOY_HOST` | デプロイ先ホスト名 |
   | `DEPLOY_USER` | SSH ユーザー名 |
   | `DEPLOY_PATH` | デプロイ先パス |

> これらは `.github/workflows/deploy.yml` が `${{ secrets.* }}` / `${{ vars.* }}` で参照します。
> **値を YAML やリポジトリのファイルに直接書かないでください。**

## 5. ワークフロー構成（作成・変更済み）

| ファイル | 役割 | 実行タイミング |
|---|---|---|
| `.github/workflows/ci.yml` | CI: PHPUnit + phpcs + phpstan | `main` への push、すべての PR、手動実行 |
| `.github/workflows/deploy.yml` | CD（雛形・echo のみ） | **CI 成功後**かつ `main` のときのみ |
| `.github/workflows/stale.yml` | 既存（stale issue 管理） | 変更なし |

- `deploy.yml` は現在**雛形（何も送信しない）**。実デプロイ（rsync 等）はサーバー仕様確定後に別ステップで実装する。
- デプロイを実行したくない期間は、デプロイジョブを無効化するか `if:` 条件で制御する。

## 6. 動作確認

### CI の正常系
1. ローカルで `composer test`（= `vendor/bin/phpunit`）が通ることを確認してから push
2. GitHub の **Actions** タブで `CI` ワークフローが緑（✓）になることを確認

### CI の異常系（マージブロックの確認）
1. 作業ブランチでテストをわざと失敗させる（例: `tests/TestCase/Controller/ArticlesControllerTest.php` の期待値を壊す）
2. `main` 向け PR を作成 → PR 下部に **All checks have failed** と表示されることを確認
3. ブランチ保護下ではマージボタンが無効なことを確認
4. 確認後、変更を破棄する（`git checkout -- <file>`）

### CD の確認
1. `main` へマージ（CI 成功後）→ Actions で `Deploy to Production` が走り、`Deploy (placeholder)` が出力を返すことを確認
2. PR 作成時には `Deploy to Production` が**実行されない**ことを確認

## 7. データ安全性の注意

- push 対象外（`.gitignore` 済み）: `config/app_local.php`, `.env`, `tmp/`, `logs/`, `vendor/`, `tests.sqlite`
- 秘密鍵・パスワード・API キーは GitHub Secrets 以外に書かない
- 本書・セッションノートに実サーバー情報・鍵の値を転記しない
