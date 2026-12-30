<?php

namespace App\Http\Controllers\Ec;

use App\Http\Controllers\Concerns\InteractsWithTokenLookup;
use App\Http\Controllers\Controller;
use App\Models\Voter;
use App\Services\TokenVerificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class TokenController extends Controller
{
    use InteractsWithTokenLookup;

    public function index(Request $request): View
    {
        [$sort, $direction] = $this->resolveSort($request);

        return view('ec.tokens.index', [
            'tokens' => $this->buildTokenQuery($sort, $direction)->get(),
            'sort' => $sort,
            'direction' => $direction,
        ]);
    }

    public function feed(Request $request): JsonResponse
    {
        [$sort, $direction] = $this->resolveSort($request);

        $tokens = $this->buildTokenQuery($sort, $direction)->get();

        return response()->json([
            'tokens' => $tokens->map(function (Voter $token) {
                return [
                    'id' => $token->id,
                    'ref_number' => $token->ref_number,
                    'pin' => $token->activation_code,
                    'activated' => $token->activated,
                    'has_voted' => $token->has_voted,
                ];
            })->values(),
        ]);
    }

    public function verify(Request $request, TokenVerificationService $tokenVerification): RedirectResponse
    {
        $data = $request->validate([
            'token_number' => ['required', 'string'],
        ]);

        try {
            $result = $tokenVerification->verify($data['token_number']);
        } catch (InvalidArgumentException $exception) {
            if ($request->input('return_to') === 'lookup') {
                return redirect()
                    ->route('ec.tokens.lookup', ['token_number' => $data['token_number']])
                    ->withErrors(['token_number' => $exception->getMessage()]);
            }

            return back()
                ->withErrors(['token_number' => $exception->getMessage()])
                ->withInput();
        }

        return $this->redirectAfterVerify(
            $request,
            $data['token_number'],
            'Token '.$result['voter']->ref_number.' verified and ready for voting.',
        );
    }

    protected function tokenLookupVerifyRoute(): string
    {
        return 'ec.tokens.verify';
    }

    protected function tokenLookupRoute(): string
    {
        return 'ec.tokens.lookup';
    }

    protected function tokenLookupLayout(): string
    {
        return 'layouts.ec';
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function resolveSort(Request $request): array
    {
        $sort = $request->input('sort', 'id');
        $direction = $request->input('direction', 'desc') === 'asc' ? 'asc' : 'desc';
        $allowed = ['id', 'ref_number', 'activation_code', 'activated', 'has_voted'];

        if (! in_array($sort, $allowed, true)) {
            $sort = 'id';
        }

        return [$sort, $direction];
    }

    private function buildTokenQuery(string $sort, string $direction, string $search = ''): Builder
    {
        $query = Voter::query();

        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search) {
                $builder->where('ref_number', 'like', '%'.$search.'%')
                    ->orWhere('activation_code', 'like', '%'.$search.'%');
            });
        }

        return $query->orderBy($sort, $direction);
    }
}
