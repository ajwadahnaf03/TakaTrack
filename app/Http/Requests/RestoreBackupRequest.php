<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RestoreBackupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // users can only restore into their own account
    }

    public function rules(): array
    {
        return [
            'backup' => ['required', 'file', 'extensions:json', 'max:10240'], // 10 MB
            'confirm' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'backup.required' => 'Choose a backup file first.',
            'backup.extensions' => 'Choose the .json file that TakaTrack made.',
            'backup.max' => 'The file is larger than 10 MB.',
            'backup.uploaded' => 'The file could not be uploaded. It may be too large for this server.',
            'confirm.accepted' => 'Tick the box to confirm that your current data will be replaced.',
        ];
    }
}
