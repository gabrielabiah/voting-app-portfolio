<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Voter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

trait InteractsWithTokenLookup
{
    abstract protected function tokenLookupVerifyRoute(): string;

    abstract protected function tokenLookupRoute(): string;

    abstract protected function tokenLookupLayout(): string;

    public function lookup(Request $request): View
    {
        $tokenNumber = trim($request->string('token_number')->toString());
        $token = null;

        if ($request->isMethod('post')) {
            $request->validate([
                'token_number' => ['required', 'string', 'max:100'],
            ]);

            $token = Voter::query()->where('ref_number', $tokenNumber)->first();

            if (! $token) {
                return view('tokens.lookup', $this->tokenLookupViewData(null, $tokenNumber))
                    ->withErrors(['token_number' => 'Token not found.']);
            }
        } elseif ($tokenNumber !== '') {
            $token = Voter::query()->where('ref_number', $tokenNumber)->first();
        }

        return view('tokens.lookup', $this->tokenLookupViewData($token, $tokenNumber));
    }

    protected function redirectAfterVerify(Request $request, string $tokenNumber, string $message): RedirectResponse
    {
        if ($request->input('return_to') === 'lookup') {
            return redirect()
                ->route($this->tokenLookupRoute(), ['token_number' => $tokenNumber])
                ->with('status', $message);
        }

        return redirect()
            ->route(str_starts_with($this->tokenLookupRoute(), 'admin.') ? 'admin.tokens.index' : 'ec.tokens.index')
            ->with('status', $message);
    }

    /**
     * @return array<string, mixed>
     */
    private function tokenLookupViewData(?Voter $token, string $tokenNumber): array
    {
        return [
            'layout' => $this->tokenLookupLayout(),
            'token' => $token,
            'tokenNumber' => $tokenNumber,
            'lookupRoute' => $this->tokenLookupRoute(),
            'verifyRoute' => $this->tokenLookupVerifyRoute(),
            'canVerify' => $token !== null
                && ! $token->has_voted
                && ! $token->activated
                && filled($token->activation_code),
        ];
    }
}
