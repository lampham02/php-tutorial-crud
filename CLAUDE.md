# Practice PHP - basic user system

Scope: 
 - Register / Login / Logout screens
 - Admin/user account:
   + User account can see own account and change variables (name, username, email, password)
   + Admin account can view and change all users

Current MySQL database: schema "myapp",
 - users table:
   + id: INT, auto inc, primary
   + username: varchar(255) UNIQUE
   + email: varchar(255) UNIQUE
   + password: varchar(255) hashed using password_hash()
   + name: varchar(255)
   + is_admin: boolean

Requirements:
 - No frameworks/external libraries
 - Separate DB, logic and UI layers
 - Follow normal security conventions (protect against SQL/HTML injection, accessing pages non-user is not supposed to access...)
 - To learn PHP and practice, not a production app
 - No styling until explicitly said to