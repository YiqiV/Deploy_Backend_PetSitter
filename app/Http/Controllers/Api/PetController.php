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
            'species' => $pet->species,
            'breed' => $pet->breed,
            'age' => $pet->age,
            'weight' => $pet->weight,
            'health' => $pet->notes,
            'behavior' => $pet->personality,
            'photo_url' => $pet->photo_url
                ? asset('storage/' . $pet->photo_url)
                : null,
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
            'health_notes' => ['required', 'string', 'max:1000'],
            'care_routine_notes' => ['required', 'string', 'max:1000'],
        ]);

        $photoPath = null;

        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('pets', 'public');
        }

        $pet = $request->user()->pets()->create([
            'name' => $data['name'],
            'species' => $data['species'],
            'breed' => $data['breed'],
            'age' => $data['age'],
            'weight' => $data['weight'],
            'photo_url' => $photoPath,
            'health_notes' => $data['health_notes'],
            'care_routine_notes' => $data['care_routine_notes'],
        ]);

        return response()->json([
            'data' => $this->payload($pet),
            'message' => 'Pet added successfully.',
        ], 201);
    }

    public function show(Request $request, Pet $pet)
    {
        abort_unless($pet->owner_id === $request->user()->id, 404);

        return response()->json([
            'data' => $this->payload($pet),
        ]);
    }

    public function destroy(Request $request, Pet $pet)
    {
        abort_unless($pet->owner_id === $request->user()->id, 404);

        if ($pet->photo_url) {
            Storage::disk('public')->delete($pet->photo_url);
        }

        $pet->delete();

        return response()->json([
            'message' => 'Pet removed successfully.',
        ]);
    }
}