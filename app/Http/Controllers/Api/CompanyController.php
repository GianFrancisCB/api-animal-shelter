<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CompanyController extends Controller
{
    public function show(): JsonResponse
    {
        $company = Company::query()->first();

        return response()->json($company);
    }

    public function update(Request $request): JsonResponse
    {
        $company = Company::query()->first();
        $isCreating = ! $company;

        $validated = $this->validateCompany($request, $isCreating);

        if ($request->hasFile('logo')) {
            if ($company?->logo) {
                $this->deleteStoredLogo($company->logo);
            }

            $validated['logo'] = $request->file('logo')->store('companies', 'public');
        } elseif ($request->has('logo') && empty($request->input('logo'))) {
            if ($company?->logo) {
                $this->deleteStoredLogo($company->logo);
            }

            $validated['logo'] = null;
        }

        if ($isCreating) {
            $company = Company::create($validated);

            return response()->json($company, 201);
        }

        $company->update($validated);

        return response()->json($company->fresh());
    }

    private function validateCompany(Request $request, bool $requireName): array
    {
        $rules = [
            'name' => [$requireName ? 'required' : 'sometimes', 'string', 'max:255'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'whatsapp' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'hours' => ['nullable', 'string', 'max:255'],
            'facebook_url' => ['nullable', 'url', 'max:255'],
            'instagram_url' => ['nullable', 'url', 'max:255'],
            'tiktok_url' => ['nullable', 'url', 'max:255'],
            'youtube_url' => ['nullable', 'url', 'max:255'],
        ];

        if ($request->hasFile('logo')) {
            $rules['logo'] = ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];
        } else {
            $rules['logo'] = ['nullable', 'string', 'max:500'];
        }

        return $request->validate($rules);
    }

    private function deleteStoredLogo(?string $path): void
    {
        if (! $path || $this->isExternalUrl($path)) {
            return;
        }

        $normalizedPath = ltrim(preg_replace('#^storage/#', '', $path), '/');
        Storage::disk('public')->delete($normalizedPath);
    }

    private function isExternalUrl(string $path): bool
    {
        return str_starts_with($path, 'http://') || str_starts_with($path, 'https://');
    }
}