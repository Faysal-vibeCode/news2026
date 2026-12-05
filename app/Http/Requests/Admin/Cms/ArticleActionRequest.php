<?php

namespace App\Http\Requests\Admin\Cms;

use App\Support\CmsContent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ArticleActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $action = $this->route('action');
        $article = $this->route('article');

        return match ($action) {
            'verify', 'reject' => $this->user()->can('articles.verify') && $this->user()->can('update', $article),
            'approve', 'publish', 'schedule', 'cancel-schedule', 'withdraw' => $this->user()->can('publish', $article),
            'delete' => $this->user()->can('delete', $article),
            default => $this->user()->can('update', $article),
        };
    }

    protected function prepareForValidation(): void
    {
        if ($this->route('action') === 'schedule' && $this->hasAny(['publication_date', 'publication_time'])) {
            $date = $this->input('publication_date');
            $time = $this->input('publication_time');
            $this->merge(['scheduled_at' => is_string($date) && is_string($time) ? $date.'T'.$time : null]);
        }
    }

    protected function passedValidation(): void
    {
        $data = $this->validated();
        if ($this->route('action') !== 'schedule') {
            return;
        }
        $local = str_replace('T', ' ', $data['scheduled_at']);
        $zone = $data['schedule_timezone'] ?? 'UTC';
        $time = Carbon::parse($local, $zone);
        $wallClock = Carbon::parse($local, 'UTC')->timestamp;
        $transitions = (new \DateTimeZone($zone))->getTransitions($time->timestamp - 86400, $time->timestamp + 86400) ?: [];
        for ($index = 1; $index < count($transitions); $index++) {
            $change = $transitions[$index];
            $before = $transitions[$index - 1]['offset'];
            $after = $change['offset'];
            if ($wallClock >= $change['ts'] + min($before, $after) && $wallClock < $change['ts'] + max($before, $after)) {
                throw ValidationException::withMessages(['scheduled_at' => 'Choose an unambiguous local time outside the daylight-saving change.']);
            }
        }
        if (! $time->isFuture()) {
            throw ValidationException::withMessages(['scheduled_at' => 'Choose a future date and time.']);
        }
        $this->scheduledUtc = $time->utc()->toAtomString();
    }

    private ?string $scheduledUtc = null;

    public function actionData(): array
    {
        return $this->scheduledUtc === null ? $this->validated() : array_replace($this->validated(), ['scheduled_at' => $this->scheduledUtc]);
    }

    public function rules(): array
    {
        return [
            'revision_id' => ['required', 'integer', 'min:0'],
            'confirm' => ['required', Rule::in(['yes'])],
            'notes' => CmsContent::plainRules(5000, in_array($this->route('action'), ['verify', 'reject', 'approve', 'withdraw'], true)),
            'editor_locale' => ['nullable', 'string', CmsContent::localeRule()],
            'schedule_timezone' => ['nullable', 'string', 'timezone:all'],
            'publication_date' => ['nullable', 'date_format:Y-m-d'],
            'publication_time' => ['nullable', 'date_format:H:i'],
            'scheduled_at' => [$this->route('action') === 'schedule' ? 'required' : 'nullable', 'date_format:Y-m-d\TH:i,Y-m-d H:i:s,Y-m-d\TH:i:sP'],
        ];
    }
}
