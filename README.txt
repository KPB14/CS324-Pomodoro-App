The Pomodoro App is designed to help users manage tasks, and track their productivity. Users can organize their tasks, customize their timer settings, and review their productivity statistics. 

Features: 
Task Management 
- create, edit, delete tasks
- Assign and sort by priority and due dates
- mark tasks as todo or completed

Timer 
- standard pomodoro timer of 25 min intervals with 5 min breaks, with a long break of 15 mins 
- customizable timer durations
- start, pause, resume, stop and reset controls

Productivity Dashboard 
- track completed sessions
- track total focus time
- track weekly productivity statistics

User Account management
- account registration

How to Use: 
Open the app and register for a new account or login with an existing account. Head to the task management page, create a new task or open a previously made task. Edit, complete, delete or reopen tasks as needed. Start a focus session using the timer controls to pause, stop, resume or reset as needed. Complete the session and take the break.

Contribution: 
Keaton: 
- backend development 
- database design and implementation
- account management 

Matthew: 
- frontend development 
- user interface design 
- css styling 

Megan: 
- task management logic
- productivity statistics
- customizable timer 

Demo Video: https://drive.google.com/file/d/10_uZfehIcWmhgIVqP0wsgeiUW8bq5SUI/view?usp=sharing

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
