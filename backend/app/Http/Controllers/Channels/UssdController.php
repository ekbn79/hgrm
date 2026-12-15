<?php

namespace App\Http\Controllers\Channels;

use App\Http\Controllers\Controller;
use App\Services\UssdMenu;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class UssdController extends Controller
{
    public function __invoke(Request $request, UssdMenu $menu): Response
    {
        $data = $request->validate([
            'sessionId' => ['required', 'string', 'max:120'],
            'phoneNumber' => ['required', 'string', 'max:20'],
            'text' => ['nullable', 'string', 'max:2000'],
        ]);

        return response($menu->handle($data['phoneNumber'], (string) ($data['text'] ?? '')), 200)
            ->header('Content-Type', 'text/plain');
    }
}
