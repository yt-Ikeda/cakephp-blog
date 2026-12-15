# GitHub CI/CD セットアップ手順書（cakephp-setup / blog）

対象: `projects/cakephp-setup/blog`（CakePHP 5.4）
参照: https://qiita.com/ham0215/items/8060dca416b04dae95de （GitHub Actions CI/CD で自動化）

本書は**ユーザー側で実施する作業**の手順書です。実サーバーのホスト名・鍵・パスワード等の秘密情報は本書に**記載しません**。

---

## 1. 前提（確認済みの環境事実）

- `git 2.56.1.windows.1` 利用可
- `gh` CLI **2.106.1 導入済み**（winget、2026-12-15）／`gh auth status` = `yt-Ikeda`（scopes: `repo`, `workflow`）
  - 既存ターミナルの PATH は更新されない → `C:\Program Files\GitHub CLI\gh.exe` をフルパスで呼ぶ
- ローカル git **初期化・初回コミット済み**（`6a4f887` 起点）
- `.gitignore` はスケルトン由来で以下を除外済み:
  - `config/app_local.php`, `config/.env`, `logs/*`, `tmp/*`, `vendor/*`, `.phpunit.cache`, `tests.sqlite`

## 2. GitHub リポジトリ作成と push

> **✅ 実施済み（2026-12-15）**: `gh repo create cakephp-blog --private --source=. --remote=origin --push` で作成・push 完了。
> 対象: `yt-Ikeda/cakephp-blog`（**Private**）、branch `main`。以下は手順の記録。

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

> **2026-12-15 実測：無料プランの Private リポジトリでは設定不可（HTTP 403
> "Upgrade to GitHub Pro or make this repository public to enable this feature."）。
> 現状は**未適用**。GitHub Pro 加入、またはリポジトリを Public 化した時点で再実施する。**

記事の「Require status checks to pass」に相当します。

1. GitHub リポジトリ → **Settings** → 左メニュー **Branches**（または **Rules → Rulesets**）
2. **Add branch protection rule**（または new rule set）
3. Branch name pattern: `main`
4. 有効化する項目:
   - **Require a pull request before merging**
   - **Require status checks to pass before merging** → 次のチェックを追加
     （**チェック実行名に完全一致で照合**されるため、マトリクス分を列挙する）:
     - `testsuite (8.2, lowest)`
     - `testsuite (8.4, highest)`
     - `testsuite (8.5, highest)`
     - `Coding Standard & Static Analysis`（phpcs / phpstan）
   > `testsuite` だけを指定すると1つも一致せず、**PR がマージできなくなる**。
5. （推奨）**Do not allow bypassing the above settings**（API では `enforce_admins: true`）。
   `false` の場合、**管理者自身の直接 push は status checks をバイパスできる**。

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
