<?php

namespace App\Http\Controllers;

use App\HouseKg\Catalog;
use App\Models\District;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use InvalidArgumentException;

class DistrictController extends Controller
{
    public function index(Request $request): View
    {
        $q = (string) $request->query('q', '');
        $state = $this->enabledState();

        return view('admin.districts', [
            'enabled' => $state['enabled'],
            'enabledIds' => $state['enabled_ids'],
            'groups' => Catalog::grouped(),
            'total' => count(Catalog::all()),
            'q' => $q,
            'mapData' => [
                'catalog' => Catalog::all(),
                'cells' => Catalog::cells(),
                'enabled_ids' => $state['enabled_ids'],
                'toggle_url' => route('districts'),
                'q' => $q,
            ],
        ]);
    }

    public function update(Request $request): JsonResponse|RedirectResponse
    {
        $wantsJson = $request->expectsJson() || $request->ajax();
        try {
            $flash = $this->apply($request);
        } catch (InvalidArgumentException $e) {
            if ($wantsJson) {
                return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
            }

            return redirect()->route('districts', array_filter(['q' => $request->input('q')]))
                ->with('error', $e->getMessage());
        }

        if ($wantsJson) {
            return response()->json([
                'ok' => true,
                'flash' => $flash,
                ...$this->enabledStateForJson(),
            ]);
        }

        $redirect = redirect()->route('districts', array_filter(['q' => $request->input('q')]));

        return $flash ? $redirect->with('ok', $flash) : $redirect;
    }

    private function apply(Request $request): ?string
    {
        $action = (string) $request->input('action');
        $childId = trim((string) $request->input('child_id', ''));
        $parentId = trim((string) $request->input('parent_id', ''));
        $childIds = $this->childIdList($request);

        if ($action === 'add' && $childId !== '') {
            $added = District::addFromCatalog($childId);

            return 'Добавлен район '.$added->name;
        }
        if ($action === 'remove' && $childId !== '') {
            District::query()->where('child_id', $childId)->delete();

            return 'Район убран из мониторинга';
        }
        if ($action === 'toggle' && $childId !== '') {
            if (District::query()->where('child_id', $childId)->exists()) {
                District::query()->where('child_id', $childId)->delete();

                return 'Район убран из мониторинга';
            }
            $added = District::addFromCatalog($childId);

            return 'Добавлен район '.$added->name;
        }
        if ($action === 'add_parent') {
            $ids = Catalog::idsByParent($parentId);
            if ($ids === []) {
                throw new InvalidArgumentException('неизвестный район');
            }
            foreach ($ids as $id) {
                District::addFromCatalog($id);
            }

            return 'Включён '.Catalog::parentName($parentId).' — '.count($ids).' микрорайонов';
        }
        if ($action === 'remove_parent') {
            $ids = Catalog::idsByParent($parentId);
            if ($ids === []) {
                throw new InvalidArgumentException('неизвестный район');
            }
            District::query()->whereIn('child_id', $ids)->delete();

            return 'Снят '.Catalog::parentName($parentId);
        }
        if ($action === 'add_many' && $childIds !== []) {
            $n = 0;
            foreach ($childIds as $id) {
                District::addFromCatalog($id);
                $n++;
            }

            return 'Добавлено районов: '.$n;
        }
        if ($action === 'remove_many' && $childIds !== []) {
            District::query()->whereIn('child_id', $childIds)->delete();

            return 'Убрано районов: '.count($childIds);
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function childIdList(Request $request): array
    {
        $raw = $request->input('child_ids', []);
        if (is_string($raw)) {
            $raw = preg_split('/[,\s]+/', $raw) ?: [];
        }
        if (! is_array($raw)) {
            return [];
        }

        $ids = [];
        foreach ($raw as $id) {
            $id = trim((string) $id);
            if ($id !== '' && Catalog::get($id)) {
                $ids[] = $id;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * @return array{enabled: Collection, enabled_ids: list<string>}
     */
    private function enabledState(): array
    {
        $enabled = District::query()->orderBy('parent_name')->orderBy('name')->get();

        return [
            'enabled' => $enabled,
            'enabled_ids' => $enabled->pluck('child_id')->map(fn ($id) => (string) $id)->all(),
        ];
    }

    /**
     * @return array{enabled: list<array{child_id: string, name: string, parent_name: string}>, enabled_ids: list<string>}
     */
    private function enabledStateForJson(): array
    {
        $state = $this->enabledState();

        return [
            'enabled' => $state['enabled']->map(fn (District $d) => [
                'child_id' => (string) $d->child_id,
                'name' => $d->name,
                'parent_name' => (string) $d->parent_name,
            ])->values()->all(),
            'enabled_ids' => $state['enabled_ids'],
        ];
    }
}
