<?php

namespace App\Http\Controllers;

use App\HouseKg\Catalog;
use App\Models\District;
use Illuminate\Http\Request;
use InvalidArgumentException;

class DistrictController extends Controller
{
    public function index(Request $request)
    {
        $q = (string) $request->query('q', '');
        $enabled = District::query()->orderBy('parent_name')->orderBy('name')->get();
        $enabledIds = $enabled->pluck('child_id')->all();

        return view('admin.districts', [
            'enabled' => $enabled,
            'enabledIds' => $enabledIds,
            'catalog' => $q !== '' ? Catalog::search($q) : null,
            'groups' => $q === '' ? Catalog::grouped() : null,
            'q' => $q,
        ]);
    }

    public function update(Request $request)
    {
        $action = $request->input('action');
        $childId = trim((string) $request->input('child_id', ''));
        try {
            if ($action === 'add' && $childId !== '') {
                $added = District::addFromCatalog($childId);
                $flash = 'Добавлен район '.$added->name;
            } elseif ($action === 'remove' && $childId !== '') {
                District::query()->where('child_id', $childId)->delete();
                $flash = 'Район убран из мониторинга';
            } else {
                $flash = null;
            }
        } catch (InvalidArgumentException $e) {
            return redirect()->route('districts', ['q' => $request->input('q')])->with('error', $e->getMessage());
        }

        $redirect = redirect()->route('districts', array_filter(['q' => $request->input('q')]));

        return $flash ? $redirect->with('ok', $flash) : $redirect;
    }
}
