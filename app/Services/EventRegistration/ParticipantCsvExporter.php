<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Streams a CSV of registrations for one event. Participant names come from
 * the User Information API over real HTTP (never from another module's
 * controller). Spreadsheet formula prefixes are escaped.
 */

namespace App\Services\EventRegistration;

use App\Models\Event;
use App\Models\Registration;
use App\Services\Api\UserServiceClient;
use App\Support\CampusTime;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ParticipantCsvExporter
{
    public const UNAVAILABLE_NAME = 'Name unavailable';

    public function __construct(private readonly UserServiceClient $users) {}

    /**
     * @param  array{status?: string|null, q?: string|null}  $filters
     */
    public function download(Event $event, array $filters = []): StreamedResponse
    {
        $filename = $this->safeFilename($event);
        $eventTitle = (string) $event->title;
        $query = $this->registrationsQuery($event, $filters);

        return response()->streamDownload(function () use ($eventTitle, $query): void {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            // UTF-8 BOM helps spreadsheet apps detect encoding.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Event Name',
                'Registration Reference',
                'Participant Name',
                'Registration Status',
                'Registration Date (MYT)',
            ]);

            $query->orderBy('registered_at')->orderBy('id')
                ->chunkById(100, function ($chunk) use ($out, $eventTitle): void {
                    /** @var array<int, string> $names */
                    $names = [];

                    foreach ($chunk as $registration) {
                        $userId = (int) $registration->user_id;

                        if (! array_key_exists($userId, $names)) {
                            $names[$userId] = $this->resolveName($userId);
                        }

                        fputcsv($out, [
                            $this->csvField($eventTitle),
                            $this->csvField((string) $registration->registration_code),
                            $this->csvField($names[$userId]),
                            $this->csvField((string) $registration->status),
                            $this->csvField(
                                CampusTime::format($registration->registered_at, 'Y-m-d H:i:s')
                            ),
                        ]);
                    }
                });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  array{status?: string|null, q?: string|null}  $filters
     * @return Builder<Registration>
     */
    public function registrationsQuery(Event $event, array $filters = []): Builder
    {
        $status = $filters['status'] ?? null;
        $q = isset($filters['q']) ? trim((string) $filters['q']) : '';

        return Registration::query()
            ->where('event_id', $event->id)
            ->when($status, fn (Builder $query, string $value) => $query->where('status', $value))
            ->when($q !== '', function (Builder $query) use ($q): void {
                $like = '%'.addcslashes($q, '%_\\').'%';
                // Filter only — CSV display names still come from the User Information API.
                $query->where(function (Builder $inner) use ($like): void {
                    $inner->where('registration_code', 'like', $like)
                        ->orWhereHas('user', fn (Builder $users) => $users->where('name', 'like', $like));
                });
            });
    }

    public function csvField(string $value): string
    {
        $trimmed = ltrim($value);

        if ($trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    public function safeFilename(Event $event): string
    {
        $slug = Str::slug(Str::limit($event->title, 60, '')) ?: 'event';

        return 'participants-'.$event->id.'-'.$slug.'.csv';
    }

    private function resolveName(int $userId): string
    {
        $result = $this->users->getUser($userId);

        if ($result->isSuccess() && is_string($result->data['name'] ?? null) && $result->data['name'] !== '') {
            return $result->data['name'];
        }

        return self::UNAVAILABLE_NAME;
    }
}
