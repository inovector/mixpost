<?php

namespace Inovector\Mixpost\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Inovector\Mixpost\Actions\CreatePixelfedApp as CreatePixelfedAppAction;
use Inovector\Mixpost\Facades\ServiceManager;
use Symfony\Component\HttpFoundation\Response;

class CreatePixelfedApp extends FormRequest
{
    public function rules(): array
    {
        return [
            'server' => ['required', 'string', 'max:255'],
        ];
    }

    public function handle(): void
    {
        $server = CreatePixelfedAppAction::normalizeServer($this->input('server'));

        if (ServiceManager::get("pixelfed.$server", 'configuration')) {
            return;
        }

        $result = (new CreatePixelfedAppAction)($server);

        if (isset($result['error'])) {
            $errors = ['server' => [$result['error']]];

            throw new HttpResponseException(
                response()->json(['errors' => $errors], Response::HTTP_UNPROCESSABLE_ENTITY)
            );
        }
    }
}
