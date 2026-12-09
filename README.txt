Developer setup, database, testing, and deployment instructions are in documentation/.
Start with documentation/Local Setup.txt.

Sign-in persists on this browser for up to 30 days per login. Logout revokes
that browser's credential. A password reset link expires after 30 minutes;
a successful reset invalidates all of the user's links and signed-in devices.

AI TOOLS USED:

	CODEX:
	- Audits: Used to audit code against requirements and point out where improvement was needed
	- File Ports: Files written in a .html file were ported over to a .php file. Code was largely unchanged except for integration of the safeguard into those pages
	- Statements: JavaScript statements handling user data previously used local data or placeholders. Codex was instructed to maintain the original logic, but implement prepared statement queries so that features could utilize data 		stored in the DB
	- Locally Hosting: Was used to setup a local hosting environment to test deployment. Wrote a script to disable safeguard on local tests in order to test website pages without an account
	- Testing: Was instructed to run edge-case tests on features, such as the timers, log in, log out, and account creation.  
	- Detecting Security Critical Errors: Used to run security checks on logout.php and login.php. Fixed bug where tasks could be seen from other users logged in on the same browser. Ensured that even users with another users 			database ID could not pull data
	- Webhost compat: Configured forgot password function to accept environment variables from the host website
