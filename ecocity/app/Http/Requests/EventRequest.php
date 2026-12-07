<?php

namespace App\Http\Requests;

use App\Models\Event;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

/** Создание и редактирование мероприятия (раздел 7.1). Даты вводятся в часовом поясе отображения. */
class EventRequest extends FormRequest
{
    public const DATE_FORMAT = 'Y-m-d\TH:i';

    private const DATES = ['starts_at', 'ends_at', 'registration_starts_at', 'registration_ends_at'];

    public function authorize(): bool
    {
        $event = $this->route('event');

        return $event ? $this->user()->can('update', $event) : $this->user()->can('create', Event::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['description' => str_replace("\r\n", "\n", trim((string) $this->input('description')))]);
    }

    public function rules(): array
    {
        $date = ['bail', 'required', 'date_format:'.self::DATE_FORMAT];

        return [
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'direction_id' => ['required', 'integer', 'exists:directions,id'],
            'description' => ['required', 'string', 'min:50', 'max:10000'],
            'location' => ['required', 'string', 'max:255'],
            'max_participants' => ['required', 'integer', 'min:'.config('ecocity.min_team_size'), 'max:1000'],
            'starts_at' => $date,
            'ends_at' => [...$date, 'after:starts_at', function (string $attribute, string $value, Closure $fail) {
                $start = (string) $this->input('starts_at');
                if (Carbon::hasFormat($start, self::DATE_FORMAT) && Carbon::parse($start)->addHours(12)->lt(Carbon::parse($value))) {
                    $fail(__('ecocity.event_too_long'));
                }
            }],
            'registration_starts_at' => $date,
            'registration_ends_at' => [...$date, 'after_or_equal:registration_starts_at', 'before_or_equal:starts_at'],
            // тип проверяется по содержимому файла
            'image' => ['nullable', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:2048',
                'dimensions:min_width=800,min_height=450,max_width=6000,max_height=6000'],
            'remove_image' => ['nullable', 'boolean'],
            'version' => [$this->route('event') ? 'required' : 'nullable', 'integer'],
        ];
    }

    /** Поля модели, даты переведены в UTC. */
    public function eventData(): array
    {
        $data = $this->safe()->except(['image', 'remove_image', 'version']);

        foreach (self::DATES as $field) {
            $data[$field] = Carbon::createFromFormat('!'.self::DATE_FORMAT, $data[$field], config('ecocity.display_timezone'))->utc();
        }

        return $data;
    }
}
