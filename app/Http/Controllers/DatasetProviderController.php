<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\DatasetProvider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DatasetProviderController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $providers = DatasetProvider::with('creator')
            ->forAdmin(auth()->id())
            ->ordered()
            ->paginate(20);

        return view('pages.providers.index', [
            'title' => 'Dataset Providers',
            'providers' => $providers,
        ]);
    }

    public function create(): View
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        return view('pages.providers.create', [
            'title' => 'Add Provider',
            'types' => DatasetProvider::availableTypes(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', 'string', Rule::in(array_keys(DatasetProvider::availableTypes()))],
            'slug' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9\-]+$/'],
            'is_enabled' => ['boolean'],
        ]);

        // Admin only enables the connection type — credentials are entered on mobile.
        $provider = DatasetProvider::create([
            ...$data,
            'config' => null,
            'created_by' => auth()->id(),
            'is_enabled' => $request->boolean('is_enabled', true),
        ]);

        AuditLog::record('provider_created', $provider, [
            'type' => $provider->type,
            'slug' => $provider->slug,
        ]);

        return redirect()->route('providers.index')
            ->with('success', "Provider \"{$provider->name}\" created successfully.");
    }

    public function edit(DatasetProvider $provider): View
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
        abort_unless($provider->created_by === auth()->id(), 403);

        return view('pages.providers.edit', [
            'title' => 'Edit Provider',
            'provider' => $provider,
            'types' => DatasetProvider::availableTypes(),
        ]);
    }

    public function update(Request $request, DatasetProvider $provider): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
        abort_unless($provider->created_by === auth()->id(), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9\-]+$/'],
            'is_enabled' => ['boolean'],
        ]);

        $provider->update([
            'name' => $data['name'],
            'slug' => $data['slug'] ?? $provider->slug,
            'is_enabled' => $request->boolean('is_enabled', $provider->is_enabled),
        ]);

        AuditLog::record('provider_updated', $provider, ['type' => $provider->type]);

        return redirect()->route('providers.index')
            ->with('success', "Provider \"{$provider->name}\" updated.");
    }

    public function destroy(DatasetProvider $provider): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
        abort_unless($provider->created_by === auth()->id(), 403);

        $name = $provider->name;
        $provider->delete();

        AuditLog::record('provider_deleted', $provider);

        return redirect()->route('providers.index')
            ->with('success', "Provider \"{$name}\" deleted.");
    }

    public function toggleEnabled(Request $request, DatasetProvider $provider): JsonResponse
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
        abort_unless($provider->created_by === auth()->id(), 403);

        $provider->update(['is_enabled' => ! $provider->is_enabled]);

        AuditLog::record(
            $provider->is_enabled ? 'provider_enabled' : 'provider_disabled',
            $provider,
        );

        return response()->json([
            'success' => true,
            'is_enabled' => $provider->is_enabled,
            'message' => "\"{$provider->name}\" ".($provider->is_enabled ? 'enabled' : 'disabled').'.',
        ]);
    }
}
