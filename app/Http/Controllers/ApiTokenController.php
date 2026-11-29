<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * «API tokens» page (S4-06 FR-1): create, list and revoke personal access tokens.
 * Sanctum stores only a SHA-256 hash; the plain token is shown once, right after creation.
 */
class ApiTokenController extends Controller
{
    public const MAX_TOKENS = 5;

    /** What each choice on the form allows. Writing without reading would be of no use. */
    private const ACCESS = [
        'read' => ['read'],
        'write' => ['read', 'write'],
    ];

    public function index(Request $request): View
    {
        return view('users.api-tokens', [
            'tokens' => $request->user()->tokens()->latest()->latest('id')->get(),
            'plainToken' => $request->session()->get('api_token_plain'),
            'maxTokens' => self::MAX_TOKENS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:40'],
            'access' => ['required', Rule::in(array_keys(self::ACCESS))],
        ]);

        if ($request->user()->tokens()->count() >= self::MAX_TOKENS) {
            return back()->withInput()->withErrors([
                'name' => __('You can have at most :count API tokens. Revoke one first.', ['count' => self::MAX_TOKENS]),
            ]);
        }

        $token = $request->user()->createToken(trim($validated['name']), self::ACCESS[$validated['access']]);

        // Flashed for the next page only: never stored, never shown again (UI-1).
        return redirect()
            ->route('api-tokens.index')
            ->with('api_token_plain', $token->plainTextToken)
            ->with('status', __('Token created.'));
    }

    public function destroy(Request $request, int $token): RedirectResponse
    {
        // Looked up through the member, so another member's token gives a 404 (BR-1).
        $request->user()->tokens()->whereKey($token)->firstOrFail()->delete();

        return redirect()
            ->route('api-tokens.index')
            ->with('status', __('Token revoked. Apps using it stop working at once.'));
    }
}
