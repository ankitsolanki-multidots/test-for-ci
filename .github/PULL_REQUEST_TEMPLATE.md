## Summary

<!-- What does this PR change? -->

## Manual workflows

These do **not** run automatically.

GitHub’s **Run workflow** page always opens on `main`. A link cannot pre-select this PR branch. Use the CLI below if you want the PR branch chosen for you.

```bash
gh workflow run php.yml --ref "$(gh pr view --json headRefName -q .headRefName)"
gh workflow run blank.yml --ref "$(gh pr view --json headRefName -q .headRefName)"
```

Or open a link, click **Run workflow**, and choose this PR branch (not `main`):

- [ ] [PHP Composer](../actions/workflows/php.yml)
- [ ] [CI](../actions/workflows/blank.yml)
