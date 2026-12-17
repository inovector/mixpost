<?php

namespace Inovector\Mixpost\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Inovector\Mixpost\Models\Media;

class UpdateMedia extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
        ];
    }

    public function handle(): Media
    {
        $media = Media::findOrFail($this->route('media'));

        $media->update(['name' => trim($this->input('name'))]);

        return $media;
    }
}
