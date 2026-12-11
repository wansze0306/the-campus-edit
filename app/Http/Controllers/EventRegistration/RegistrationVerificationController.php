<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Public confirmation page opened from the registration QR code. It only
 * confirms that a registration exists and shows its status; the
 * participant appears as initials and no email, ID, role or other personal
 * data is shown. It is not an attendance check-in.
 */

namespace App\Http\Controllers\EventRegistration;

use App\Http\Controllers\Controller;
use App\Models\Registration;
use Illuminate\Http\Response;

class RegistrationVerificationController extends Controller
{
    /**
     * GET /registrations/verify/{code}
     */
    public function show(string $code): Response
    {
        $registration = Registration::query()
            ->where('registration_code', $code)
            ->with(['user:id,name', 'event:id,title,start_at,end_at,venue_id,status', 'event.venue:id,name'])
            ->firstOrFail();

        return response()
            ->view('registrations.verify', ['registration' => $registration])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
