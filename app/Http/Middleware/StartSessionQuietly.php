<?php

namespace App\Http\Middleware;

use Illuminate\Session\Middleware\StartSession;

/**
 * The session, except that a page the browser loads by itself does not write it back.
 *
 * The examiner dashboard pre-loads exam pages for offline marking and the menu polls for messages. Each of those requests
 * reads the session when it starts and, with the file driver, writes the whole thing back when it finishes. One that started
 * before a role switch and finished after it wrote the old role back, so "Switch Profile" appeared to do nothing for examiners
 * with many pages to pre-load. A request like that has nothing to save, so it saves nothing (and no longer uses up a message
 * the next page was meant to show). It still counts as activity, so the session does not expire under an open page.
 */
class StartSessionQuietly extends StartSession
{
    protected function saveSession($request)
    {
        if ($this->isBackgroundRead($request)) {
            $this->keepAlive();

            return;
        }

        parent::saveSession($request);
    }

    /** A GET the browser made by itself (fetch, pre-loading) for an examiner page or the message poll. */
    private function isBackgroundRead($request): bool
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return false;
        }
        $dest = $request->headers->get('Sec-Fetch-Dest');
        if ($dest === null || in_array($dest, ['document', 'iframe', 'frame'], true)) {
            return false;   // a page the person opened
        }

        return $request->is('examiner/*') || $request->is('messages/*');
    }

    /** Count as activity without writing: the file driver expires a session by the age of its file. */
    private function keepAlive(): void
    {
        if (config('session.driver') === 'file' && ($id = $this->manager->driver()->getId())) {
            @touch(rtrim((string) config('session.files'), '/') . '/' . $id);
        }
    }
}
