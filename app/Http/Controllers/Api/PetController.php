<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PetController extends Controller
{
    private function format(Pet $pet): array
    {
        return [
            'id'            => $pet->id,
            'name'          => $pet->name,
            'type'          => $pet->species,
            'breed'         => $pet->breed,
            'age'           => $pet->age,
            'photo_url'     => $pet->photo_url ? asset('storage/' . $pet->photo_url) : null,
            'weight'        => $pet->weight,
            'personality'   => $pet->personality,
            'special_needs' => $pet->special_needs,
            'notes'         => $pet->notes,
            'feeding'       => $pet->feeding,
            'medication'    => $pet->medication,
            'allergies'     => $pet->allergies,
        ];
    }

    private function ownPet(Request $request, $id): Pet
    {
        return $request->user()->pets()->findOrFail($id);
    }

    public function index(Request $request)
    {
        $pets = $request->user()->pets()->latest()->get()
            ->map(fn ($pet) => $this->format($pet));

        return response()->json(['data' => $pets]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'  => 'required|string|max:40',
            'type'  => 'required|string|max:30',
            'breed' => 'nullable|string|max:50',
            'age'   => 'nullable|string|max:30',
            'photo' => 'nullable|image|max:2048',
        ]);

        $pet = $request->user()->pets()->create([
            'name'      => $data['name'],
            'species'   => $data['type'],
            'breed'     => $data['breed'] ?? null,
            'age'       => $data['age'] ?? null,
            'photo_url' => $request->hasFile('photo')
                ? $request->file('photo')->store('pets', 'public')
                : null,
        ]);

        return response()->json(['data' => $this->format($pet)], 201);
    }

    public function show(Request $request, $id)
    {
        return response()->json(['data' => $this->format($this->ownPet($request, $id))]);
    }

    public function update(Request $request, $id)
    {
        $pet = $this->ownPet($request, $id);

        $data = $request->validate([
            'name'          => 'sometimes|required|string|max:40',
            'type'          => 'sometimes|required|string|max:30',
            'breed'         => 'nullable|string|max:50',
            'age'           => 'nullable|string|max:30',
            'weight'        => 'nullable|string|max:20',
            'personality'   => 'nullable|string|max:80',
            'special_needs' => 'nullable|string|max:80',
            'notes'         => 'nullable|string|max:300',
            'feeding'       => 'nullable|string|max:120',
            'medication'    => 'nullable|string|max:120',
            'allergies'     => 'nullable|string|max:120',
            'photo'         => 'nullable|image|max:2048',
        ]);

        if (isset($data['type'])) {
            $data['species'] = $data['type'];
            unset($data['type']);
        }

        if ($request->hasFile('photo')) {
            if ($pet->photo_url) {
                Storage::disk('public')->delete($pet->photo_url);
            }
            $data['photo_url'] = $request->file('photo')->store('pets', 'public');
        }
        unset($data['photo']);

        $pet->update($data);

        return response()->json(['data' => $this->format($pet->fresh())]);
    }

    public function destroy(Request $request, $id)
    {
        $pet = $this->ownPet($request, $id);

        if ($pet->photo_url) {
            Storage::disk('public')->delete($pet->photo_url);
        }
        $pet->delete();

        return response()->json(['message' => 'Pet deleted']);
    }
}