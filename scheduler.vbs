' Local counterpart of the Hostinger cron job: runs "php artisan schedule:run"
' once, without showing a window. The Windows task "CryptoInfo Scheduler"
' starts this file every minute. Not used on the server.
'
' Pause:  Disable-ScheduledTask    -TaskName "CryptoInfo Scheduler"
' Resume: Enable-ScheduledTask     -TaskName "CryptoInfo Scheduler"
' Remove: Unregister-ScheduledTask -TaskName "CryptoInfo Scheduler"

Option Explicit
Dim shell, files, env

Set shell = CreateObject("WScript.Shell")
Set files = CreateObject("Scripting.FileSystemObject")
shell.CurrentDirectory = files.GetParentFolderName(WScript.ScriptFullName)

' A Windows variable of the same name would win over the key in .env.
' This only clears it for the process started here.
Set env = shell.Environment("Process")
If env("OPENAI_API_KEY") <> "" Then env.Remove "OPENAI_API_KEY"
If env("GROQ_API_KEY") <> "" Then env.Remove "GROQ_API_KEY"

' .env holds the settings for Hostinger. This makes Laravel read .env.local.
env("APP_ENV") = "local"

' 0 = hidden window, True = wait until it is done and pass on its exit code.
WScript.Quit shell.Run("cmd /c php artisan schedule:run >nul 2>&1", 0, True)
