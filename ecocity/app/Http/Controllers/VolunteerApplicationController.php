<?php

namespace App\Http\Controllers;

use App\Enums\VolunteerApplicationStatus;
use App\Http\Requests\ApplicationFilterRequest;
use App\Http\Requests\RejectApplicationRequest;
use App\Models\VolunteerApplication;
use App\Services\VolunteerReviewService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VolunteerApplicationController extends Controller
{
    use AuthorizesRequests;

    public function index(ApplicationFilterRequest $request): View
    {
        $this->authorize('viewAny', VolunteerApplication::class);

        $status = VolunteerApplicationStatus::from($request->validated('status') ?? 'pending');
        $term = trim((string) $request->validated('q'));
        $like = '%'.addcslashes($term, '%_\\').'%';

        $applications = VolunteerApplication::with('direction', 'reviewer')
            ->where('status', $status)
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like)))
            ->orderBy('created_at')->orderBy('id')
            ->paginate(15)->withQueryString();

        return view('applications.index', compact('applications', 'status'));
    }

    public function approve(Request $request, VolunteerApplication $application, VolunteerReviewService $service): RedirectResponse
    {
        $this->authorize('review', $application);
        $warnings = $service->approve($application, $request->user());

        return $this->done("Заявка №{$application->id} одобрена. Временный пароль отправлен на email.", $warnings);
    }

    public function reject(RejectApplicationRequest $request, VolunteerApplication $application, VolunteerReviewService $service): RedirectResponse
    {
        $this->authorize('review', $application);
        $warnings = $service->reject($application, $request->user(), $request->validated('reason'));

        return $this->done("Заявка №{$application->id} отклонена.", $warnings);
    }

    private function done(string $status, array $warnings): RedirectResponse
    {
        return redirect('/applications')->with('status', $status)->with('warning', implode(' ', $warnings) ?: null);
    }
}
