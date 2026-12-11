<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * Supplies published events to the existing homepage design. The Poster
 * Wall, Event Gallery and Campus Timeline use these events; when none are
 * published the homepage keeps its original editorial artwork.
 */

namespace App\Http\Controllers;

use App\Models\Event;
use App\Support\EventArtwork;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

class HomeController extends Controller
{
    public const POSTER_SLOTS = 7;

    public function __invoke(): View
    {
        $events = Event::query()
            ->published()
            ->upcoming()
            ->with(['category', 'venue'])
            ->orderBy('start_at')
            ->limit(8)
            ->get();

        $gallery = $events->values()->map(fn (Event $event, int $index) => $this->present($event, $index));

        return view('home', [
            'posterEvents' => $this->posterEvents($gallery),
            'galleryEvents' => $gallery,
            'timelineEvents' => $gallery->take(6),
            'timelineFilters' => $this->timelineFilters($gallery->take(6)),
        ]);
    }

    /**
     * One published event per Poster Wall slot. The wall's 3D layout is
     * built around POSTER_SLOTS posters, so fewer events are repeated to
     * fill every slot; with no published events the wall stays decorative.
     *
     * @param  Collection<int, array<string, mixed>>  $gallery
     * @return Collection<int, array<string, mixed>>
     */
    private function posterEvents(Collection $gallery): Collection
    {
        if ($gallery->isEmpty()) {
            return collect();
        }

        return collect(range(0, self::POSTER_SLOTS - 1))
            ->map(fn (int $slot) => $gallery[$slot % $gallery->count()]);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Event $event, int $index): array
    {
        [$image, $tagline] = EventArtwork::piece($index);

        return [
            'number' => str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
            'title' => $event->title,
            'url' => route('events.show', $event),
            'category' => $event->category->name,
            'categorySlug' => $event->category->slug,
            'date' => $event->start_at->campus()->format('d M Y'),
            'day' => $event->start_at->campus()->format('d'),
            'month' => strtoupper($event->start_at->campus()->format('M')),
            'time' => $event->start_at->campus()->format('g:i A'),
            'venue' => $event->venue->name,
            'description' => Str::limit($event->description, 220),
            'banner' => $event->bannerUrl(),
            'image' => $event->bannerUrl() ?? $image.'?w=900',
            'thumbnail' => $event->bannerUrl() ?? $image.'?w=800',
            'tagline' => $tagline,
        ];
    }

    /**
     * Up to three most common categories among the timeline events.
     *
     * @return Collection<string, string>
     */
    private function timelineFilters(Collection $events): Collection
    {
        return $events
            ->groupBy('categorySlug')
            ->sortByDesc(fn (Collection $group) => $group->count())
            ->take(3)
            ->map(fn (Collection $group) => $group->first()['category']);
    }
}
