Hello {{ $userName }},

A super-admin has created an account for you on {{ $appName }}.

Role: {{ $userRole }}
Email: {{ $userEmail }}
Password: {{ $userPassword }}

Log in here: {{ $loginUrl }}

Please change your password after your first login.
Do not share these credentials with anyone.

© {{ date('Y') }} {{ $appName }}
