Export existing application data from the configured source database:

```sh
php artisan db:export-seed
```

This creates `existing-data.json`, including application records, audit history,
user password hashes, and personal data. The snapshot is ignored by Git; transfer
it privately to the same path on the destination. Uploaded files must be copied
separately (the snapshot contains their database paths only).

On a fresh destination database, using the same schema version:

```sh
php artisan migrate
php artisan db:seed --class=ExistingDataSeeder
```

The seeder preserves original IDs and timestamps and refuses nonempty application
tables. It does not alter the source database. Framework migration history,
caches, sessions, queue jobs, and password reset tokens are excluded. The normal
DatabaseSeeder remains unchanged so ordinary seeding does not import private data.
Re-running the export replaces the previous snapshot.
