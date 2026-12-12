<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Attendance check-in settings. The QR secret is read from the
 * environment only; when it is empty, AttendanceQrTokenService derives a
 * separate key from APP_KEY. Never commit a real secret.
 */

return [

    // Check-in opens this many minutes before the event starts and closes when it ends.
    'early_checkin_minutes' => (int) env('ATTENDANCE_EARLY_CHECKIN_MINUTES', 60),

    // Lifetime of one attendance QR token, in seconds.
    'qr_ttl_seconds' => (int) env('ATTENDANCE_QR_TTL_SECONDS', 120),

    // HMAC-SHA256 key for attendance QR tokens (at least 32 random bytes, base64 or plain).
    'qr_secret' => env('ATTENDANCE_QR_SECRET'),

    // Attendance QR codes a student may request per minute.
    'qr_issue_per_minute' => (int) env('ATTENDANCE_QR_ISSUE_PER_MINUTE', 10),

];
