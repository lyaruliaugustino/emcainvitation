<?php

namespace App\Actions;

use App\GuestGender;
use App\Models\Event;
use App\Support\GuestRoster;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class ImportGuests
{
    /**
     * Columns a host fills in. They match the guest record, not the card number or reply.
     *
     * @var list<string>
     */
    public const array Columns = ['name', 'phone', 'email', 'gender', 'party_size', 'notes'];

    public function __construct(private IssueGuestPass $issueGuestPass) {}

    /**
     * @return list<string>
     */
    public static function columnsFor(Event $event): array
    {
        return self::Columns;
    }

    /**
     * @return array{
     *     imported: int,
     *     skipped: int,
     *     stopped_at_trial_limit: bool,
     *     stopped_at_guest_cap: bool,
     *     errors: list<array{row: int, message: string}>
     * }
     */
    public function handle(Event $event, UploadedFile $file): array
    {
        $contents = file($file->getRealPath(), FILE_IGNORE_NEW_LINES);

        if ($contents === false) {
            throw ValidationException::withMessages([
                'file' => __('That file could not be read.'),
            ]);
        }

        $rows = array_map(str_getcsv(...), $contents);
        $rows = array_values(array_filter($rows, fn (array $row): bool => $this->rowHasContent($row)));

        if ($rows === []) {
            throw ValidationException::withMessages([
                'file' => __('No guests were found in that file.'),
            ]);
        }

        $first = array_map(fn (mixed $value): string => strtolower(trim((string) $value)), $rows[0]);
        $hasHeader = in_array('name', $first, true);
        $headers = $hasHeader
            ? $first
            : (count($rows[0]) >= 5
                ? ['name', 'phone', 'email', 'gender', 'party_size']
                : ['name', 'phone', 'email', 'party_size']);
        $dataRows = $hasHeader ? array_slice($rows, 1) : $rows;

        if (count($dataRows) > 2000) {
            throw ValidationException::withMessages([
                'file' => __('Import 2,000 guests or fewer at a time.'),
            ]);
        }

        $room = $event->guestSlotsRemaining();

        if ($room === 0) {
            throw ValidationException::withMessages([
                'file' => $event->user?->isLead()
                    ? __('A trial can list :count guests. Become a host to add more.', ['count' => Event::TrialGuestLimit])
                    : __('This event can list :count guests for now.', ['count' => (int) config('events.draft_guest_cap', 500)]),
            ]);
        }

        $roster = GuestRoster::forEvent($event);
        $imported = 0;
        $skipped = 0;
        $stoppedAtTrialLimit = false;
        $stoppedAtGuestCap = false;
        /** @var list<array{row: int, message: string}> $errors */
        $errors = [];

        foreach ($dataRows as $offset => $row) {
            $rowNumber = $offset + ($hasHeader ? 2 : 1);
            $values = [];

            foreach ($headers as $index => $header) {
                $values[$header] = trim((string) ($row[$index] ?? ''));
            }

            $name = $values['name'] ?? '';

            if ($name === '') {
                $errors[] = [
                    'row' => $rowNumber,
                    'message' => __('Name is required.'),
                ];

                continue;
            }

            $email = $values['email'] ?? '';
            $phone = $values['phone'] ?? '';
            $partySize = (int) ($values['party_size'] ?? 1);
            $genderValue = $values['gender'] ?? '';
            $notes = $values['notes'] ?? '';
            $phone = $phone !== '' ? $phone : null;
            $email = str_contains($email, '@') ? $email : null;

            if ($genderValue !== '' && GuestGender::tryFrom($genderValue) === null) {
                $errors[] = [
                    'row' => $rowNumber,
                    'message' => __('Gender must be female, male, other, or prefer_not_to_say.'),
                ];

                continue;
            }

            $gender = $genderValue === '' ? null : GuestGender::tryFrom($genderValue);

            if ($roster->conflicts($name, $phone, $email) !== []) {
                $skipped++;

                continue;
            }

            if ($room !== null && $imported >= $room) {
                if ($event->user?->isLead()) {
                    $stoppedAtTrialLimit = true;
                } else {
                    $stoppedAtGuestCap = true;
                }
                $skipped++;

                continue;
            }

            $this->issueGuestPass->handle($event, [
                'name' => $name,
                'phone' => $phone,
                'email' => $email,
                'gender' => $gender,
                'party_size' => min(30, max(1, $partySize)),
                'notes' => $notes !== '' ? mb_substr($notes, 0, 1000) : null,
            ]);
            $roster->remember($name, $phone, $email);

            $imported++;
        }

        if ($imported === 0 && $skipped === 0 && $errors === []) {
            throw ValidationException::withMessages([
                'file' => __('No guests were found in that file.'),
            ]);
        }

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'stopped_at_trial_limit' => $stoppedAtTrialLimit,
            'stopped_at_guest_cap' => $stoppedAtGuestCap,
            'errors' => $errors,
        ];
    }

    /**
     * @param  array<int, mixed>  $row
     */
    private function rowHasContent(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return true;
            }
        }

        return false;
    }
}
