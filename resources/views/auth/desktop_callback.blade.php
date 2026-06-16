<!DOCTYPE html>
<html>
<head>
    <title>Authenticating...</title>
</head>
<body>
    <script>
        const token = "{{ $token }}";
        if (token) {
            localStorage.setItem('auth_token', token);
            window.location.href = "{{ route('dashboard') }}";
        }
    </script>
    <div style="display: flex; justify-content: center; align-items: center; height: 100vh; font-family: sans-serif; background: #1e1e1e; color: white;">
        <p>Authenticating your desktop app...</p>
    </div>
</body>
</html>
