<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PetController extends Controller
{
    private function payload(Pet $pet): array
    {
        return [
            'id' => $pet->id,
            'name' => $pet->name,
            'species' => $pet->type, 
            'breed' => $pet->breed,
            'age' => $pet->age,
            'weight' => $pet->weight,
            'health' => $pet->health,
            'behavior' => $pet->behavior,
            'photo_url' => $pet->photo ? '/storage/' . $pet->photo : null,
        ];
    }

    public function index(Request $request)
    {
        $pets = $request->user()
            ->pets()
            ->latest()
            ->get()
            ->map(fn (Pet $pet) => $this->payload($pet));

        return response()->json(['data' => $pets]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:40'],
            'species' => ['required', 'in:Dog,Cat,Bird,Rabbit,Other'],
            'breed' => ['required', 'string', 'max:50'],
            'age' => ['required', 'string', 'max:30'],
            'weight' => ['required', 'numeric', 'min:0.1', 'max:200'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'health' => ['required', 'string', 'max:1000'],
            'behavior' => ['required', 'string', 'max:1000'],
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('pets', 'public');
        }

        $pet = $request->user()->pets()->create([
            'name' => $data['name'],
            'type' => $data['species'],
            'breed' => $data['breed'],
            'age' => $data['age'],
            'weight' => $data['weight'],
            'photo' => $photoPath,
            'health' => $data['health'],
            'behavior' => $data['behavior'],
        ]);

        return response()->json([
            'data' => $this->payload($pet),
            'message' => 'Pet added successfully.',
        ], 201);
    }

    public function show(Request $request, Pet $pet)
    {
        abort_unless($pet->user_id === $request->user()->id, 404);

        return response()->json([
            'data' => $this->payload($pet),
        ]);
    }

    public function update(Request $request, Pet $pet)
    {
        abort_unless($pet->user_id === $request->user()->id, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:40'],
            'species' => ['required', 'in:Dog,Cat,Bird,Rabbit,Other'],
            'breed' => ['required', 'string', 'max:50'],
            'age' => ['required', 'string', 'max:30'],
            'weight' => ['required', 'numeric', 'min:0.1', 'max:200'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'health' => ['required', 'string', 'max:1000'],
            'behavior' => ['required', 'string', 'max:1000'],
        ]);

        $oldPhoto = $pet->photo;
        $newPhoto = $request->file('photo')?->store('pets', 'public');

        try {
            $pet->fill([
                'name' => $data['name'],
                'type' => $data['species'],
                'breed' => $data['breed'],
                'age' => $data['age'],
                'weight' => $data['weight'],
                'health' => $data['health'],
                'behavior' => $data['behavior'],
            ]);
            if ($newPhoto) {
                $pet->photo = $newPhoto;
            }
            $pet->save();
        } catch (\Throwable $error) {
            if ($newPhoto) {
                Storage::disk('public')->delete($newPhoto);
            }
            throw $error;
        }

        if ($newPhoto && $oldPhoto) {
            Storage::disk('public')->delete($oldPhoto);
        }

        return response()->json([
            'data' => $this->payload($pet),
            'message' => 'Pet updated successfully.',
        ]);
    }

    public function destroy(Request $request, Pet $pet)
    {
        abort_unless($pet->user_id === $request->user()->id, 404);

        if ($pet->photo) {
            Storage::disk('public')->delete($pet->photo);
        }

        $pet->delete();

        return response()->json([
            'message' => 'Pet removed successfully.',
        ]);
    }
}
