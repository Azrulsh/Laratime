# Access rules

Public registration is disabled for both GET and POST. Administrators create accounts from Users.

Projects and time entries belong to their creator. Administrators can manage all records; other users can only access their own records and select their own projects. Ownership is assigned by the server and cannot be changed through submitted fields. Work types remain shared reference data.

Existing records have no owner after migration and are visible only to administrators. Assign owners deliberately before sharing legacy data; the migration does not guess ownership. Run `php artisan migrate` before using this version.

Lists load 50 records per server page, newest first. Bulk selection applies to the current server page. Use pagination links to browse additional records.
