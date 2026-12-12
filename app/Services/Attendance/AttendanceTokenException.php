<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Raised when an attendance QR token may not be issued. The message is
 * English and safe to show to the student.
 */

namespace App\Services\Attendance;

use RuntimeException;

final class AttendanceTokenException extends RuntimeException {}
