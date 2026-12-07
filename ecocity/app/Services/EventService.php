<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\User;
use App\Notifications\EcoNotification;
use App\Support\Tx;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Throwable;

class EventService
{
    public function __construct(private EventImageService $images, private WaitlistService $waitlist) {}

    public function create(array $data, ?UploadedFile $image): Event
    {
        $path = $image ? $this->images->store($image) : null;

        try {
            $event = new Event($data + ['image_path' => $path]);
            $event->forceFill(['status' => EventStatus::Draft, 'version' => 1])->save();
        } catch (Throwable $e) {
            $this->images->delete($path);
            throw $e;
        }

        return $event;
    }

    public function update(Event $event, array $data, int $version, ?UploadedFile $image, bool $removeImage): Event
    {
        $newPath = $image ? $this->images->store($image) : null;

        try {
            [$event, $oldPath] = Tx::run(function () use ($event, $data, $version, $newPath, $removeImage) {
                $locked = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

                // оптимистическая блокировка
                if ($locked->version !== $version) {
                    $this->fail('version', 'stale_event');
                }
                $this->ensureAllowed($locked, $data);

                $oldPath = $locked->image_path;
                $locked->fill($data);
                if ($newPath || $removeImage) {
                    $locked->image_path = $newPath;
                }

                $moved = $locked->isDirty(['starts_at', 'ends_at', 'location']);
                $locked->forceFill(['version' => $version + 1])->save();

                if ($moved) {
                    $this->notifyMoved($locked);
                }
                // лимит мог вырасти — в той же транзакции обрабатываем очередь
                $this->waitlist->process($locked);

                return [$locked, $oldPath];
            });
        } catch (Throwable $e) {
            $this->images->delete($newPath);
            throw $e;
        }

        if ($oldPath !== $event->image_path) {
            $this->images->delete($oldPath);
        }

        return $event;
    }

    /** Удаление разрешено только для черновика. */
    public function delete(Event $event): void
    {
        $path = Tx::run(function () use ($event) {
            $locked = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== EventStatus::Draft || $locked->registrations()->exists()) {
                $this->fail('event', 'delete_only_draft');
            }
            $path = $locked->image_path;
            $locked->delete();

            return $path;
        });

        $this->images->delete($path);
    }

    private function ensureAllowed(Event $event, array $data): void
    {
        $locked = in_array($event->status, [EventStatus::RegistrationClosed, EventStatus::Completed, EventStatus::Cancelled], true);

        if ($locked) {
            foreach (['starts_at', 'ends_at'] as $field) {
                if ($data[$field]->format('Y-m-d H:i') !== $event->$field->format('Y-m-d H:i')) {
                    $this->fail($field, 'field_locked');
                }
            }
            if ((int) $data['max_participants'] !== $event->max_participants) {
                $this->fail('max_participants', 'field_locked');
            }
        }

        if (in_array($event->status, [EventStatus::RegistrationOpen, EventStatus::RegistrationClosed], true)) {
            $occupied = $event->occupiedSeats();

            if ((int) $data['max_participants'] < $occupied) {
                $this->fail('max_participants', 'limit_below_occupied', ['occupied' => $occupied]);
            }
        }
    }

    private function notifyMoved(Event $event): void
    {
        $users = User::whereHas('registrationMembers.registration', fn ($q) => $q
            ->where('event_id', $event->id)->where('status', RegistrationStatus::Confirmed))->get();

        Notification::send($users, new EcoNotification(__('ecocity.notify.event_moved', ['event' => $event->title]), "/events/{$event->id}"));
    }

    private function fail(string $field, string $message, array $replace = []): never
    {
        throw ValidationException::withMessages([$field => __("ecocity.$message", $replace)]);
    }
}
