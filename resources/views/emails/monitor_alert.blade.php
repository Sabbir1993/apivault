<!DOCTYPE html>
<html>
<head>
    <title>API Monitor Down Alert</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <h2 style="color: #ef4444;">🚨 Monitor Alert: {{ $payload['monitor'] ?? 'Unknown' }}</h2>
    <p>Your API monitor has detected a failure.</p>
    
    <table style="width: 100%; border-collapse: collapse; margin-top: 15px;">
        <tr>
            <td style="padding: 8px; border-bottom: 1px solid #eee; font-weight: bold; width: 120px;">URL:</td>
            <td style="padding: 8px; border-bottom: 1px solid #eee;">{{ $payload['url'] ?? '-' }}</td>
        </tr>
        <tr>
            <td style="padding: 8px; border-bottom: 1px solid #eee; font-weight: bold;">Status Code:</td>
            <td style="padding: 8px; border-bottom: 1px solid #eee;">{{ $payload['status_code'] ?? '-' }}</td>
        </tr>
        <tr>
            <td style="padding: 8px; border-bottom: 1px solid #eee; font-weight: bold;">Error:</td>
            <td style="padding: 8px; border-bottom: 1px solid #eee; color: #ef4444;">{{ $payload['error'] ?? '-' }}</td>
        </tr>
        <tr>
            <td style="padding: 8px; border-bottom: 1px solid #eee; font-weight: bold;">Time:</td>
            <td style="padding: 8px; border-bottom: 1px solid #eee;">{{ $payload['checked_at'] ?? now()->toIso8601String() }}</td>
        </tr>
    </table>
    
    <p style="margin-top: 20px; font-size: 12px; color: #777;">
        This alert was generated automatically by your API Monitoring System.
    </p>
</body>
</html>
