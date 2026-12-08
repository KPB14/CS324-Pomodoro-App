Account feature setup

On Wasmer, attach a MySQL database to the app. The app can use Wasmer's
DB_HOST, DB_PORT, DB_NAME, DB_USERNAME and DB_PASSWORD automatically.
Remove any leftover local DB_DSN variable from Wasmer so it can use these
settings. An explicit DB_DSN, DB_USER and DB_PASSWORD still work for local
or externally hosted MySQL. Initialize a fresh database with DB/Database.sql.

For an existing installation, apply DB/migrations/002_remember_tokens.sql once
with a migration account. Fresh installs include this table in DB/Database.sql.
The full schema drops tables; use the migration for a database containing data.

Set APP_BASE_URL to the app's public base URL (including any subdirectory)
in the PHP server's environment. Reset links use this trusted URL. Configure
PHP mail delivery in php.ini, including a sender and a working mail relay.
For local testing, use a local SMTP catcher; on Windows set SMTP, smtp_port
and sendmail_from. To send via Gmail instead, enable Google 2-Step Verification
and create an App Password. Set GMAIL_SMTP_USER to the Gmail address and
GMAIL_SMTP_APP_PASSWORD to the App Password in the PHP launcher environment.
Keep the password out of source control. Gmail delivery uses the PHP cURL
extension and STARTTLS. Restart PHP after changing its settings. Use HTTPS
when hosting outside localhost.

Sign-in persists on this browser for up to 30 days per login. Logout revokes
that browser's credential. A password reset link expires after 30 minutes;
a successful reset invalidates all of the user's links and signed-in devices.
