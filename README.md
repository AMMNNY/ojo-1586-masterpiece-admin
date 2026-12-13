# Hissa Masterpiece admin dashboard

This standalone coursework dashboard uses the real-estate theme of the Masterpiece project and stores sample data in its own SQLite database.

1. Install PHP with PDO SQLite, Fileinfo, and mbstring.
2. Run `php setup.php admin@example.test`. Enter a local password at the prompt to create a super admin and demo records.
3. Run `php -S 127.0.0.1:8000 -t public` and open <http://127.0.0.1:8000>.

Super admins can promote regular users and ban regular users or admins. Admins can manage regular accounts, categories, listings with an optional image, and request statuses. Regular accounts cannot open the dashboard. The stats and recent requests use the database. Tables show ten results per page and support search. Images stay outside the public folder and load through an authenticated route.
