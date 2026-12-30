<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\InteractsWithTokenLookup;
use App\Http\Controllers\Controller;
use App\Models\Voter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use App\Services\TokenCardPdfService;
use App\Services\TokenExportService;
use App\Services\TokenImportService;
use App\Services\TokenManagementService;
use App\Services\TokenVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TokenController extends Controller
{
    use InteractsWithTokenLookup;

    /** @var list<string> */
    private const SORTABLE_COLUMNS = [
        'id',
        'ref_number',
        'activation_code',
        'activated',
        'has_voted',
        'voted_at',
    ];

    public function index(Request $request): View
    {
        [$sort, $direction] = $this->resolveSort($request);

        return view('admin.tokens.index', [
            'tokens' => $this->buildTokenQuery($sort, $direction)->get(),
            'sort' => $sort,
            'direction' => $direction,
            'verifyAllEligibleCount' => Voter::query()
                ->where('has_voted', false)
                ->where('activated', false)
                ->whereNotNull('activation_code')
                ->where('activation_code', '!=', '')
                ->count(),
            'unverifyAllEligibleCount' => Voter::query()
                ->where('has_voted', false)
                ->where('activated', true)
                ->count(),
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
                    'activation_code' => $token->activation_code,
                    'activated' => $token->activated,
                    'has_voted' => $token->has_voted,
                    'can_reactivate' => ! $token->has_voted,
                    'reactivate_url' => route('admin.tokens.reactivate', $token),
                    'destroy_url' => route('admin.tokens.destroy', $token),
                ];
            })->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token_number' => [
                'required',
                'string',
                'max:100',
                Rule::unique('voters', 'ref_number'),
            ],
        ]);

        Voter::create([
            'ref_number' => $data['token_number'],
            'name' => '',
        ]);

        return redirect()
            ->route('admin.tokens.index')
            ->with('status', 'Token added.');
    }

    public function import(Request $request, TokenManagementService $tokenManagement, TokenImportService $tokenImport): RedirectResponse
    {
        $hasFile = $request->hasFile('import_file');
        $hasText = trim($request->string('token_list')->toString()) !== '';

        if ($hasFile && $hasText) {
            return back()
                ->withErrors(['import_file' => 'Use either an Excel file or pasted token numbers, not both.'])
                ->withInput();
        }

        if (! $hasFile && ! $hasText) {
            return back()
                ->withErrors(['import_file' => 'Upload an Excel file or paste token numbers to import.'])
                ->withInput();
        }

        if ($hasFile) {
            $data = $request->validate([
                'import_file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
            ]);

            try {
                $result = $tokenImport->importFromUploadedFile($data['import_file']);
            } catch (InvalidArgumentException $exception) {
                return back()
                    ->withErrors(['import_file' => $exception->getMessage()])
                    ->withInput();
            }
        } else {
            $data = $request->validate([
                'token_list' => ['required', 'string', 'max:50000'],
            ]);

            try {
                $result = $tokenManagement->import($data['token_list']);
            } catch (InvalidArgumentException $exception) {
                return back()
                    ->withErrors(['token_list' => $exception->getMessage()])
                    ->withInput();
            }
        }

        $message = $result['imported'].' token(s) imported.';

        if (($result['verified'] ?? 0) > 0) {
            $message .= ' '.$result['verified'].' with PIN(s) marked verified and ready to vote.';
        }

        if ($result['skipped'] > 0) {
            $message .= ' '.$result['skipped'].' duplicate(s) skipped.';
        }

        return redirect()
            ->route('admin.tokens.index')
            ->with('status', $message);
    }

    public function generate(Request $request, TokenManagementService $tokenManagement): RedirectResponse
    {
        $data = $request->validate([
            'token_count' => ['required', 'integer', 'min:1', 'max:1000'],
            'token_type' => ['required', 'in:numeric,alphanumeric'],
        ]);

        try {
            $result = $tokenManagement->generate(
                $data['token_count'],
                $data['token_type'],
            );
        } catch (InvalidArgumentException $exception) {
            return back()
                ->withErrors(['token_count' => $exception->getMessage()])
                ->withInput();
        }

        return redirect()
            ->route('admin.tokens.index')
            ->with('status', $result['generated'].' token(s) generated and added.');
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
                    ->route('admin.tokens.lookup', ['token_number' => $data['token_number']])
                    ->withErrors(['token_number' => $exception->getMessage()]);
            }

            return back()
                ->withErrors(['token_number' => $exception->getMessage()])
                ->withInput();
        }

        return $this->redirectAfterVerify(
            $request,
            $data['token_number'],
            'Token verified and ready for voting. PIN: '.$result['pin'],
        );
    }

    protected function tokenLookupVerifyRoute(): string
    {
        return 'admin.tokens.verify';
    }

    protected function tokenLookupRoute(): string
    {
        return 'admin.tokens.lookup';
    }

    protected function tokenLookupLayout(): string
    {
        return 'layouts.admin';
    }

    public function reactivate(Voter $voter, TokenVerificationService $tokenVerification): RedirectResponse
    {
        try {
            $result = $tokenVerification->regeneratePin($voter);
        } catch (InvalidArgumentException $exception) {
            return redirect()
                ->route('admin.tokens.index')
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.tokens.index')
            ->with('status', 'New PIN generated: '.$result['pin']);
    }

    public function export(Request $request, TokenExportService $tokenExport): StreamedResponse
    {
        return $tokenExport->download($this->resolveExportTokens($request));
    }

    public function exportCards(Request $request, TokenCardPdfService $tokenCardPdf): StreamedResponse|RedirectResponse
    {
        try {
            return $tokenCardPdf->download($this->resolveExportTokens($request));
        } catch (InvalidArgumentException $exception) {
            return redirect()
                ->route('admin.tokens.index')
                ->with('error', $exception->getMessage());
        }
    }

    public function bulkDestroy(Request $request, TokenManagementService $tokenManagement): RedirectResponse
    {
        $data = $request->validate([
            'token_ids' => ['required', 'array', 'min:1'],
            'token_ids.*' => ['integer', 'exists:voters,id'],
        ]);

        try {
            $deleted = $tokenManagement->bulkDelete($data['token_ids']);
        } catch (InvalidArgumentException $exception) {
            return redirect()
                ->route('admin.tokens.index')
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.tokens.index')
            ->with('status', $deleted.' token(s) deleted.');
    }

    public function bulkVerify(Request $request, TokenVerificationService $tokenVerification): RedirectResponse
    {
        $data = $request->validate([
            'token_ids' => ['required', 'array', 'min:1'],
            'token_ids.*' => ['integer', 'exists:voters,id'],
        ]);

        try {
            $result = $tokenVerification->bulkVerify($data['token_ids']);
        } catch (InvalidArgumentException $exception) {
            return redirect()
                ->route('admin.tokens.index')
                ->with('error', $exception->getMessage());
        }

        $message = $result['verified'].' token(s) verified.';

        if ($result['skipped_summary'] !== '') {
            $message .= ' Skipped: '.$result['skipped_summary'].'.';
        }

        return redirect()
            ->route('admin.tokens.index')
            ->with('status', $message);
    }

    public function verifyAll(TokenVerificationService $tokenVerification): RedirectResponse
    {
        try {
            $result = $tokenVerification->verifyAll();
        } catch (InvalidArgumentException $exception) {
            return redirect()
                ->route('admin.tokens.index')
                ->with('error', $exception->getMessage());
        }

        $message = $result['verified'].' token(s) verified.';

        if ($result['skipped_summary'] !== '') {
            $message .= ' Skipped: '.$result['skipped_summary'].'.';
        }

        return redirect()
            ->route('admin.tokens.index')
            ->with('status', $message);
    }

    public function bulkUnverify(Request $request, TokenVerificationService $tokenVerification): RedirectResponse
    {
        $data = $request->validate([
            'token_ids' => ['required', 'array', 'min:1'],
            'token_ids.*' => ['integer', 'exists:voters,id'],
        ]);

        try {
            $result = $tokenVerification->bulkUnverify($data['token_ids']);
        } catch (InvalidArgumentException $exception) {
            return redirect()
                ->route('admin.tokens.index')
                ->with('error', $exception->getMessage());
        }

        $message = $result['unverified'].' token(s) unverified.';

        if ($result['skipped_summary'] !== '') {
            $message .= ' Skipped: '.$result['skipped_summary'].'.';
        }

        return redirect()
            ->route('admin.tokens.index')
            ->with('status', $message);
    }

    public function unverifyAll(TokenVerificationService $tokenVerification): RedirectResponse
    {
        try {
            $result = $tokenVerification->unverifyAll();
        } catch (InvalidArgumentException $exception) {
            return redirect()
                ->route('admin.tokens.index')
                ->with('error', $exception->getMessage());
        }

        $message = $result['unverified'].' token(s) unverified.';

        if ($result['skipped_summary'] !== '') {
            $message .= ' Skipped: '.$result['skipped_summary'].'.';
        }

        return redirect()
            ->route('admin.tokens.index')
            ->with('status', $message);
    }

    public function destroy(Voter $voter): RedirectResponse
    {
        $voter->delete();

        return redirect()
            ->route('admin.tokens.index')
            ->with('status', 'Token deleted.');
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function resolveSort(Request $request): array
    {
        $sort = $request->input('sort', 'id');
        $direction = $request->input('direction', 'desc') === 'asc' ? 'asc' : 'desc';

        if (! in_array($sort, self::SORTABLE_COLUMNS, true)) {
            $sort = 'id';
        }

        return [$sort, $direction];
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function resolveExportFilters(Request $request): array
    {
        [$sort, $direction] = $this->resolveSort($request);
        $search = trim($request->string('search')->toString());

        return [$search, $sort, $direction];
    }

    /**
     * @return Collection<int, Voter>
     */
    private function resolveExportTokens(Request $request): Collection
    {
        $data = $request->validate([
            'token_ids' => ['nullable', 'array'],
            'token_ids.*' => ['integer', 'exists:voters,id'],
            'search' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', 'string'],
            'direction' => ['nullable', 'in:asc,desc'],
        ]);

        if (! empty($data['token_ids'])) {
            return Voter::query()
                ->whereIn('id', $data['token_ids'])
                ->orderBy('id')
                ->get();
        }

        [$search, $sort, $direction] = $this->resolveExportFilters($request);

        return $this->buildTokenQuery($sort, $direction, $search)->get();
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
