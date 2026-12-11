<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PetController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Pet::query()->latest();

        if ($request->filled('species') && $request->species !== 'all') {
            $query->where('species', $request->species);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('q')) {
            $search = trim((string) $request->q);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('breed', 'like', "%{$search}%")
                    ->orWhere('temperament', 'like', "%{$search}%");
            });
        }

        $pets = $query->get();

        return response()->json($pets);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatePet($request, false);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('pets', 'public');
        }

        $pet = Pet::create($validated);

        return response()->json($pet, 201);
    }

    public function show(Pet $pet): JsonResponse
    {
        return response()->json($pet);
    }

    public function update(Request $request, Pet $pet): JsonResponse
    {
        $validated = $this->validatePet($request, true);

        if ($request->hasFile('image')) {
            $this->deleteStoredImage($pet->image);
            $validated['image'] = $request->file('image')->store('pets', 'public');
        } elseif ($request->has('image') && empty($request->input('image'))) {
            $this->deleteStoredImage($pet->image);
            $validated['image'] = null;
        }

        $pet->update($validated);

        return response()->json($pet->fresh());
    }

    public function destroy(Pet $pet): JsonResponse
    {
        $this->deleteStoredImage($pet->image);
        $pet->delete();

        return response()->json([
            'message' => 'Mascota eliminada correctamente.',
        ]);
    }

    private function deleteStoredImage(?string $path): void
    {
        if (! $path || $this->isExternalUrl($path)) {
            return;
        }

        $normalizedPath = ltrim(preg_replace('#^storage/#', '', $path), '/');
        Storage::disk('public')->delete($normalizedPath);
    }

    private function validatePet(Request $request, bool $isUpdate): array
    {
        $requiredOrSometimes = $isUpdate ? 'sometimes' : 'required';

        $rules = [
            'name' => [$requiredOrSometimes, 'string', 'max:255'],
            'species' => [$requiredOrSometimes, 'string', 'max:100'],
            'breed' => ['nullable', 'string', 'max:150'],
            'gender' => [$requiredOrSometimes, 'string', 'max:50'],
            'size' => [$requiredOrSometimes, 'string', 'max:50'],
            'age' => ['nullable', 'string', 'max:100'],
            'story' => ['nullable', 'string'],
            'temperament' => ['nullable', 'string', 'max:255'],
            'health_status' => ['nullable', 'string', 'max:255'],
            'vaccinated' => ['sometimes', 'boolean'],
            'sterilized' => ['sometimes', 'boolean'],
            'status' => ['sometimes', 'string', Rule::in(['available', 'adopted', 'care'])],
        ];

        if ($request->hasFile('image')) {
            $rules['image'] = ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];
        } else {
            $rules['image'] = ['nullable', 'string', 'max:500'];
        }

        return $request->validate($rules);
    }

    private function isExternalUrl(string $path): bool
    {
        return str_starts_with($path, 'http://') || str_starts_with($path, 'https://');
    }
}