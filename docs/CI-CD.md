# CI/CD with GitHub Actions

Every push is checked; every green push to `main` is deployed to the EC2 server (`docs/DEPLOYMENT-EC2.md`). Nothing secret lives in the repository: keys and settings are GitHub secrets and variables, and AWS access comes from a short-lived role, not stored keys.

## What runs when

| When | Workflow | What it does |
|---|---|---|
| Any push, any pull request | **CI** (`.github/workflows/ci.yml`) | **Tests and code style:** PHP 8.4 with the production extensions, `composer install`, `php artisan test` (Pest on SQLite in memory), `pint --test`. **Types, lint and build:** Node 22, `npm ci`, `vue-tsc --noEmit`, `npm run lint:check` (ESLint, no fixing), `npm run build`. A newer push to the same branch cancels the older run. |
| CI passes on a **push to `main`** | **Deploy** (`.github/workflows/deploy.yml`) | Deploys exactly the commit CI tested (see below). |
| By hand, Actions tab | **Deploy** | Deploys the latest `main`, or a commit you name (to roll back). |

CI on a pull request or another branch never deploys.

### How a deploy works

1. GitHub signs the job in to AWS through OIDC and takes on a role that can only add and remove SSH rules on the server's security group.
2. It allows the runner's own IP on port 22 (`/32`, described `github-actions-deploy`). SSH is otherwise closed to GitHub.
3. It connects with the deploy key, checking the server's host key against `EC2_KNOWN_HOSTS`. On the server that key can only run `scripts/deploy.sh`; the job sends nothing but the commit hash.
4. `deploy.sh` checks the commit is on `main`, resets the code to it, builds the images and deploys (maintenance page, migrations, recreated PHP containers, caches, queue restart).
5. The IP rule is removed again, whether the deploy worked or not.
6. It checks `APP_URL/up` (up to 10 tries, 10 seconds apart) and writes a summary: the commit, how it started, the URL.

Only one deploy runs at a time (GitHub's `deploy-production` group, and a lock in `deploy.sh` for deploys started on the server). A running deploy is never cancelled; if two more arrive, only the newest waits.

> **The server's code is reset on every deploy.** `deploy.sh` runs `git checkout --force` to the commit, so anything edited on the server (except `.env`, which git ignores) is lost. It lists what it discards in the log. Change code on your computer and push; on the server, only edit `.env`.

## One-time setup

You need the AWS account ID, the region, the security group ID of the server (EC2 › Instances › the instance › Security), the Elastic IP, and the repository's owner and name with their numeric IDs (for the trust policy's `sub`, below).

### 1. AWS: let GitHub Actions in (OIDC)

**Identity provider** (once per AWS account): IAM › **Identity providers › Add provider**:
- Type **OpenID Connect**, provider URL `https://token.actions.githubusercontent.com`, audience `sts.amazonaws.com`.

**Role:** IAM › **Roles › Create role › Custom trust policy**, name it `gooditems-github-deploy`, with this trust policy (fill in the account ID and repository):

```json
{
  "Version": "2012-10-17",
  "Statement": [
    {
      "Effect": "Allow",
      "Principal": {
        "Federated": "arn:aws:iam::<account-id>:oidc-provider/token.actions.githubusercontent.com"
      },
      "Action": "sts:AssumeRoleWithWebIdentity",
      "Condition": {
        "StringEquals": {
          "token.actions.githubusercontent.com:aud": "sts.amazonaws.com",
          "token.actions.githubusercontent.com:sub": "repo:peteeldrichtaruc-dev@236943504/gooditems@1495007773:environment:production"
        }
      }
    }
  ]
}
```

Only jobs of this repository running in its `production` environment can take the role.

**The `sub` GitHub sends for this repository** includes the owner's and the repository's numeric IDs, not just their names:

```
repo:<owner>@<owner-id>/<repo>@<repo-id>:environment:production
repo:peteeldrichtaruc-dev@236943504/gooditems@1495007773:environment:production
```

The trust policy must match it exactly: for this repository, a policy with the form without IDs (`repo:<owner>/<repo>:environment:production`) was refused with "Not authorized to perform sts:AssumeRoleWithWebIdentity". For another repository or a fork, find its IDs with the API: the owner's `id` from `https://api.github.com/users/<owner>`, and the repository's `id` from `https://api.github.com/repos/<owner>/<repo>` (signed in, for a private repository).

Give the role no managed policies. Add one inline policy, `deploy-ssh-rule`, and nothing else:

```json
{
  "Version": "2012-10-17",
  "Statement": [
    {
      "Sid": "OpenAndCloseSshForTheRunner",
      "Effect": "Allow",
      "Action": [
        "ec2:AuthorizeSecurityGroupIngress",
        "ec2:RevokeSecurityGroupIngress"
      ],
      "Resource": "arn:aws:ec2:<region>:<account-id>:security-group/<sg-id>"
    }
  ]
}
```

Copy the role's ARN (`arn:aws:iam::<account-id>:role/gooditems-github-deploy`) for the variables below.

**Your own SSH access:** keep your own "My IP" rule on the security group as it is. The workflow only adds and removes its own `/32` rule.

### 2. The server: a deploy key that can only deploy

On **your computer** (PowerShell), make a new key just for GitHub Actions, with no passphrase:

```powershell
ssh-keygen -t ed25519 -N '""' -C github-actions-deploy -f gooditems-deploy
```

That makes `gooditems-deploy` (private, for GitHub) and `gooditems-deploy.pub` (public, for the server).

On the **server**, add the public key to `~/.ssh/authorized_keys` as **one line**, with the restrictions in front:

```
restrict,command="bash /home/ubuntu/gooditems/scripts/deploy.sh" ssh-ed25519 AAAA…the rest of gooditems-deploy.pub… github-actions-deploy
```

- `command=…` runs the deploy script whatever the connection asks for. The commit hash the workflow sends reaches the script as `SSH_ORIGINAL_COMMAND`, and the script accepts only a 7 to 40 character hash of a commit on `main`.
- `restrict` turns off a terminal, port, agent and X11 forwarding, and `~/.ssh/rc`.
- Your own key's line stays as it is, so you can still log in normally.

Check it from your computer while your IP is allowed: `ssh -i gooditems-deploy ubuntu@<elastic-ip>` should start a deploy of the latest `main` (and nothing else).

**Host key for `EC2_KNOWN_HOSTS`:** on your computer:

```powershell
ssh-keyscan -t ed25519 <elastic-ip>
```

Before trusting it, compare its fingerprint with the server's own. On the server, `ssh-keygen -lf /etc/ssh/ssh_host_ed25519_key.pub`; on your computer, save the scan to a file and run `ssh-keygen -lf <file>`. They must match. The scanned line (`<elastic-ip> ssh-ed25519 AAAA…`) is the secret.

### 3. GitHub: the environment, secrets and variables

Repository › **Settings › Environments › New environment**: `production`. Put the secrets and variables below **in that environment** (not the repository), so only the deploy job can read them.

**Secrets:**

| Name | Value |
|---|---|
| `EC2_SSH_KEY` | The whole private key file `gooditems-deploy`, including the `-----BEGIN…` and `-----END…` lines. Then delete the file from your computer. |
| `EC2_KNOWN_HOSTS` | The checked `ssh-keyscan` line. |

**Variables:**

| Name | Example |
|---|---|
| `AWS_ROLE_ARN` | `arn:aws:iam::123456789012:role/gooditems-github-deploy` |
| `AWS_REGION` | `ap-southeast-1` |
| `EC2_SECURITY_GROUP_ID` | `sg-0123456789abcdef0` |
| `EC2_USER` | `ubuntu` |
| `EC2_HOST` | The Elastic IP, the same address that is in `EC2_KNOWN_HOSTS` |
| `APP_URL` | `https://gooditems.13-250-10-20.sslip.io` (no slash at the end) |

**Optional, a manual approval:** in the `production` environment, tick **Required reviewers** and add yourself. Every deploy then waits for a click under Actions. Without it, a green push to `main` deploys on its own.

**Optional, protect `main`:** Settings › Branches › add a rule for `main` requiring the "Tests and code style" and "Types, lint and build" checks, so nothing reaches `main` without passing CI.

### 4. The first automatic deploy

The server runs whichever `deploy.sh` it has. If it still has the older version (with `git pull`), the first deploy from Actions pulls the latest `main` and deploys it; from then on the server has this version, which deploys the exact commit asked for. Nothing to do by hand.

## Deploying by hand

Actions › **Deploy** › **Run workflow** (branch `main`) › leave **Commit to deploy** empty › **Run workflow**. It deploys the latest `main` without waiting for a new push (after changing a secret, say).

For `.env`-only changes there's no need for a deploy: on the server, run `bash scripts/reload-env.sh` (`docs/DEPLOYMENT-EC2.md`, "After changing .env").

## Rolling back

1. Find the last good commit: the summary of an earlier Deploy run shows it, or the repository's commit list.
2. Actions › **Deploy** › **Run workflow**, paste its hash (7 or more characters) into **Commit to deploy**, and run it.

The commit must already be on `main`; anything else is refused. The next push to `main` deploys forward again, so push the fix (or a revert) to `main` soon after.

**Database changes are not rolled back.** The deploy only runs new migrations. If the release you're leaving added a migration the older code can't work with, either fix forward, or roll the migration back on the server first (`docker compose -f compose.prod.yaml exec app php artisan migrate:rollback --step=1`), knowing that this drops what the migration added.

A commit from before this setup has the older `deploy.sh`. Rolling back to one works, and the next deploy again deploys the latest `main` (step 4 above).

## When a deploy fails

| What you see | Look at |
|---|---|
| CI red | The failing step's log. Run the same command locally (`CLAUDE.md`, Commands). |
| Deploy didn't start after a green CI | It only follows CI on a push to `main`. Pull request runs and other branches never deploy. |
| "Not authorized to perform sts:AssumeRoleWithWebIdentity" or "Could not assume role" | The trust policy's `sub` must be exactly `repo:peteeldrichtaruc-dev@236943504/gooditems@1495007773:environment:production` (with the IDs; see step 1), the job must run in the `production` environment, the provider's audience must be `sts.amazonaws.com`, and `AWS_ROLE_ARN` must name this role. |
| "Host key verification failed" | `EC2_KNOWN_HOSTS` doesn't match the server (a new instance or Elastic IP). Scan and check it again. |
| "Permission denied (publickey)" | The `authorized_keys` line (one line, the right public key) and `EC2_SSH_KEY` (the whole private key). |
| Exit code 2 / 3 / 4 | 2: no `.env` on the server. 3: another deploy was running; run it again. 4: the commit isn't on `main`. |
| Smoke test failed | `docker compose -f compose.prod.yaml logs app` on the server. The site may still show the maintenance page; the deploy log says how to bring it back. |
| A `github-actions-deploy` rule left on the security group | Only if the job was killed before cleaning up. Delete the rule in the EC2 console. |
