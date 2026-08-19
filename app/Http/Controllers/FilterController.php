<?php

namespace App\Http\Controllers;

use App\HouseKg\Runtime;
use App\Support\SearchSettings;
use Illuminate\Http\Request;
use InvalidArgumentException;

class FilterController extends Controller
{
    public function edit(Runtime $runtime)
    {
        $settings = SearchSettings::current();

        return view('admin.filter', [
            'settings' => $settings,
            'roomOptions' => SearchSettings::ROOM_OPTIONS,
            'selectedRooms' => $settings['rooms'],
            'previewUrl' => $runtime->previewUrl(),
            'searchLabel' => SearchSettings::format($settings),
        ]);
    }

    public function update(Request $request)
    {
        try {
            SearchSettings::save(
                $request->input('price_from'),
                $request->input('price_to'),
                $request->input('rooms', []),
                $request->input('square_from'),
                $request->input('square_to'),
            );

            return redirect()->route('filter')->with('ok', 'Фильтр сохранён. Следующий прогон пойдёт с новыми параметрами.');
        } catch (InvalidArgumentException $e) {
            return redirect()->route('filter')->with('error', $e->getMessage());
        }
    }
}
