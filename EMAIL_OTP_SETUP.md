# Email OTP sign-in setup

Email OTP is required for every account. Existing Admin, HR I, other HR, and
Employee accounts keep their current passwords; after a correct password, the
HRMS sends a 6-digit code to the email address already saved on that account.
The user must enter the code before the session is authenticated.

## Configure SMTP before enabling sign-in

The application sends email through an authenticated SMTP server using TLS.
Add these values to the root `.env` file (or set them in the hosting
environment). Never commit real SMTP credentials.

```dotenv
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_ENCRYPTION=tls
SMTP_USERNAME=delapena.joel.ocat@gmail.com
SMTP_PASSWORD=your-16-character-app-password
SMTP_FROM_EMAIL=delapena.joel.ocat@gmail.com
SMTP_FROM_NAME=St. Agnes Academy HRMS
```

Port `587` with `tls` uses STARTTLS. Port `465` with `ssl` uses implicit TLS.
For Gmail or Google Workspace, use `smtp.gmail.com`, port `587`, `tls`, and an
app password for `SMTP_PASSWORD` (not the mailbox's regular password). Follow
the SMTP provider's current instructions for other providers.

For Docker Compose, these settings are read from the root `.env` file and
passed to the web container. For local XAMPP, the application's `.env` loader
reads the same values. Restart the web server/container after changing them.

## Existing accounts and rollout

No account migration, password reset, or OTP enrollment is required. Each
existing account uses its current saved email address on the next login. Before
rolling this out, verify that every account has a valid, accessible email
address and that SMTP delivery works. Accounts with missing or inaccessible
email must have their address corrected by an administrator before that user
can sign in.

Codes expire after 5 minutes. A live countdown is shown on the verification
screen. A code can be tried 5 times; up to 3 resend
requests are allowed, with at least 60 seconds between sends. Email delivery
failure blocks sign-in rather than bypassing OTP. The code itself is never
stored in the database or written to application logs.
