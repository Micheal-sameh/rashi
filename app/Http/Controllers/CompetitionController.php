<?php

namespace App\Http\Controllers;

use App\DTOs\CompetitionCreateDTO;
use App\Exports\CompetitionExport;
use App\Http\Requests\CreateCompetitionRequest;
use App\Imports\QuizImport;
use App\Jobs\ProcessCompetitionLeaderboardExport;
use App\Repositories\GroupRepository;
use App\Services\CompetitionService;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Mpdf\Mpdf;

class CompetitionController extends Controller
{
    public function __construct(
        protected CompetitionService $competitionService,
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

        return view('competitions.create', compact('groups'));
    }

    public function store(CreateCompetitionRequest $request)
    {
        $input = new CompetitionCreateDTO(...$request->only(
            'name', 'start_at', 'end_at', 'groups'
        ));

        $this->competitionService->store($input, $request->image);

        return redirect()->route('competitions.index')->with('success', 'Competition created successfully');

    }

    public function edit($id)
    {
        $competition = $this->competitionService->show($id)->load('groups', 'media');
        $groups = $this->groupRepository->dropdown();

        return view('competitions.edit', compact('competition', 'groups'));
    }

    public function update($id, CreateCompetitionRequest $request)
    {
        $input = new CompetitionCreateDTO(...$request->only(
            'name', 'start_at', 'end_at', 'groups'
        ));

        $this->competitionService->update($id, $input, $request->image);

        return redirect()->route('competitions.index')->with('success', 'Competition updated successfully');
    }

    public function cancel($id)
    {
        $this->competitionService->cancel($id);

        return redirect()->route('competitions.index')->with('success', 'Competition cancelled successfully');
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
        $this->competitionService->setStatus($id, \App\Enums\CompetitionStatus::ACTIVE);

        return redirect()->route('competitions.index')->with('success', 'Competition set to active successfully');
    }

    public function userAnswers($id)
    {
        $userIds = request('user_ids', []);
        $groupId = request('group_id');

        $viewData = $this->competitionService->getUserAnswersViewData($id, $userIds, $groupId);

        return view('competitions.user-answers', $viewData);
    }

    public function quizzesFlowchart($id)
    {
        $competition = $this->competitionService->show($id)
            ->load(['quizzes' => fn ($query) => $query->orderBy('date', 'asc')]);

        $today = now()->toDateString();

        $quizTimeline = $competition->quizzes
            ->map(function ($quiz) use ($today) {
                $quizDate = \Carbon\Carbon::parse($quiz->date)->toDateString();

                if ($quizDate < $today) {
                    $status = 'finished';
                } elseif ($quizDate === $today) {
                    $status = 'active';
                } else {
                    $status = 'pending';
                }

                return [
                    'id' => $quiz->id,
                    'name' => $quiz->name,
                    'date' => $quizDate,
                    'status' => $status,
                ];
            })
            ->values();

        return view('competitions.quizzes-flowchart', compact('competition', 'quizTimeline'));
    }

    public function exportLeaderboard($id)
    {
        $userIds = request('user_ids', []);
        $groupId = request('group_id');

        $leaderboardData = $this->competitionService->getLeaderboardExportData($id, $userIds, $groupId);
        $competition = $leaderboardData['competition'];
        $userStats = $leaderboardData['userStats'];
        $groupRankings = $leaderboardData['groupRankings'];
        $baseFileName = $leaderboardData['baseFileName'];
        $resolvedUserIds = $leaderboardData['userIds'];

        $logo = \App\Models\Setting::where('name', 'logo')->first();

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'default_font' => 'arial',
        ]);
        $html = view('competitions.leaderboard_pdf', compact('competition', 'userStats', 'groupRankings', 'logo'))->render();
        $mpdf->WriteHTML($html);

        $pdfContent = $mpdf->Output('', \Mpdf\Output\Destination::STRING_RETURN);

        ProcessCompetitionLeaderboardExport::dispatch($competition->id, $resolvedUserIds, $groupId);

        $downloadName = Str::slug($baseFileName) ?: 'competition-'.$competition->id;

        return response($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$downloadName.'-leaderboard.pdf"',
        ]);
    }

    public function uploadQuizzes($id)
    {
        request()->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:10240', // Max 10MB
        ]);

        $competition = \App\Models\Competition::findOrFail($id);

        try {
            Excel::import(new QuizImport($competition->id), request()->file('file'));

            if (request()->expectsJson()) {
                return response()->json(['message' => 'Quizzes uploaded successfully'], 200);
            }

            return redirect()->route('competitions.index')
                ->with('success', 'Quizzes uploaded successfully');
        } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
            $failures = $e->failures();
            $errors = [];

            foreach ($failures as $failure) {
                $errors[] = "Row {$failure->row()}: ".implode(', ', $failure->errors());
            }

            $errorMessage = 'Validation errors in Excel file: '.implode(' | ', $errors);

            if (request()->expectsJson()) {
                return response()->json(['message' => $errorMessage], 422);
            }

            return redirect()->route('competitions.index')
                ->with('error', $errorMessage);
        } catch (\Exception $e) {
            report($e);

            $errorMessage = 'Error uploading quizzes. Please check the file and try again.';

            if (request()->expectsJson()) {
                return response()->json(['message' => $errorMessage], 500);
            }

            return redirect()->route('competitions.index')
                ->with('error', $errorMessage);
        }
    }

    public function downloadExampleExcel()
    {
        return Excel::download(new \App\Exports\QuizExampleExport, 'quiz_example.xlsx');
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
