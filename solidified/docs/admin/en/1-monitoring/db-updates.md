# Database Updates

The DB Updates section shows the **history of database structure updates** — the schema changes Hubzilla has recorded as applied to your database. It is read-only.

![DB Updates section with the update history](db-updates/db-updates.png)

## What You See

The count of records, then a table with one row per recorded update, newest first (at most 100):

| Column | Description |
|--------|-------------|
| **Update** | The update's number |
| **Status** | **Applied**, or a red **Failed** badge |

"No DB update records." means no update has been recorded yet — normal on a hub installed from a recent version, where the schema was created up to date.

## Running Updates

Updates are not run from this page. Hubzilla applies pending schema updates itself when the code is upgraded: they run automatically on the next request or cron run after a `git pull` / `util/udall`.

If an update fails, Hubzilla notifies the admin, and you can retry it — or mark it successful if you applied it by hand — from the classic admin page `/admin/dbsync`.

## After an Upgrade

**Recommended post-upgrade checklist:**
1. Visit this section — check that the newest update is **Applied**.
2. Visit **Logs** — check for new errors (e.g. missing columns or tables).
3. Visit **Summary** — confirm the version and the counts look right.
4. Test a login as a regular user.
