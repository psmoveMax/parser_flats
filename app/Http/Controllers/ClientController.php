<?php

namespace App\Http\Controllers;

use App\Models\TelegramClient;
use Illuminate\Http\Request;
use InvalidArgumentException;

class ClientController extends Controller
{
    public function index()
    {
        return view('admin.clients', [
            'rows' => TelegramClient::query()->orderBy('created_at')->get(),
        ]);
    }

    public function update(Request $request)
    {
        $action = $request->input('action');
        $chatId = trim((string) $request->input('chat_id', ''));
        $name = trim((string) $request->input('name', ''));
        try {
            if ($action === 'add') {
                TelegramClient::addClient($chatId, $name);

                return redirect()->route('clients')->with('ok', "Клиент {$chatId} добавлен");
            }
            if ($action === 'remove') {
                TelegramClient::query()->where('chat_id', $chatId)->delete();

                return redirect()->route('clients')->with('ok', 'Клиент удалён');
            }
        } catch (InvalidArgumentException $e) {
            return redirect()->route('clients')->with('error', $e->getMessage());
        }

        return redirect()->route('clients');
    }
}
