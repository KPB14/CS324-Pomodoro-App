Account feature setup

For an existing installation, apply DB/migrations/002_remember_tokens.sql once
with a migration account. Fresh installs include this table in DB/Database.sql.
The full schema drops tables; use the migration for a database containing data.

Set APP_BASE_URL to the app's public base URL (including any subdirectory)
in the PHP server's environment. Reset links use this trusted URL. Configure
PHP mail delivery in php.ini, including a sender and a working mail relay.
For local testing, use a local SMTP catcher; on Windows set SMTP, smtp_port
and sendmail_from. Restart PHP after changing its settings. Use HTTPS when
hosting outside localhost.

Sign-in persists on this browser for up to 30 days per login. Logout revokes
that browser's credential. A password reset link expires after 30 minutes;
a successful reset invalidates all of the user's links and signed-in devices.
