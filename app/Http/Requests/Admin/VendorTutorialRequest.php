<?php

namespace App\Http\Requests\Admin;

use App\Models\VendorTutorial;
use App\Support\AdminAccess;
use App\Support\YouTubeUrl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create / update form for a tutorial. Authorization is repeated here (fail closed) as well as in the
 * route middleware. The video ID is NEVER read from the request: it is derived from the submitted URL by
 * App\Support\YouTubeUrl, and any client-supplied youtube_video_id / published_at / created_by is ignored
 * because validated() only returns the rules below.
 */
class VendorTutorialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return AdminAccess::check();
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:2000'],
            'youtube_url' => ['required', 'string', 'max:2048', function (string $attribute, mixed $value, \Closure $fail) {
                if (YouTubeUrl::extractVideoId(is_string($value) ? $value : null) === null) {
                    $fail('Enter a valid YouTube video link, for example https://www.youtube.com/watch?v=… or https://youtu.be/…. Embed code, playlists and other websites are not accepted.');
                }
            }],
            'category' => ['required', 'string', Rule::in(VendorTutorial::CATEGORIES)],
            'duration' => ['nullable', 'string', 'regex:/\A(?:\d{1,2}:[0-5]\d:[0-5]\d|[0-5]?\d:[0-5]\d)\z/'],
            'is_featured' => ['boolean'],
            'display_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'status' => ['required', Rule::in([VendorTutorial::STATUS_DRAFT, VendorTutorial::STATUS_PUBLISHED])],
        ];
    }

    public function messages(): array
    {
        return [
            'duration.regex' => 'Duration must look like 04:35 (minutes:seconds) or 1:02:30 (hours:minutes:seconds).',
            'category.in' => 'Choose one of the listed categories.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $duration = trim((string) $this->input('duration'));

        $this->merge([
            'is_featured' => $this->boolean('is_featured'),
            'duration' => $duration === '' ? null : $duration,
            'display_order' => $this->input('display_order') === null || $this->input('display_order') === '' ? 0 : $this->input('display_order'),
        ]);
    }

    /** Validated attributes plus the server-derived, canonical YouTube fields. */
    public function tutorialAttributes(): array
    {
        $data = $this->validated();
        $id = YouTubeUrl::extractVideoId($data['youtube_url']);

        $data['youtube_video_id'] = $id;
        $data['youtube_url'] = YouTubeUrl::watchUrl($id);

        return $data;
    }
}
