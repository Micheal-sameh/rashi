<?php

namespace App\Http\Controllers;

use App\DTOs\CompetitionCreateDTO;
use App\Enums\CompetitionStatus;
use App\Exceptions\BusinessRuleException;
use App\Exports\CompetitionExport;
use App\Exports\QuizExampleExport;
use App\Http\Requests\CreateCompetitionRequest;
use App\Http\Requests\UploadQuizzesRequest;
use App\Models\Service;
use App\Repositories\GroupRepository;
use App\Services\CompetitionExportService;
use App\Services\CompetitionService;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class CompetitionController extends Controller
{
    public function __construct(
        protected CompetitionService $competitionService,
        protected CompetitionExportService $competitionExportService,
        protected GroupRepository $groupRepository,
    ) {
        //
    }

    public function index()
    {
        $competitions = $this->competitionService->index();
        $competitionCounts = $this->competitionService->getCompetitionCounts();

        return view('competitions.index', compact('competitions', 'competitionCounts'));
    }

    public function create()
    {
        $groups = $this->groupRepository->dropdown();

        $services = Service::orderBy('name')->get();

        return view('competitions.create', compact('groups', 'services'));
    }

    public function store(CreateCompetitionRequest $request)
    {
        $input = new CompetitionCreateDTO(...$request->only('name', 'start_at', 'end_at'),
            groups: $request->input('groups', []),
            services: $request->input('services', []),
        );

        $this->competitionService->store($input, $request->image);

        return redirect()->route('competitions.index')->with('success', __('messages.flash_competition_created'));
    }

    public function edit($id)
    {
        $competition = $this->competitionService->show($id)->load('groups', 'services', 'media');
        $groups = $this->groupRepository->dropdown();

        $services = Service::orderBy('name')->get();

        return view('competitions.edit', compact('competition', 'groups', 'services'));
    }

    public function update($id, CreateCompetitionRequest $request)
    {
        $input = new CompetitionCreateDTO(...$request->only('name', 'start_at', 'end_at'),
            groups: $request->input('groups', []),
            services: $request->input('services', []),
        );

        $this->competitionService->update($id, $input, $request->image);

        return redirect()->route('competitions.index')->with('success', __('messages.flash_competition_updated'));
    }

    public function cancel($id)
    {
        $this->competitionService->cancel($id);

        return redirect()->route('competitions.index')->with('success', __('messages.flash_competition_cancelled'));
    }

    public function changeStatus($id)
    {
        $data = $this->competitionService->changeStatus($id);

        return response()->json([
            'competition' => $data['status'],
            'status_class' => $data['statusClass'],
        ]);
    }

    public function setActive($id)
    {
        $this->competitionService->setStatus($id, CompetitionStatus::ACTIVE);

        return redirect()->route('competitions.index')->with('success', __('messages.flash_competition_activated'));
    }

    public function userAnswers($id)
    {
        $userIds = request('user_ids', []);
        $groupId = request('group_id');

        $viewData = $this->competitionService->getUserAnswersViewData($id, $userIds, $groupId, request()->integer('service_id') ?: null);

        return view('competitions.user-answers', $viewData);
    }

    public function quizzesFlowchart($id)
    {
        $competition = $this->competitionService->show($id)
            ->load(['quizzes' => fn ($query) => $query->orderBy('date', 'asc')]);

        $quizTimeline = $this->competitionService->getQuizTimeline($competition);

        return view('competitions.quizzes-flowchart', compact('competition', 'quizTimeline'));
    }

    public function exportLeaderboard($id)
    {
        $pdf = $this->competitionExportService->exportLeaderboardPdf($id, request('user_ids', []), request('group_id'), request()->integer('service_id') ?: null, email: request()->isMethod('post'));

        return response($pdf['content'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$pdf['filename'].'"',
        ]);
    }

    public function uploadQuizzes(UploadQuizzesRequest $request, $id)
    {
        try {
            $this->competitionExportService->importQuizzes($id, $request->file('file'));

            return $this->uploadResult(true, __('messages.flash_quizzes_uploaded'), 200);
        } catch (BusinessRuleException $e) {
            return $this->uploadResult(false, $e->getMessage(), 422);
        } catch (\Throwable $e) {
            report($e);

            return $this->uploadResult(false, __('messages.error_uploading_quizzes'), 500);
        }
    }

    private function uploadResult(bool $ok, string $message, int $status)
    {
        if (request()->expectsJson()) {
            return response()->json(['message' => $message], $status);
        }

        return redirect()->route('competitions.index')->with($ok ? 'success' : 'error', $message);
    }

    public function downloadExampleExcel()
    {
        return Excel::download(new QuizExampleExport, 'quiz_example.xlsx');
    }

    public function exportCompetition($id)
    {
        $competition = $this->competitionService->show($id);

        return Excel::download(
            new CompetitionExport($competition),
            'competition_'.(Str::slug($competition->name) ?: 'export').'-'.$competition->id.'_'.date('Y-m-d_H-i-s').'.xlsx'
        );
    }
}
