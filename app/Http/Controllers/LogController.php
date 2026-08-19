<?php

namespace App\Http\Controllers;

class LogController extends Controller
{
    public function index()
    {
        $path = (string) config('house.cron_log');
        $text = '';
        if (is_file($path)) {
            $lines = preg_split("/\r\n|\n|\r/", file_get_contents($path)) ?: [];
            $text = implode("\n", array_slice($lines, -120));
        }

        return view('admin.logs', [
            'text' => $text,
            'path' => $path,
        ]);
    }
}
